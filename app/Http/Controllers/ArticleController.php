<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleHtmlSanitizer;
use App\Support\PublicImageUpload;
use App\Traits\LogsActivity;
use DOMDocument;
use DOMXPath;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use ZipArchive;

class ArticleController extends Controller
{
    use LogsActivity;

    public function index(Request $request)
    {
        if (! $request->expectsJson()) {
            return view('admin.articles');
        }

        $items = Article::query()
            ->with('user:id,name')
            ->when($request->filled('q'), fn ($query) => $query->where(fn ($nested) => $nested
                ->where('title', 'like', '%'.(string) $request->input('q').'%')
                ->orWhere('slug', 'like', '%'.(string) $request->input('q').'%')))
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->input('status')))
            ->orderByDesc('updated_at')
            ->paginate(15)
            ->withQueryString();

        return response()->json(['ok' => true, 'data' => $items]);
    }

    public function createPage()
    {
        return view('admin.article-studio', ['articleId' => null]);
    }

    public function editPage(Article $article)
    {
        return view('admin.article-studio', ['articleId' => $article->id]);
    }

    public function store(Request $request, ArticleHtmlSanitizer $sanitizer)
    {
        $data = $request->validate($this->rules());
        $data['user_id'] = $request->user()->id;
        $data['slug'] = $this->uniqueSlug($data['title']);
        $data['body'] = $sanitizer->sanitize($data['body'] ?? '');
        $data['focal_x'] = $data['focal_x'] ?? 50;
        $data['focal_y'] = $data['focal_y'] ?? 50;
        $data['featured_image'] = $request->hasFile('image_file')
            ? app(PublicImageUpload::class)->store($request->file('image_file'), 'article-images')
            : null;
        unset($data['image_file']);
        $data['status'] = $data['status'] ?? 'draft';
        $data['published_at'] = $data['status'] === 'published'
            ? ($data['published_at'] ?? now())
            : null;

        $article = Article::create($data);
        $this->logActivity('article.create', $article);

        return response()->json(['ok' => true, 'data' => $article->load('user:id,name')], 201);
    }

    public function show(Article $article, ArticleHtmlSanitizer $sanitizer)
    {
        $article->load('user:id,name');
        $article->body = $sanitizer->sanitize($article->body);

        return response()->json(['ok' => true, 'data' => $article]);
    }

    public function update(Request $request, Article $article, ArticleHtmlSanitizer $sanitizer)
    {
        $data = $request->validate($this->rules());
        if (($data['title'] ?? $article->title) !== $article->title) {
            $data['slug'] = $this->uniqueSlug($data['title'] ?? $article->title, $article->id);
        }
        if (array_key_exists('body', $data)) {
            $data['body'] = $sanitizer->sanitize($data['body']);
        }
        if ($request->hasFile('image_file')) {
            $oldImage = $article->featured_image;
            $data['featured_image'] = app(PublicImageUpload::class)->store($request->file('image_file'), 'article-images');
        }
        unset($data['image_file']);
        $status = $data['status'] ?? $article->status;
        $data['published_at'] = $status === 'published'
            ? ($data['published_at'] ?? $article->published_at ?? now())
            : null;

        $article->update($data);
        if (isset($oldImage)) {
            $this->deleteStoredImage($oldImage);
        }
        $this->logActivity('article.update', $article);

        return response()->json(['ok' => true, 'data' => $article->fresh()->load('user:id,name')]);
    }

    public function destroy(Article $article)
    {
        $this->deleteStoredImage($article->featured_image);
        $article->delete();
        $this->logActivity('article.delete', $article);

        return response()->json(['ok' => true]);
    }

    public function uploadImage(Request $request)
    {
        $data = $request->validate([
            'image_file' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $path = app(PublicImageUpload::class)->store($data['image_file'], 'article-images');

        // HugeRTE menyisipkan URL ini ke <img src>; ArticleHtmlSanitizer hanya menerima
        // path relatif (/storage/..., /images/...), jadi kirim path yang bisa disimpan apa adanya.
        return response()->json(['location' => '/storage/'.ltrim($path, '/')]);
    }

    public function importDocx(Request $request, ArticleHtmlSanitizer $sanitizer)
    {
        $data = $request->validate([
            'document' => ['required', 'file', 'extensions:docx', 'max:10240'],
        ]);

        if (! class_exists(ZipArchive::class)) {
            return response()->json(['ok' => false, 'message' => 'Unggah .docx belum tersedia pada server ini.'], 422);
        }

        $archive = new ZipArchive;
        if ($archive->open($data['document']->getRealPath()) !== true) {
            return response()->json(['ok' => false, 'message' => 'Berkas bukan dokumen .docx yang valid.'], 422);
        }

        $documentEntry = $archive->statName('word/document.xml');
        $contentTypesEntry = $archive->statName('[Content_Types].xml');
        $contentTypes = $contentTypesEntry && $contentTypesEntry['size'] <= 100_000
            ? $archive->getFromName('[Content_Types].xml')
            : false;
        if (! $documentEntry || $documentEntry['size'] > 5_000_000
            || ! is_string($contentTypes)
            || ! str_contains($contentTypes, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document.main+xml')) {
            $archive->close();

            return response()->json(['ok' => false, 'message' => 'Berkas bukan dokumen Word .docx yang valid.'], 422);
        }
        $xml = $archive->getFromName('word/document.xml');
        $archive->close();
        if (! is_string($xml)) {
            return response()->json(['ok' => false, 'message' => 'Dokumen tidak memiliki isi yang dapat dibaca.'], 422);
        }

        $document = new DOMDocument;
        $previous = libxml_use_internal_errors(true);
        $loaded = $document->loadXML($xml, LIBXML_NONET | LIBXML_COMPACT);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        if (! $loaded) {
            return response()->json(['ok' => false, 'message' => 'Isi dokumen tidak valid.'], 422);
        }

        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        $paragraphs = [];
        foreach ($xpath->query('//w:body/w:p') ?: [] as $paragraph) {
            $text = '';
            foreach ($xpath->query('.//w:t | .//w:tab | .//w:br', $paragraph) ?: [] as $node) {
                if ($node->localName === 'tab') {
                    $text .= ' ';
                } elseif ($node->localName === 'br') {
                    $text .= "\n";
                } else {
                    $text .= $node->textContent;
                }
            }
            if (trim($text) !== '') {
                $paragraphs[] = '<p>'.e($text).'</p>';
            }
        }

        return response()->json([
            'ok' => true,
            'data' => ['body' => $sanitizer->sanitize(implode("\n", $paragraphs))],
        ]);
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'excerpt' => ['nullable', 'string', 'max:500'],
            'body' => ['nullable', 'string', 'max:2000000'],
            'category' => ['nullable', 'string', 'max:50'],
            'status' => ['required', Rule::in(['draft', 'published'])],
            'published_at' => ['nullable', 'date'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'focal_x' => ['nullable', 'numeric', 'between:0,100'],
            'focal_y' => ['nullable', 'numeric', 'between:0,100'],
            'image_file' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    protected function uniqueSlug(string $title, ?int $ignoreId = null): string
    {
        $base = substr(Str::slug($title) ?: 'artikel', 0, 180);
        $slug = $base;
        $suffix = 2;
        while (Article::where('slug', $slug)->when($ignoreId, fn ($query) => $query->where('id', '!=', $ignoreId))->exists()) {
            $ending = '-'.$suffix++;
            $slug = substr($base, 0, 255 - strlen($ending)).$ending;
        }

        return $slug;
    }

    protected function deleteStoredImage(?string $image): void
    {
        if ($image && ! str_starts_with($image, 'images/')) {
            Storage::disk('public')->delete($image);
        }
    }
}

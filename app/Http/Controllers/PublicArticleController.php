<?php

namespace App\Http\Controllers;

use App\Models\Article;
use App\Services\ArticleHtmlSanitizer;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;

class PublicArticleController extends Controller
{
    public function index(): RedirectResponse
    {
        return redirect()->route('works', ['filter' => 'artikel']);
    }

    public function show(string $slug, ArticleHtmlSanitizer $sanitizer)
    {
        $article = $this->published()
            ->with('user')
            ->where('slug', $slug)
            ->firstOrFail();

        $article->body = $sanitizer->sanitize($article->body);

        $ordered = $this->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->pluck('id')
            ->all();

        $index = array_search($article->getKey(), $ordered, true);
        $newerId = $index !== false && $index > 0 ? $ordered[$index - 1] : null;
        $olderId = $index !== false && isset($ordered[$index + 1]) ? $ordered[$index + 1] : null;

        $next = $newerId ? Article::find($newerId) : null;
        $previous = $olderId ? Article::find($olderId) : null;

        $related = $this->published()
            ->whereKeyNot($article->getKey())
            ->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$article->category])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();

        return view('articles.show', compact('article', 'related', 'previous', 'next'));
    }

    /**
     * Query dasar artikel yang boleh tampil ke publik.
     */
    private function published(): Builder
    {
        return Article::query()
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()));
    }
}

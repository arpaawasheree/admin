<?php

namespace App\Http\Controllers;

use App\Models\Article;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function index(): Response
    {
        $urls = [
            ['loc' => route('home'), 'changefreq' => 'weekly', 'priority' => '1.0'],
            ['loc' => route('vision'), 'changefreq' => 'monthly', 'priority' => '0.6'],
            ['loc' => route('members'), 'changefreq' => 'monthly', 'priority' => '0.7'],
            ['loc' => route('works'), 'changefreq' => 'weekly', 'priority' => '0.9'],
            ['loc' => route('faq'), 'changefreq' => 'monthly', 'priority' => '0.5'],
            ['loc' => route('recruitment'), 'changefreq' => 'monthly', 'priority' => '0.4'],
        ];

        Article::query()
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get(['slug', 'updated_at'])
            ->each(function (Article $article) use (&$urls) {
                $urls[] = [
                    'loc' => route('articles.public.show', $article->slug),
                    'lastmod' => optional($article->updated_at)->toAtomString(),
                    'changefreq' => 'monthly',
                    'priority' => '0.8',
                ];
            });

        return response(view('sitemap', ['urls' => $urls])->render(), 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}

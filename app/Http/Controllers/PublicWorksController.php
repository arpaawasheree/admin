<?php

namespace App\Http\Controllers;

use App\Models\Article;

class PublicWorksController extends Controller
{
    public function index()
    {
        $articles = Article::query()
            ->where('status', 'published')
            ->where(fn ($query) => $query->whereNull('published_at')->orWhere('published_at', '<=', now()))
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->get();

        return view('welcome', ['page' => 'works', 'articles' => $articles]);
    }
}

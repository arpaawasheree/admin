<?php

use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo('/login');
        // Pengguna yang SUDAH login dan membuka /login harus ke dashboard,
        // bukan ke website utama. Tanpa ini, bawaan Laravel mengarah ke route
        // bernama 'home' (= situs publik) karena route 'dashboard' tidak ada.
        $middleware->redirectUsersTo('/dashboard');
        // Header keamanan di semua respons web.
        $middleware->append(SecurityHeaders::class);
        $middleware->trustProxies(
            headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();

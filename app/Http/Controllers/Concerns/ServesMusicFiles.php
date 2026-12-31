<?php

namespace App\Http\Controllers\Concerns;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

trait ServesMusicFiles
{
    protected function musicFileResponse(string $path, string $mime, string $dispositionName): BinaryFileResponse
    {
        $response = response()->file($path, [
            'Content-Type' => $mime,
            'X-Content-Type-Options' => 'nosniff',
            'Accept-Ranges' => 'bytes',
            'Content-Disposition' => 'inline; filename="'.$dispositionName.'"',
        ]);
        $response->setPrivate();
        $response->setMaxAge(0);
        $response->headers->addCacheControlDirective('no-store');

        return $response;
    }
}

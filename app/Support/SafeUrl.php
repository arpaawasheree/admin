<?php

namespace App\Support;

use Closure;

class SafeUrl
{
    public static function allows(string $url, bool $allowMailto = false): bool
    {
        $url = trim($url);
        if ($url === '#') {
            return true;
        }
        if ($url === '' || preg_match('/[\x00-\x20\x7f]/', $url) || str_contains($url, '\\')) {
            return false;
        }
        if (str_starts_with($url, '/')) {
            return ! str_starts_with($url, '//');
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower($parts['scheme'] ?? '');
        if ($scheme === 'mailto') {
            if (! $allowMailto || preg_match('/^mailto:([^?]+)(?:\?(.*))?$/i', $url, $matches) !== 1) {
                return false;
            }

            $address = rawurldecode($matches[1]);
            $query = rawurldecode($matches[2] ?? '');

            return ! preg_match('/[\x00-\x20\x7f]/', $address.$query)
                && filter_var($address, FILTER_VALIDATE_EMAIL) !== false;
        }

        if (! in_array($scheme, ['http', 'https'], true)
            || empty($parts['host'])
            || isset($parts['user'])
            || isset($parts['pass'])) {
            return false;
        }

        return filter_var($url, FILTER_VALIDATE_URL) !== false;
    }

    public static function output(?string $url): string
    {
        $url = trim((string) $url);

        return self::allows($url) ? $url : '#';
    }

    public static function rule(): Closure
    {
        return static function (string $attribute, mixed $value, Closure $fail): void {
            if (is_string($value) && ! self::allows($value)) {
                $fail('Tautan harus berupa URL http/https atau path lokal.');
            }
        };
    }
}

<?php

namespace App\Services;

use App\Support\SafeUrl;
use DOMDocument;
use DOMElement;
use DOMNode;
use DOMText;

class ArticleHtmlSanitizer
{
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'blockquote',
        'ul', 'ol', 'li', 'h2', 'h3', 'h4', 'hr', 'pre', 'code',
        'a', 'img', 'figure', 'figcaption', 'table', 'thead', 'tbody',
        'tr', 'th', 'td',
    ];

    private const DROP_TAGS = [
        'script', 'style', 'iframe', 'object', 'embed', 'svg', 'math',
        'form', 'input', 'button', 'video', 'audio', 'source',
    ];

    public function sanitize(?string $html): string
    {
        $html = trim((string) $html);
        if ($html === '') {
            return '';
        }

        $document = new DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $document->loadHTML(
            '<?xml encoding="utf-8" ?><div id="article-root">'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET
        );
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $document->getElementById('article-root');
        if (! $root) {
            return '';
        }

        $this->cleanChildren($root);

        $result = '';
        foreach ($root->childNodes as $node) {
            $result .= $document->saveHTML($node);
        }

        return $result;
    }

    private function cleanChildren(DOMNode $parent): void
    {
        foreach (iterator_to_array($parent->childNodes) as $child) {
            if ($child instanceof DOMText) {
                continue;
            }
            if (! $child instanceof DOMElement) {
                $parent->removeChild($child);

                continue;
            }

            $tag = strtolower($child->tagName);
            if (in_array($tag, self::DROP_TAGS, true)) {
                $parent->removeChild($child);

                continue;
            }

            $this->cleanChildren($child);
            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                while ($child->firstChild) {
                    $parent->insertBefore($child->firstChild, $child);
                }
                $parent->removeChild($child);

                continue;
            }

            $this->cleanAttributes($child, $tag);
        }
    }

    private function cleanAttributes(DOMElement $element, string $tag): void
    {
        $allowed = match ($tag) {
            'a' => ['href', 'title', 'target', 'rel'],
            'img' => ['src', 'alt', 'width', 'height'],
            'th', 'td' => ['colspan', 'rowspan'],
            default => [],
        };

        foreach (iterator_to_array($element->attributes) as $attribute) {
            $name = strtolower($attribute->name);
            $value = trim($attribute->value);
            if (! in_array($name, $allowed, true) || str_starts_with($name, 'on')) {
                $element->removeAttributeNode($attribute);

                continue;
            }

            if ($name === 'href' && ! $this->isSafeLink($value)) {
                $element->removeAttribute('href');
            } elseif ($name === 'src' && $tag === 'img') {
                $normalized = $this->normalizeImageSrc($value);
                if ($normalized === null) {
                    $element->removeAttribute('src');
                } elseif ($normalized !== $value) {
                    $element->setAttribute('src', $normalized);
                }
            } elseif ($name === 'src') {
                $element->removeAttribute('src');
            } elseif (in_array($name, ['width', 'height', 'colspan', 'rowspan'], true)) {
                if (! ctype_digit($value) || (int) $value < 1 || (int) $value > 2000) {
                    $element->removeAttribute($name);
                }
            } elseif ($name === 'target' && ! in_array($value, ['_blank', '_self'], true)) {
                $element->removeAttribute('target');
            }
        }

        if ($tag === 'a' && $element->getAttribute('target') === '_blank') {
            $element->setAttribute('rel', 'noopener noreferrer');
        }
    }

    private function isSafeLink(string $url): bool
    {
        return SafeUrl::allows($url, allowMailto: true);
    }

    /**
     * Kembalikan path gambar relatif yang aman, atau null bila ditolak.
     * URL absolut dari host aplikasi sendiri (mis. hasil Storage::url() HugeRTE)
     * dinormalkan menjadi path relatif agar konsisten setelah disimpan.
     */
    private function normalizeImageSrc(string $url): ?string
    {
        $url = trim($url);
        if ($url === '' || str_contains($url, '\\') || preg_match('~[\x00-\x1F\x7F]~', $url)) {
            return null;
        }

        if (preg_match('~^https?://~i', $url)) {
            $parts = parse_url($url);
            if (! is_array($parts) || empty($parts['host'])) {
                return null;
            }

            $host = strtolower((string) $parts['host']);
            $allowedHosts = [];
            $appHost = parse_url((string) config('app.url'), PHP_URL_HOST);
            if (is_string($appHost) && $appHost !== '') {
                $allowedHosts[] = strtolower($appHost);
            }
            if (app()->bound('request')) {
                $requestHost = request()->getHost();
                if (is_string($requestHost) && $requestHost !== '') {
                    $allowedHosts[] = strtolower($requestHost);
                }
            }
            if (! in_array($host, $allowedHosts, true)) {
                return null;
            }

            $path = (string) ($parts['path'] ?? '');
            if ($path === '') {
                return null;
            }
            $url = $path.(isset($parts['query']) && $parts['query'] !== '' ? '?'.$parts['query'] : '');
        }

        if (preg_match('~(?:^|/)\.\.(?:/|$)~', $url)) {
            return null;
        }

        $isAllowed = str_starts_with($url, '/storage/')
            || str_starts_with($url, 'storage/')
            || str_starts_with($url, '/images/')
            || str_starts_with($url, 'images/');

        return $isAllowed ? $url : null;
    }
}

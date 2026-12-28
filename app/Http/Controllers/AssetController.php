<?php

namespace App\Http\Controllers;

use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AssetController extends Controller
{
    /**
     * @var array<string, string>
     */
    private const MIME_TYPES = [
        'css' => 'text/css; charset=UTF-8',
        'js' => 'application/javascript; charset=UTF-8',
        'map' => 'application/json; charset=UTF-8',
        'json' => 'application/json; charset=UTF-8',
        'svg' => 'image/svg+xml',
        'png' => 'image/png',
        'jpg' => 'image/jpeg',
        'jpeg' => 'image/jpeg',
        'gif' => 'image/gif',
        'webp' => 'image/webp',
        'ico' => 'image/x-icon',
        'woff' => 'font/woff',
        'woff2' => 'font/woff2',
        'ttf' => 'font/ttf',
        'eot' => 'application/vnd.ms-fontobject',
        'otf' => 'font/otf',
        'pdf' => 'application/pdf',
    ];

    public function show(string $path): BinaryFileResponse
    {
        $normalized = ltrim(str_replace('\\', '/', $path), '/');

        if ($normalized === '' || str_contains($normalized, '..') || str_contains($normalized, "\0")) {
            abort(404);
        }

        foreach (explode('/', $normalized) as $segment) {
            if ($segment === '' || str_starts_with($segment, '.')) {
                abort(404);
            }
        }

        $extension = strtolower(pathinfo($normalized, PATHINFO_EXTENSION));
        if (! isset(self::MIME_TYPES[$extension])) {
            abort(404);
        }

        $assetsRoot = realpath(base_path('assets'));
        $resolvedFile = $assetsRoot !== false ? realpath($assetsRoot.DIRECTORY_SEPARATOR.$normalized) : false;

        if ($assetsRoot === false || $resolvedFile === false || ! is_file($resolvedFile) || ! str_starts_with($resolvedFile, $assetsRoot.DIRECTORY_SEPARATOR)) {
            abort(404);
        }

        return response()->file($resolvedFile, [
            'Content-Type' => self::MIME_TYPES[$extension],
            'Cache-Control' => 'public, max-age=86400',
        ]);
    }
}

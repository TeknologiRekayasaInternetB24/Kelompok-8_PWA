<?php

// Serve published Filament / Livewire / static CSS, JS, and font assets directly on Vercel
$requestPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
if (preg_match('#^/(css|js|fonts|vendor)/#', $requestPath)) {
    $publicDir = realpath(__DIR__ . '/../public');
    $candidate = $publicDir ? realpath($publicDir . $requestPath) : false;

    // Fallback: if Filament assets weren't published during Vercel build, resolve directly from vendor/filament/
    if ((! $candidate || ! is_file($candidate)) && preg_match('#^/(css|js)/filament/([a-z0-9_-]+)/(.+)$#', $requestPath, $m)) {
        $vendorBase = realpath(__DIR__ . '/../vendor/filament/' . $m[2] . '/dist');
        if ($vendorBase) {
            $subPath = $m[3];
            $ext = strtolower(pathinfo($subPath, PATHINFO_EXTENSION));
            $tryPaths = [
                $vendorBase . '/' . $subPath,
                $vendorBase . '/index.' . $ext,
                $vendorBase . '/theme.' . $ext,
            ];
            foreach ($tryPaths as $try) {
                $real = realpath($try);
                if ($real && str_starts_with($real, $vendorBase) && is_file($real)) {
                    $candidate = $real;
                    $publicDir = $vendorBase;
                    break;
                }
            }
        }
    }

    if ($candidate && $publicDir && str_starts_with($candidate, $publicDir) && is_file($candidate)) {
        $ext = strtolower(pathinfo($candidate, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css'   => 'text/css; charset=utf-8',
            'js'    => 'application/javascript; charset=utf-8',
            'mjs'   => 'application/javascript; charset=utf-8',
            'map'   => 'application/json; charset=utf-8',
            'svg'   => 'image/svg+xml',
            'png'   => 'image/png',
            'jpg'   => 'image/jpeg',
            'jpeg'  => 'image/jpeg',
            'webp'  => 'image/webp',
            'woff'  => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf'   => 'font/ttf',
            'eot'   => 'application/vnd.ms-fontobject',
        ];

        header('Content-Type: ' . ($mimeTypes[$ext] ?? 'application/octet-stream'));
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($candidate);
        exit;
    }
}

// Ensure writable temporary directories exist on Vercel's read-only serverless filesystem
foreach ([
    '/tmp/views',
    '/tmp/storage/framework/views',
    '/tmp/storage/framework/cache/data',
    '/tmp/storage/framework/sessions',
    '/tmp/storage/logs',
    '/tmp/bootstrap/cache',
] as $dir) {
    if (! is_dir($dir)) {
        @mkdir($dir, 0777, true);
    }
}

// Forward Vercel requests to Laravel's public entry point
require __DIR__ . '/../public/index.php';

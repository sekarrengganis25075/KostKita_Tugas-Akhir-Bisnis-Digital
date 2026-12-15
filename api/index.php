<?php

// Pintu masuk Vercel (serverless).
// 1) File statis (CSS, JS, gambar) dari folder public/ dilayani langsung di sini.
// 2) Selain itu, teruskan request ke Laravel.

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$public = realpath(__DIR__ . '/../public');
$file = $public ? realpath($public . $path) : false;

if ($file && str_starts_with($file, $public . DIRECTORY_SEPARATOR) && is_file($file)
    && strtolower(pathinfo($file, PATHINFO_EXTENSION)) !== 'php') {
    $types = [
        'css' => 'text/css; charset=utf-8', 'js' => 'application/javascript; charset=utf-8',
        'svg' => 'image/svg+xml', 'png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg',
        'webp' => 'image/webp', 'gif' => 'image/gif', 'ico' => 'image/x-icon', 'json' => 'application/json',
        'woff' => 'font/woff', 'woff2' => 'font/woff2', 'txt' => 'text/plain; charset=utf-8',
    ];
    $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));

    if (isset($types[$ext])) {
        header('Content-Type: ' . $types[$ext]);
        header('Cache-Control: public, max-age=86400');
        header('Content-Length: ' . filesize($file));
        readfile($file);
        exit;
    }
}

require __DIR__ . '/../public/index.php';

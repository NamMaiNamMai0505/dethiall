<?php

// Router cho PHP built-in server: tài nguyên tĩnh được phục vụ trực tiếp,
// các URL Laravel được chuyển vào public/index.php.
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__.$path;

if ($path !== '/' && is_file($file)) {
    return false;
}

require __DIR__.'/index.php';

<?php

declare(strict_types=1);

require __DIR__ . '/../src/bootstrap.php';

// Serves uploaded card art. The name must match the pattern Upload::store() generates,
// so no path can be smuggled in, and the strict CSP keeps an SVG inert even if opened directly.
$name = (string) ($_GET['f'] ?? '');
$path = $config['upload_dir'] . '/' . $name;
if (!preg_match('/^[a-f0-9]{24}\.(png|svg)$/', $name) || !is_file($path)) {
    http_response_code(404);
    exit;
}

header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; sandbox");
header('Content-Type: ' . (str_ends_with($name, '.png') ? 'image/png' : 'image/svg+xml'));
header('Cache-Control: public, max-age=86400');
readfile($path);

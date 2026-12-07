<?php
declare(strict_types=1);

$config = require dirname(__DIR__) . '/config/presets.php';

// Validar Host para evitar DNS rebinding
$host = $_SERVER['HTTP_HOST'] ?? '';
if (!in_array($host, $config['allowed_hosts'], true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Host não autorizado.';
    exit;
}

// Cabeçalhos de segurança globais
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: same-origin');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Allowlist explícita de rotas estáticas e endpoints
$staticMap = [
    '/app.js' => [__DIR__ . '/app.js', 'application/javascript; charset=utf-8'],
    '/style.css' => [__DIR__ . '/style.css', 'text/css; charset=utf-8'],
    '/vendor/cropperjs/cropper.min.js' => [__DIR__ . '/vendor/cropperjs/cropper.min.js', 'application/javascript; charset=utf-8'],
];

if (isset($staticMap[$uri])) {
    [$filePath, $mimeType] = $staticMap[$uri];
    if (is_file($filePath)) {
        header('Content-Type: ' . $mimeType);
        readfile($filePath);
        exit;
    }
}

if ($uri === '/' || $uri === '/index.php') {
    require __DIR__ . '/index.php';
    exit;
}

if ($uri === '/upload.php') {
    require __DIR__ . '/upload.php';
    exit;
}

http_response_code(404);
header('Content-Type: text/plain; charset=utf-8');
echo 'Recurso não encontrado.';

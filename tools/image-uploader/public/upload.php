<?php
declare(strict_types=1);

session_start();
header('Content-Type: application/json; charset=utf-8');

$config = require dirname(__DIR__) . '/config/presets.php';
require_once dirname(__DIR__) . '/src/ImageProcessor.php';

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    echo json_encode(['ok' => false, 'message' => 'Método não permitido.']);
    exit;
}

// Validar Origin / Referer
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
$referer = $_SERVER['HTTP_REFERER'] ?? '';
$originOk = $origin !== '' && in_array($origin, $config['allowed_origins'], true);
if (!$originOk && $referer !== '') {
    $refParts = parse_url($referer);
    $refOrigin = isset($refParts['scheme'], $refParts['host'])
        ? $refParts['scheme'] . '://' . $refParts['host'] . (isset($refParts['port']) ? ':' . $refParts['port'] : '')
        : '';
    $originOk = in_array($refOrigin, $config['allowed_origins'], true);
}
if (!$originOk) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Origem da requisição não autorizada.']);
    exit;
}

// Validar token CSRF
$sessionToken = $_SESSION['csrf_token'] ?? '';
$submittedToken = (string) ($_POST['csrf_token'] ?? '');
if ($sessionToken === '' || $submittedToken === '' || !hash_equals($sessionToken, $submittedToken)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'message' => 'Token CSRF inválido ou expirado. Recarregue a página.']);
    exit;
}

$presetId = (string) ($_POST['preset_id'] ?? '');
$rotation = isset($_POST['rotation']) ? (int) $_POST['rotation'] : 0;
$confirmOverwrite = ($_POST['confirm_overwrite'] ?? '0') === '1';
$allowUpscale = ($_POST['allow_upscale'] ?? '0') === '1';

$crop = [
    'x' => $_POST['crop_x'] ?? null,
    'y' => $_POST['crop_y'] ?? null,
    'width' => $_POST['crop_width'] ?? null,
    'height' => $_POST['crop_height'] ?? null,
];

$file = $_FILES['image'] ?? [];

$processor = new ImageProcessor($config);
$result = $processor->process($presetId, $file, $crop, $rotation, $confirmOverwrite, $allowUpscale);

http_response_code((int) $result['http_status']);
echo json_encode($result['body'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

require_login();

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Método não permitido.']);
    exit;
}

$file = $_FILES['file'] ?? null;

if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
    http_response_code(400);
    echo json_encode(['error' => 'Nenhum arquivo enviado ou erro no upload.']);
    exit;
}

$ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
$allowedImages = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'];
$allowedDocs   = ['pdf'];
$allowed       = array_merge($allowedImages, $allowedDocs);

if (!in_array($ext, $allowed, true)) {
    http_response_code(422);
    echo json_encode(['error' => 'Formato não permitido. Use JPG, PNG, GIF, WEBP, SVG ou PDF.']);
    exit;
}

if (($file['size'] ?? 0) > 10 * 1024 * 1024) {
    http_response_code(422);
    echo json_encode(['error' => 'Arquivo muito grande. Máximo 10 MB.']);
    exit;
}

// For images, validate MIME via finfo
if (in_array($ext, $allowedImages, true) && $ext !== 'svg') {
    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime  = $finfo->file((string) $file['tmp_name']);
    $validMimes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mime, $validMimes, true)) {
        http_response_code(422);
        echo json_encode(['error' => 'Tipo de arquivo inválido.']);
        exit;
    }
}

$folder    = in_array($ext, $allowedDocs, true) ? 'pages/docs' : 'pages/images';
$targetDir = MEDIA_PATH . '/' . $folder;

if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

$filename = bin2hex(random_bytes(8)) . '.' . $ext;
$target   = $targetDir . '/' . $filename;

if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
    http_response_code(500);
    echo json_encode(['error' => 'Falha ao salvar o arquivo.']);
    exit;
}

// TinyMCE expects { "location": "<url>" }
$url = '../../media/' . $folder . '/' . $filename;
echo json_encode(['location' => $url]);

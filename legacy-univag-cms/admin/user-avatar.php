<?php
require_once __DIR__ . '/../includes/bootstrap.php';

if (!is_logged_in()) {
    http_response_code(403);
    exit;
}

$id = (int) ($_GET['id'] ?? 0);
if ($id <= 0) {
    http_response_code(404);
    exit;
}

try {
    $avatar = (new \App\Models\UserModel())->getAvatar($id);
    if (!$avatar) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: ' . $avatar['mime']);
    header('Cache-Control: private, max-age=3600');
    header('X-Content-Type-Options: nosniff');
    echo $avatar['bytes'];
} catch (\Throwable) {
    http_response_code(500);
}

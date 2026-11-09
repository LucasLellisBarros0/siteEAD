<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Models\ManualModel;
use App\Models\NivelamentoModel;
use App\Models\SiteImageModel;
use App\Models\TutorModel;
use App\Models\ContactModel;

final class MediaController
{
    public function image(): void
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $type = trim((string) ($_GET['type'] ?? 'manual'));

        if ($id <= 0 || !in_array($type, ['manual'], true)) {
            http_response_code(404);
            exit;
        }

        try {
            $model = new ManualModel();
            $img   = $model->getImage($id);
        } catch (\Throwable) {
            http_response_code(500);
            exit;
        }

        if (!$img || empty($img['image_data'])) {
            http_response_code(404);
            exit;
        }

        $mime     = $img['image_mime']     ?? 'image/jpeg';
        $filename = $img['image_filename'] ?? 'image';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen((string) $img['image_data']));
        header('Cache-Control: public, max-age=86400');
        header('Content-Disposition: inline; filename="' . addslashes($filename) . '"');

        echo $img['image_data'];
    }

    public function siteImage(): void
    {
        $key = trim((string) ($_GET['key'] ?? ''));

        if ($key === '' || !preg_match('/^[a-z0-9_\-]+$/', $key)) {
            http_response_code(400);
            exit;
        }

        try {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare(
                "SELECT image_data, image_mime, image_filename, updated_at FROM site_images WHERE image_key = ?"
            );
            $stmt->execute([$key]);
            $row = $stmt->fetch();
        } catch (\Throwable) {
            http_response_code(500);
            exit;
        }

        if (!$row || empty($row['image_data'])) {
            http_response_code(404);
            exit;
        }

        $etag = md5((string) $row['updated_at']);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag) {
            http_response_code(304);
            exit;
        }

        $data = (string) $row['image_data'];
        $mime = (string) $row['image_mime'];

        if ($mime === 'image/svg+xml') {
            header('Content-Type: image/svg+xml; charset=utf-8');
        } else {
            header('Content-Type: ' . $mime);
        }
        header('Content-Length: ' . mb_strlen($data, '8bit'));
        header('Cache-Control: public, max-age=86400');
        header('ETag: ' . $etag);
        header('Content-Disposition: inline; filename="' . addslashes((string) $row['image_filename']) . '"');
        header('X-Content-Type-Options: nosniff');

        echo $data;
    }

    public function newsImage(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            exit;
        }

        try {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare(
                "SELECT image_data, image_mime, image_filename, updated_at FROM news WHERE id = ?"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
        } catch (\Throwable) {
            http_response_code(500);
            exit;
        }

        if (!$row || empty($row['image_data'])) {
            http_response_code(404);
            exit;
        }

        $etag = md5((string) $row['updated_at']);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: ' . $row['image_mime']);
        header('Content-Length: ' . strlen((string) $row['image_data']));
        header('Cache-Control: public, max-age=86400');
        header('ETag: ' . $etag);
        header('Content-Disposition: inline; filename="' . addslashes((string) $row['image_filename']) . '"');

        echo $row['image_data'];
    }

    public function contactImage(): void
    {
        $id   = (int)    ($_GET['id']   ?? 0);
        $type = (string) ($_GET['type'] ?? 'card');

        if ($id <= 0) {
            http_response_code(400);
            exit;
        }

        try {
            $model = new ContactModel();
            if ($type === 'local') {
                $row     = $model->getLocalImage($id);
                $dataKey = 'local_image_data';
                $mimeKey = 'local_image_mime';
                $nameKey = 'local_image_filename';
            } else {
                $row     = $model->getImage($id);
                $dataKey = 'image_data';
                $mimeKey = 'image_mime';
                $nameKey = 'image_filename';
            }
        } catch (\Throwable) {
            http_response_code(500);
            exit;
        }

        if (!$row || empty($row[$dataKey])) {
            http_response_code(404);
            exit;
        }

        $etag = md5((string) $row['updated_at']);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: '        . $row[$mimeKey]);
        header('Content-Length: '      . strlen((string) $row[$dataKey]));
        header('Cache-Control: public, max-age=86400');
        header('ETag: '                . $etag);
        header('Content-Disposition: inline; filename="' . addslashes((string) $row[$nameKey]) . '"');

        echo $row[$dataKey];
    }

    public function modalityImage(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        if ($id <= 0) {
            http_response_code(400);
            exit;
        }

        try {
            $stmt = get_pdo()->prepare(
                "SELECT image_data, image_mime, image_filename, updated_at FROM modalities WHERE id = ?"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
        } catch (\Throwable) {
            http_response_code(500);
            exit;
        }

        if (!$row || empty($row['image_data'])) {
            http_response_code(404);
            exit;
        }

        $etag = md5((string) $row['updated_at']);
        if (isset($_SERVER['HTTP_IF_NONE_MATCH']) && $_SERVER['HTTP_IF_NONE_MATCH'] === $etag) {
            http_response_code(304);
            exit;
        }

        header('Content-Type: ' . $row['image_mime']);
        header('Content-Length: ' . strlen((string) $row['image_data']));
        header('Cache-Control: public, max-age=86400');
        header('ETag: ' . $etag);
        header('Content-Disposition: inline; filename="' . addslashes((string) $row['image_filename']) . '"');

        echo $row['image_data'];
    }

    public function nivelamentoImage(): void
    {
        $id   = (int)    ($_GET['id']   ?? 0);
        $type = trim((string) ($_GET['type'] ?? ''));

        if (!$id || !preg_match('/^(cover|certificate|instructor|edital)$/', $type)) {
            http_response_code(404);
            exit;
        }

        $model = new NivelamentoModel();
        $file  = $model->getFile($id, $type);

        if (!$file || empty($file['data'])) {
            http_response_code(404);
            exit;
        }

        $mime = (string) $file['mime'];
        $data = (string) $file['data'];

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . mb_strlen($data, '8bit'));
        header('X-Content-Type-Options: nosniff');
        header('Content-Disposition: inline; filename="' . addslashes((string) $file['filename']) . '"');

        if ($type !== 'edital') {
            header('Cache-Control: public, max-age=86400');
        }

        echo $data;
    }

    public function tutorPhoto(): void
    {
        $id = (int) ($_GET['id'] ?? 0);
        if (!$id) {
            http_response_code(404);
            exit;
        }

        $model = new TutorModel();
        $photo = $model->getPhoto($id);

        if (!$photo || empty($photo['data'])) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: '   . (string) $photo['mime']);
        header('Content-Length: ' . mb_strlen((string) $photo['data'], '8bit'));
        header('Cache-Control: public, max-age=86400');
        header('X-Content-Type-Options: nosniff');

        echo $photo['data'];
    }

    public function file(): void
    {
        $id   = (int) ($_GET['id'] ?? 0);
        $type = trim((string) ($_GET['type'] ?? 'pdf'));

        if ($id <= 0 || !in_array($type, ['pdf'], true)) {
            http_response_code(404);
            exit;
        }

        try {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare(
                "SELECT pdf_data, pdf_mime, pdf_filename FROM manuals WHERE id = ? AND pdf_data IS NOT NULL"
            );
            $stmt->execute([$id]);
            $row = $stmt->fetch();
        } catch (\Throwable) {
            http_response_code(500);
            exit;
        }

        if (!$row || empty($row['pdf_data'])) {
            http_response_code(404);
            exit;
        }

        $mime     = $row['pdf_mime']     ?? 'application/pdf';
        $filename = $row['pdf_filename'] ?? 'manual.pdf';

        header('Content-Type: ' . $mime);
        header('Content-Length: ' . strlen((string) $row['pdf_data']));
        header('Content-Disposition: inline; filename="' . addslashes($filename) . '"');
        header('Cache-Control: public, max-age=86400');

        echo $row['pdf_data'];
    }

    public function favicon(): void
    {
        $model = new SiteImageModel();
        if (!$model->exists('favicon')) {
            http_response_code(404);
            exit;
        }

        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            "SELECT image_data, image_mime FROM site_images WHERE image_key = 'favicon' LIMIT 1"
        );
        $stmt->execute();
        $row = $stmt->fetch();

        if (!$row) {
            http_response_code(404);
            exit;
        }

        header('Content-Type: ' . ($row['image_mime'] ?: 'image/x-icon'));
        header('Cache-Control: public, max-age=86400');

        echo $row['image_data'];
    }

    public function customStyle(): void
    {
        require_once BASE_PATH . '/vendor/scssphp/scssphp/autoload.php';

        header('Content-Type: text/css; charset=UTF-8');
        header('Cache-Control: public, max-age=3600');

        $scssFile = DATA_PATH . '/custom.scss';

        if (!file_exists($scssFile) || trim(file_get_contents($scssFile)) === '') {
            exit;
        }

        $scss      = file_get_contents($scssFile);
        $cacheFile = DATA_PATH . '/custom.css.cache';

        if (file_exists($cacheFile) && filemtime($cacheFile) >= filemtime($scssFile)) {
            echo file_get_contents($cacheFile);
            exit;
        }

        try {
            $compiler = new \ScssPhp\ScssPhp\Compiler();
            $compiler->setOutputStyle(\ScssPhp\ScssPhp\OutputStyle::COMPRESSED);
            $result = $compiler->compileString($scss);
            $css    = $result->getCss();
            file_put_contents($cacheFile, $css);
            echo $css;
        } catch (\Throwable $e) {
            echo '/* SCSS compile error: ' . addslashes($e->getMessage()) . ' */';
        }
    }
}

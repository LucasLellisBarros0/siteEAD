<?php

declare(strict_types=1);

namespace App\Models;

final class ContentModel
{
    public function getAll(): array
    {
        return content_data();
    }

    public function save(array $content): void
    {
        save_content($content);
    }

    public function getCustomScss(): string
    {
        $file = DATA_PATH . '/custom.scss';
        return file_exists($file) ? file_get_contents($file) : '';
    }

    public function saveCustomScss(string $scss): void
    {
        file_put_contents(DATA_PATH . '/custom.scss', $scss);
        // Invalidate compiled cache so custom-style.php recompiles on next request
        $cache = DATA_PATH . '/custom.css.cache';
        if (file_exists($cache)) unlink($cache);
    }

    public function getCustomHeadHtml(): string
    {
        $file = DATA_PATH . '/custom-head.html';
        return file_exists($file) ? (string) file_get_contents($file) : '';
    }

    public function saveCustomHeadHtml(string $html): void
    {
        file_put_contents(DATA_PATH . '/custom-head.html', $html);
    }

    public function getCustomBodyHtml(): string
    {
        $file = DATA_PATH . '/custom-body.html';
        return file_exists($file) ? (string) file_get_contents($file) : '';
    }

    public function saveCustomBodyHtml(string $html): void
    {
        file_put_contents(DATA_PATH . '/custom-body.html', $html);
    }
}

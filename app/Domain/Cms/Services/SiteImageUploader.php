<?php

declare(strict_types=1);

namespace App\Domain\Cms\Services;

use App\Domain\Cms\Support\NamedImage;
use App\Models\SiteImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores an upload into a named media slot (manuals_banner, logo_nav...),
 * replacing the previous file and busting NamedImage's URL cache. Port of
 * the legacy SiteImageModel::saveUpload(), now disk-based instead of BLOB.
 */
final class SiteImageUploader
{
    public function store(string $key, UploadedFile $file): SiteImage
    {
        $previous = SiteImage::query()->find($key);
        $path = $file->store('site-images', 'public');

        $image = SiteImage::query()->updateOrCreate(
            ['image_key' => $key],
            [
                'image_path' => $path,
                'image_filename' => $file->getClientOriginalName(),
                'image_size' => $file->getSize(),
            ],
        );

        if ($previous && $previous->image_path !== $path) {
            Storage::disk('public')->delete($previous->image_path);
        }

        NamedImage::forget($key);

        return $image;
    }

    public function delete(string $key): void
    {
        $image = SiteImage::query()->find($key);
        if ($image) {
            Storage::disk('public')->delete($image->image_path);
            $image->delete();
        }
        NamedImage::forget($key);
    }

    /** @return list<string> keys like "sobre_slide_1", ordered by their numeric suffix */
    public function keysWithPrefix(string $prefix): array
    {
        return SiteImage::query()->where('image_key', 'like', $prefix . '%')->pluck('image_key')
            ->sortBy(fn ($key) => (int) substr($key, strlen($prefix)))
            ->values()->all();
    }
}

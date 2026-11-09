<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SiteImage extends Model
{
    protected $table = 'site_images';
    protected $primaryKey = 'image_key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['image_key', 'image_path', 'image_filename', 'image_size'];
}

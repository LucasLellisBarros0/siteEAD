<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ManualPageConfig extends Model
{
    protected $table = 'manual_page_configs';
    protected $primaryKey = 'config_key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;

    protected $fillable = ['config_key', 'config_value'];
}

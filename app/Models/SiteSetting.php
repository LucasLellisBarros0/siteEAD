<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Key/value store: the homepage builder JSON blob ("main_content", replaces
 * `content_store`) and the admin's custom code (custom_head_html, custom_body_html,
 * custom_scss). Only accessed through EloquentSiteContentRepository and
 * CustomCodeService, which own the caching.
 */
class SiteSetting extends Model
{
    protected $table = 'site_settings';
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';

    protected $fillable = ['key', 'value'];
}

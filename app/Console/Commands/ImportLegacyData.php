<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Cms\Services\CustomCodeService;
use App\Domain\Cms\Support\NamedImage;
use App\Models\AlternativeHost;
use App\Models\CalendarCategory;
use App\Models\CalendarEvent;
use App\Models\ContactCard;
use App\Models\Faq;
use App\Models\FaqCategory;
use App\Models\Manual;
use App\Models\ManualCategory;
use App\Models\ManualPageConfig;
use App\Models\ManualVideo;
use App\Models\Meeting;
use App\Models\Modality;
use App\Models\News;
use App\Models\Nivelamento;
use App\Models\SiteImage;
use App\Models\SiteSetting;
use App\Models\Tutor;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One-time import of the two legacy MySQL databases (the custom-PHP
 * "univag_cms" CMS and the Flask "zoom_adm" app) into the new Laravel
 * schema, run once during the cutover (see plano de migração, decisão
 * "Importação de dados legados"). Safe to re-run: every table is upserted
 * by its natural key, so running it twice never duplicates rows.
 *
 *   php artisan legacy:import
 *   php artisan legacy:import --only=manuals,news
 *   php artisan legacy:import --skip-media   (faster dry run, keeps BLOBs out)
 *   php artisan legacy:import --media-path=/caminho/do/cms-antigo/media
 */
class ImportLegacyData extends Command
{
    protected $signature = 'legacy:import
        {--only= : Comma-separated list of steps to run (default: all)}
        {--skip-media : Do not extract BLOBs to the public disk (metadata only)}
        {--media-path= : Pasta media/ do CMS antigo (banners, imagens de páginas). Padrão: LEGACY_MEDIA_PATH ou legacy-univag-cms/media}
        {--data-path= : Pasta data/ do CMS antigo (custom-head.html, custom-body.html, custom.scss). Padrão: LEGACY_DATA_PATH ou legacy-univag-cms/data}';

    protected $description = 'Importa os dados das bases legadas (univag_cms + zoom_adm) para o novo schema Laravel.';

    private const MIME_EXT = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'image/gif' => 'gif',
        'application/pdf' => 'pdf',
    ];

    private array $steps = [
        'users', 'site_settings', 'manual_categories', 'manual_page_configs',
        'manuals', 'manual_videos', 'site_images', 'card_images', 'custom_code', 'modalities', 'news',
        'calendar_categories', 'calendar_events', 'contact_cards',
        'faq_categories', 'faqs', 'nivelamento', 'tutors', 'zoom_meetings',
    ];

    public function handle(): int
    {
        $only = $this->option('only') ? explode(',', (string) $this->option('only')) : $this->steps;

        // A base do CMS só é necessária se algum passo que não seja o do Zoom foi pedido
        // (permite `--only=zoom_meetings` sem acesso ao univag_cms).
        $needsCms = array_diff($only, ['zoom_meetings']) !== [];

        if ($needsCms && !$this->legacyConnectionWorks('legacy')) {
            $this->error('Não foi possível conectar à base legada "univag_cms" (ver LEGACY_DB_* no .env).');

            return self::FAILURE;
        }

        foreach ($this->steps as $step) {
            if (!in_array($step, $only, true)) {
                continue;
            }

            if ($step === 'zoom_meetings' && !$this->legacyConnectionWorks('legacy_zoom')) {
                $this->warn('Pulando reuniões Zoom: base legada "zoom_adm" indisponível.');
                continue;
            }

            $this->components->task($step, fn () => $this->{'import' . Str::studly($step)}());
        }

        $this->newLine();
        $this->info('Importação concluída.');

        return self::SUCCESS;
    }

    private function copyLegacyMediaFolder(): void
    {
        if ($this->option('skip-media')) {
            return;
        }

        $source = $this->option('media-path') ?: env('LEGACY_MEDIA_PATH') ?: base_path('legacy-univag-cms/media');
        if (!is_dir($source)) {
            $this->warn("Pasta media/ do CMS antigo não encontrada em {$source} — banners e imagens de páginas não foram copiados (use --media-path).");

            return;
        }

        $disk = Storage::disk('public');
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($source, \FilesystemIterator::SKIP_DOTS));
        foreach ($iterator as $file) {
            if (!$file->isFile()) {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen(rtrim($source, '/\\')) + 1));
            $disk->put('media/' . $relative, file_get_contents($file->getPathname()));
        }
    }

    private function legacyConnectionWorks(string $connection): bool
    {
        try {
            DB::connection($connection)->getPdo();

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    private function legacy(): \Illuminate\Database\Connection
    {
        return DB::connection('legacy');
    }

    private function legacyZoom(): \Illuminate\Database\Connection
    {
        return DB::connection('legacy_zoom');
    }

    private function tableExists(\Illuminate\Database\Connection $connection, string $table): bool
    {
        return Schema::connection($connection->getName())->hasTable($table);
    }

    // ── Steps ────────────────────────────────────────────────────────────

    private function importUsers(): void
    {
        if (!$this->tableExists($this->legacy(), 'cms_users')) {
            return;
        }

        foreach ($this->legacy()->table('cms_users')->get() as $row) {
            $avatar = $this->migrateBlob($row->avatar_data ?? null, $row->avatar_mime ?? null, null, 'avatars');

            User::query()->updateOrCreate(
                ['username' => $row->username],
                [
                    'name' => $row->username,
                    'email' => $row->email ?: null,
                    'password' => $row->password_hash, // already Argon2id — Laravel verifies it as-is
                    'role' => in_array($row->role ?? 'admin', ['admin', 'editor'], true) ? $row->role : 'admin',
                    'active' => (bool) ($row->active ?? true),
                    'avatar_path' => $avatar['path'] ?? null,
                    'ui_color' => $row->ui_color ?? null,
                    'ui_color_2' => $row->ui_color_2 ?? null,
                    'ui_grad_deg' => $row->ui_grad_deg ?? 135,
                    'ui_font' => $row->ui_font ?? null,
                ]
            );
        }

        // Legacy file-based fallback users (data/users.php: ['username' => 'argon2id hash']).
        $usersFile = base_path('legacy-univag-cms/data/users.php');
        if (is_file($usersFile)) {
            $fileUsers = require $usersFile;
            foreach ((is_array($fileUsers) ? $fileUsers : []) as $username => $hash) {
                User::query()->firstOrCreate(
                    ['username' => $username],
                    ['name' => $username, 'password' => $hash, 'role' => 'admin']
                );
            }
        }
    }

    private function importSiteSettings(): void
    {
        if (!$this->tableExists($this->legacy(), 'content_store')) {
            return;
        }

        $row = $this->legacy()->table('content_store')->where('store_key', 'main_content')->first();
        if (!$row) {
            return;
        }

        $content = json_decode((string) $row->store_value, true);
        if (!is_array($content)) {
            return;
        }

        // Point internal links to the new Laravel routes instead of the old *.php files.
        $json = $this->rewriteLegacyUrl(json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));

        // Filesystem media (banner desktop/mobile arts in media/slides, page images in
        // media/pages...) is copied to the public disk under media/, and every
        // "media/..." / "/media/..." reference is rewritten to its /storage URL.
        $this->copyLegacyMediaFolder();
        $json = preg_replace('#(?<=["\'(=\s])/?media/#', '/storage/media/', $json);

        SiteSetting::query()->updateOrCreate(['key' => 'main_content'], ['value' => $json]);
    }

    /** Old internal URLs → new routes (also the legacy router's own "/page?slug=x" format). */
    private function rewriteLegacyUrl(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = str_replace(
            ['manuais/index.php', 'contact.php', 'calendar.php', 'page.php?slug='],
            ['/manuals', '/contact', '/calendar', '/page/'],
            $value
        );

        return preg_replace('#/page\?slug=([a-z0-9-]+)#i', '/page/$1', $value);
    }

    private function importManualCategories(): void
    {
        if (!$this->tableExists($this->legacy(), 'manual_categories')) {
            return;
        }

        foreach ($this->legacy()->table('manual_categories')->get() as $row) {
            ManualCategory::query()->updateOrCreate(
                ['category_key' => $row->category_key],
                (array) $row
            );
        }
    }

    private function importManualPageConfigs(): void
    {
        if (!$this->tableExists($this->legacy(), 'manual_page_config')) {
            return;
        }

        foreach ($this->legacy()->table('manual_page_config')->get() as $row) {
            ManualPageConfig::query()->updateOrCreate(
                ['config_key' => $row->config_key],
                ['config_value' => $row->config_value]
            );
        }
    }

    private function importManuals(): void
    {
        if (!$this->tableExists($this->legacy(), 'manuals')) {
            return;
        }

        foreach ($this->legacy()->table('manuals')->get() as $row) {
            $image = $this->migrateBlob($row->image_data, $row->image_mime, $row->image_filename, 'manuals');
            $pdf = $this->migrateBlob($row->pdf_data, $row->pdf_mime, $row->pdf_filename, 'manuals');

            $this->upsertByLegacyId(Manual::class, $row->id, [
                'category' => $row->category,
                'title' => $row->title,
                'description' => $row->description,
                'image_path' => $image['path'] ?? null,
                'image_filename' => $image['filename'] ?? null,
                'media_type' => $row->media_type ?? 'pdf',
                'pdf_url' => $row->pdf_url,
                'pdf_path' => $pdf['path'] ?? null,
                'pdf_filename' => $pdf['filename'] ?? null,
                'video_url' => $row->video_url,
                'sort_order' => $row->sort_order ?? 0,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function importManualVideos(): void
    {
        if (!$this->tableExists($this->legacy(), 'manual_videos')) {
            return;
        }

        foreach ($this->legacy()->table('manual_videos')->get() as $row) {
            $this->upsertByLegacyId(ManualVideo::class, $row->id, [
                'category' => $row->category,
                'title' => $row->title,
                'video_url' => $row->video_url,
                'sort_order' => $row->sort_order ?? 0,
            ]);
        }
    }

    private function importSiteImages(): void
    {
        if (!$this->tableExists($this->legacy(), 'site_images')) {
            return;
        }

        foreach ($this->legacy()->table('site_images')->get() as $row) {
            $image = $this->migrateBlob($row->image_data, $row->image_mime, $row->image_filename, 'site-images');
            if (!$image) {
                continue;
            }

            SiteImage::query()->updateOrCreate(
                ['image_key' => $row->image_key],
                [
                    'image_path' => $image['path'],
                    'image_filename' => $image['filename'],
                    'image_size' => $row->image_size ?? strlen((string) $row->image_data),
                ]
            );
            NamedImage::forget((string) $row->image_key);
        }
    }

    /**
     * Legacy home cards got their image from named site images "why_img_{index}" /
     * "course_img_{index}", which took priority over the card's image URL. The new
     * editor keeps the image on the card itself (reordering-safe), so the imported
     * named image becomes the card's image URL.
     */
    private function importCardImages(): void
    {
        $content = app(SiteContentRepositoryInterface::class);
        foreach (['why_img_' => 'why_univag.cards', 'course_img_' => 'courses.items'] as $prefix => $listKey) {
            $cards = (array) $content->get($listKey, []);
            $changed = false;
            foreach ($cards as $i => $card) {
                if ($url = NamedImage::url($prefix . $i)) {
                    $cards[$i]['image'] = $url;
                    $changed = true;
                }
            }
            if ($changed) {
                $content->set($listKey, $cards);
            }
        }
    }

    /** Legacy data/custom-head.html, custom-body.html and custom.scss → CustomCodeService. */
    private function importCustomCode(): void
    {
        $dir = $this->option('data-path') ?: env('LEGACY_DATA_PATH') ?: base_path('legacy-univag-cms/data');
        if (!is_dir($dir)) {
            $this->warn("Pasta data/ do CMS antigo não encontrada em {$dir} — código personalizado não importado (use --data-path).");

            return;
        }

        $code = app(CustomCodeService::class);
        foreach (['custom-head.html' => CustomCodeService::HEAD, 'custom-body.html' => CustomCodeService::BODY, 'custom.scss' => CustomCodeService::SCSS] as $file => $key) {
            if (is_file("{$dir}/{$file}")) {
                $code->set($key, (string) file_get_contents("{$dir}/{$file}"));
            }
        }
    }

    private function importModalities(): void
    {
        if (!$this->tableExists($this->legacy(), 'modalities')) {
            return;
        }

        foreach ($this->legacy()->table('modalities')->get() as $row) {
            $image = $this->migrateBlob($row->image_data, $row->image_mime, $row->image_filename, 'modalities');

            $this->upsertByLegacyId(Modality::class, $row->id, [
                'title' => $row->title,
                'content' => $row->content,
                'cta_label' => $row->cta_label,
                'cta_url' => $row->cta_url,
                'image_path' => $image['path'] ?? null,
                'image_filename' => $image['filename'] ?? null,
                'sort_order' => $row->sort_order ?? 0,
                'active' => (bool) ($row->active ?? true),
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function importNews(): void
    {
        if (!$this->tableExists($this->legacy(), 'news')) {
            return;
        }

        foreach ($this->legacy()->table('news')->get() as $row) {
            $image = $this->migrateBlob($row->image_data, $row->image_mime, $row->image_filename, 'news');

            $this->upsertByLegacyId(News::class, $row->id, [
                'title' => $row->title,
                'excerpt' => $row->excerpt,
                'url' => $this->rewriteLegacyUrl($row->url),
                'image_path' => $image['path'] ?? null,
                'image_filename' => $image['filename'] ?? null,
                'published_at' => $row->published_at,
                'featured' => (bool) ($row->featured ?? false),
                'sort_order' => $row->sort_order ?? 0,
                'active' => (bool) ($row->active ?? true),
                'content_html' => $row->content_html ?? null,
                'author' => $row->author ?? '',
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function importCalendarCategories(): void
    {
        if (!$this->tableExists($this->legacy(), 'calendar_categories')) {
            return;
        }

        foreach ($this->legacy()->table('calendar_categories')->get() as $row) {
            CalendarCategory::query()->updateOrCreate(
                ['slug' => $row->slug],
                ['name' => $row->name, 'color_primary' => $row->color_primary, 'color_secondary' => $row->color_secondary, 'sort_order' => $row->sort_order]
            );
        }
    }

    private function importCalendarEvents(): void
    {
        if (!$this->tableExists($this->legacy(), 'academic_calendar')) {
            return;
        }

        foreach ($this->legacy()->table('academic_calendar')->get() as $row) {
            $this->upsertByLegacyId(CalendarEvent::class, $row->id, [
                'title' => $row->title,
                'description' => $row->description,
                'date_start' => $row->date_start,
                'date_end' => $row->date_end,
                'category' => $row->category,
                'active' => (bool) ($row->active ?? true),
                'created_at' => $row->created_at,
            ]);
        }
    }

    private function importContactCards(): void
    {
        if (!$this->tableExists($this->legacy(), 'contact_cards')) {
            return;
        }

        foreach ($this->legacy()->table('contact_cards')->get() as $row) {
            $image = $this->migrateBlob($row->image_data, $row->image_mime, $row->image_filename, 'contact-cards');
            $localImage = $this->migrateBlob($row->local_image_data, $row->local_image_mime, $row->local_image_filename, 'contact-cards');

            $this->upsertByLegacyId(ContactCard::class, $row->id, [
                'title' => $row->title,
                'phones' => $row->phones,
                'whatsapps' => $row->whatsapps,
                'emails' => $row->emails,
                'sort_order' => $row->sort_order ?? 0,
                'active' => (bool) ($row->active ?? true),
                'hours' => $row->hours,
                'address' => $row->address,
                'maps_embed' => $row->maps_embed,
                // Older legacy schemas may lack these (ContactModel added them on the fly).
                'icon_config' => $row->icon_config ?? null,
                'show_tutors' => (bool) ($row->show_tutors ?? false),
                'image_path' => $image['path'] ?? null,
                'image_filename' => $image['filename'] ?? null,
                'local_image_path' => $localImage['path'] ?? null,
                'local_image_filename' => $localImage['filename'] ?? null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function importFaqCategories(): void
    {
        if (!$this->tableExists($this->legacy(), 'faq_categories')) {
            return;
        }

        foreach ($this->legacy()->table('faq_categories')->get() as $row) {
            FaqCategory::query()->updateOrCreate(
                ['slug' => $row->slug],
                ['name' => $row->name, 'sort_order' => $row->sort_order]
            );
        }
    }

    private function importFaqs(): void
    {
        if (!$this->tableExists($this->legacy(), 'faqs')) {
            return;
        }

        foreach ($this->legacy()->table('faqs')->get() as $row) {
            $this->upsertByLegacyId(Faq::class, $row->id, [
                'question' => $row->question,
                'answer' => $row->answer,
                'category' => $row->category,
                'sort_order' => $row->sort_order ?? 0,
                'active' => (bool) ($row->active ?? true),
                'created_at' => $row->created_at,
            ]);
        }
    }

    private function importNivelamento(): void
    {
        if (!$this->tableExists($this->legacy(), 'nivelamento')) {
            return;
        }

        foreach ($this->legacy()->table('nivelamento')->get() as $row) {
            $cover = $this->migrateBlob($row->cover_data, $row->cover_mime, $row->cover_filename, 'nivelamento');
            $certificate = $this->migrateBlob($row->certificate_data, $row->certificate_mime, $row->certificate_filename, 'nivelamento');
            $photo = $this->migrateBlob($row->instructor_photo_data, $row->instructor_photo_mime, $row->instructor_photo_filename, 'nivelamento');
            $edital = $this->migrateBlob($row->edital_data, $row->edital_mime, $row->edital_filename, 'nivelamento');

            $this->upsertByLegacyId(Nivelamento::class, $row->id, [
                'title' => $row->title,
                'carga_horaria' => $row->carga_horaria,
                'ementa' => $row->ementa,
                'instructor_name' => $row->instructor_name,
                'instructor_email' => $row->instructor_email,
                'registration_start' => $row->registration_start,
                'registration_end' => $row->registration_end,
                'classes_start' => $row->classes_start,
                'enrollment_url' => $row->enrollment_url,
                'cover_path' => $cover['path'] ?? null,
                'cover_filename' => $cover['filename'] ?? null,
                'certificate_path' => $certificate['path'] ?? null,
                'certificate_filename' => $certificate['filename'] ?? null,
                'instructor_photo_path' => $photo['path'] ?? null,
                'instructor_photo_filename' => $photo['filename'] ?? null,
                'edital_path' => $edital['path'] ?? null,
                'edital_filename' => $edital['filename'] ?? null,
                'sort_order' => $row->sort_order ?? 0,
                'active' => (bool) ($row->active ?? true),
                'created_at' => $row->created_at,
            ]);
        }
    }

    private function importTutors(): void
    {
        if (!$this->tableExists($this->legacy(), 'tutors')) {
            return;
        }

        foreach ($this->legacy()->table('tutors')->get() as $row) {
            $photo = $this->migrateBlob($row->photo_data ?? null, $row->photo_mime ?? null, null, 'tutors');

            $this->upsertByLegacyId(Tutor::class, $row->id, [
                'name' => $row->name,
                'email' => $row->email,
                'ava_chat_url' => $row->ava_chat_url,
                'schedule' => $row->schedule,
                'courses' => $row->courses,
                'modalities' => $row->modalities,
                'active' => (bool) ($row->active ?? true),
                'sort_order' => $row->sort_order ?? 0,
                'photo_path' => $photo['path'] ?? null,
                'created_at' => $row->created_at,
                'updated_at' => $row->updated_at,
            ]);
        }
    }

    private function importZoomMeetings(): void
    {
        if (!$this->tableExists($this->legacyZoom(), 'meetings')) {
            return;
        }

        foreach ($this->legacyZoom()->table('meetings')->get() as $row) {
            $meeting = Meeting::query()->updateOrCreate(
                ['zoom_meeting_id' => $row->zoom_meeting_id],
                [
                    'host_email' => $row->host_email,
                    'topic' => $row->topic,
                    'curso' => $row->curso,
                    'professor' => $row->professor,
                    'recurring' => (bool) $row->recurring,
                    'join_url' => $row->join_url,
                    'start_url' => $row->start_url,
                    'scheduled_at' => $row->scheduled_at,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]
            );

            $hosts = $this->legacyZoom()->table('alternative_hosts')->where('meeting_id', $row->id)->pluck('email');
            foreach ($hosts as $email) {
                AlternativeHost::query()->firstOrCreate(['meeting_id' => $meeting->id, 'email' => $email]);
            }
        }
    }

    // ── Helpers ──────────────────────────────────────────────────────────

    /**
     * Upserts a row preserving the legacy numeric id (so it can be re-run
     * idempotently and relations keyed by this id — e.g. alternative_hosts —
     * stay consistent). Goes through the query builder, not Eloquent's
     * updateOrCreate(), because `id` is intentionally not mass-assignable.
     */
    private function upsertByLegacyId(string $modelClass, int $legacyId, array $attributes): void
    {
        /** @var \Illuminate\Database\Eloquent\Model $instance */
        $instance = new $modelClass();

        DB::table($instance->getTable())->updateOrInsert(['id' => $legacyId], $attributes);
    }

    private function migrateBlob(mixed $data, ?string $mime, ?string $filenameHint, string $folder): ?array
    {
        if ($data === null || $data === '' || $this->option('skip-media')) {
            return null;
        }

        $extension = self::MIME_EXT[$mime] ?? pathinfo((string) $filenameHint, PATHINFO_EXTENSION) ?: 'bin';
        $filename = Str::random(16) . '.' . $extension;
        $path = "{$folder}/{$filename}";

        Storage::disk('public')->put($path, $data);

        return ['path' => $path, 'filename' => $filenameHint ?: $filename];
    }
}

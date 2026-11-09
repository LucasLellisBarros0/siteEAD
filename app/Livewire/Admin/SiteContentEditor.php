<?php

declare(strict_types=1);

namespace App\Livewire\Admin;

use App\Domain\Cms\Repositories\SiteContentRepositoryInterface;
use App\Domain\Cms\Services\CustomCodeService;
use App\Domain\Cms\Services\SiteImageUploader;
use App\Domain\Cms\Support\NamedImage;
use App\Domain\Cms\Support\SafeSvg;
use App\Domain\Shared\Events\AuditableAction;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

/**
 * Homepage builder, backed by {@see SiteContentRepositoryInterface}.
 * Replaces the legacy admin/content.php: site identity and logos, menus and
 * footer (social links, e-MEC QR, copyright…), home sections (por que Univag,
 * cursos, bolsas, estrutura), cookie banner and — admin only — custom
 * head/body HTML and SCSS. Banners live in Admin\Banners.
 *
 * Only the sections listed in EDITABLE are loaded into / written back from
 * the component; everything else in the content JSON (pages, sobre,
 * ava_guide...) is preserved untouched on save.
 */
#[Layout('components.layouts.admin', ['title' => 'Conteúdo do Site'])]
class SiteContentEditor extends Component
{
    use WithFileUploads;

    // Hero banners have their own screen (Admin\Banners / HeroBannerService) — never written here.
    private const EDITABLE = ['site', 'why_univag', 'courses', 'scholarships', 'structure'];

    public const TABS = ['identity' => 'Identidade', 'menus' => 'Menus e rodapé', 'sections' => 'Seções da home', 'notices' => 'Avisos e código'];

    /** Social networks offered in the footer (legacy list, with each network's brand color). */
    public const SOCIAL_NETWORKS = [
        'bi-instagram' => ['Instagram', '#E1306C'],
        'bi-facebook' => ['Facebook', '#1877F2'],
        'bi-youtube' => ['YouTube', '#FF0000'],
        'bi-linkedin' => ['LinkedIn', '#0A66C2'],
        'bi-twitter-x' => ['X (Twitter)', '#000000'],
        'bi-tiktok' => ['TikTok', '#010101'],
        'bi-whatsapp' => ['WhatsApp', '#25D366'],
    ];

    /**
     * Named site images (site_images.image_key) editable here, with their upload rules.
     * Legacy accepted SVG for logos/favicon; SVGs are screened by SafeSvg.
     */
    public const NAMED_UPLOADS = [
        'logo_nav' => ['label' => 'Logo do cabeçalho', 'help' => 'SVG ou PNG com fundo transparente.', 'mimes' => 'png,jpg,jpeg,webp,gif,svg', 'max' => 2048],
        'logo_footer' => ['label' => 'Logo do rodapé', 'help' => 'SVG ou PNG com fundo transparente (versão clara para fundo escuro).', 'mimes' => 'png,jpg,jpeg,webp,gif,svg', 'max' => 2048],
        'favicon' => ['label' => 'Favicon', 'help' => '.ico ou .png quadrado (32×32 ou 64×64).', 'mimes' => 'ico,png,svg', 'max' => 512],
        'emec_qr' => ['label' => 'QR Code e-MEC', 'help' => 'Exibido no rodapé, ao lado do logo. Sem imagem, o bloco não aparece.', 'mimes' => 'png,jpg,jpeg,webp,gif', 'max' => 2048],
        'scholarships_cover' => ['label' => 'Capa da seção Bolsas', 'help' => 'Formato 160×214px. Sem capa, a lista ocupa a largura toda.', 'mimes' => 'png,jpg,jpeg,webp,gif', 'max' => 4096],
        'cookie_policy_pdf' => ['label' => 'PDF da política de privacidade', 'help' => 'Usado no link do aviso de cookies apenas quando a URL estiver vazia (URL sobrepõe PDF).', 'mimes' => 'pdf', 'max' => 10240],
    ];

    /** Blank rows for each repeatable list, keyed by dotted path inside $content. */
    private const BLANK_ROWS = [
        'site.top_links' => ['label' => '', 'url' => '', 'icon' => ''],
        'site.main_menu' => ['label' => '', 'url' => ''],
        'site.footer_ctas' => ['label' => '', 'url' => ''],
        'site.footer_columns' => ['title' => '', 'title_color' => '', 'links' => []],
        'site.addresses' => ['title' => '', 'description' => '', 'url' => ''],
        'site.social_links' => ['icon' => 'bi-instagram', 'color' => '#E1306C', 'label' => 'Instagram', 'url' => ''],
        'why_univag.cards' => ['title' => '', 'slug' => '', 'url' => '', 'image' => '', 'icon' => '', 'filter_color' => ''],
        'courses.items' => ['title' => '', 'image' => '', 'tags' => [], 'url' => ''],
        'scholarships.items' => ['label' => '', 'url' => ''],
    ];

    public string $tab = 'identity';

    /** @var array<string, mixed> */
    public array $content = [];

    /**
     * Pending image uploads, keyed by the image field's dotted path with
     * dots replaced by "|" (keeps Livewire from nesting the key).
     */
    public array $imageUploads = [];

    /** Pending named-image uploads, keyed by image_key (see NAMED_UPLOADS). */
    public array $named = [];

    // Custom code (admin only)
    public string $customHead = '';
    public string $customBody = '';
    public string $customScss = '';

    public function mount(SiteContentRepositoryInterface $siteContent, CustomCodeService $code): void
    {
        $this->content = Arr::only($siteContent->all(), self::EDITABLE);

        // Defaults for keys that older content may not have.
        $this->content['site'] += [
            'copyright' => '', 'campus_cta_text' => 'Veja como chegar', 'campus_cta_color' => '#ffffff',
            'emec_qr_label' => 'Consulta e-MEC', 'emec_qr_url' => '', 'social_links' => [],
        ];
        $this->content['site']['cookie_banner'] = (array) ($this->content['site']['cookie_banner'] ?? []) + [
            'enabled' => false, 'text' => '', 'button_text' => 'Prosseguir', 'policy_text' => 'Política de Privacidade', 'policy_url' => '',
        ];

        // Tags are edited as one-per-line text.
        foreach ($this->content['courses']['items'] ?? [] as $i => $course) {
            $this->content['courses']['items'][$i]['tags'] = implode("\n", (array) ($course['tags'] ?? []));
        }

        if (Gate::allows('manage-custom-code')) {
            $this->customHead = $code->get(CustomCodeService::HEAD);
            $this->customBody = $code->get(CustomCodeService::BODY);
            $this->customScss = $code->get(CustomCodeService::SCSS);
        }
    }

    public function render()
    {
        return view('livewire.admin.site-content-editor', [
            'namedUrls' => collect(self::NAMED_UPLOADS)->mapWithKeys(fn ($cfg, $key) => [$key => NamedImage::url($key)])->all(),
            'canEditCode' => Gate::allows('manage-custom-code'),
        ]);
    }

    public function setTab(string $tab): void
    {
        $this->tab = array_key_exists($tab, self::TABS) ? $tab : 'identity';
    }

    // ── Repeatable lists ─────────────────────────────────────────────────

    public function addRow(string $path): void
    {
        if (preg_match('/^site\.footer_columns\.\d+\.links$/', $path)) {
            $row = ['label' => '', 'url' => ''];
        } else {
            abort_unless(isset(self::BLANK_ROWS[$path]), 400);
            $row = self::BLANK_ROWS[$path];
            if ($path === 'courses.items') {
                $row['tags'] = '';
            }
        }

        $list = data_get($this->content, $path, []);
        $list[] = $row;
        data_set($this->content, $path, $list);
    }

    public function removeRow(string $path, int $index): void
    {
        $list = data_get($this->content, $path);
        abort_unless(is_array($list), 400);
        unset($list[$index]);
        data_set($this->content, $path, array_values($list));
        $this->imageUploads = [];
    }

    public function moveRow(string $path, int $index, int $direction): void
    {
        $list = data_get($this->content, $path);
        $target = $index + ($direction < 0 ? -1 : 1);
        if (!is_array($list) || !isset($list[$index], $list[$target])) {
            return;
        }
        [$list[$index], $list[$target]] = [$list[$target], $list[$index]];
        data_set($this->content, $path, $list);
        $this->imageUploads = [];
    }

    /** Picking a network in a social row applies that network's default label and color (legacy). */
    public function updatedContent($value, string $key): void
    {
        if (preg_match('/^site\.social_links\.(\d+)\.icon$/', $key, $m) && isset(self::SOCIAL_NETWORKS[$value])) {
            [$label, $color] = self::SOCIAL_NETWORKS[$value];
            $this->content['site']['social_links'][$m[1]]['label'] = $label;
            $this->content['site']['social_links'][$m[1]]['color'] = $color;
        }
    }

    // ── Image uploads ────────────────────────────────────────────────────

    /** Stores the file as soon as it's picked and writes its public URL into the field. */
    public function updatedImageUploads($file, string $key): void
    {
        $this->validateOnly("imageUploads.{$key}", ["imageUploads.{$key}" => 'image|mimes:jpg,jpeg,png,gif,webp|max:5120'], [], ["imageUploads.{$key}" => 'imagem']);

        $path = str_replace('|', '.', $key);
        abort_unless(Str::endsWith($path, '.image') && data_get($this->content, $path) !== null, 400);

        $stored = $file->store('site-content', 'public');
        data_set($this->content, $path, Storage::url($stored));
        unset($this->imageUploads[$key]);
    }

    /** Named images (logos, favicon, e-MEC QR, bolsas cover, policy PDF) are stored as soon as they're picked. */
    public function updatedNamed($file, string $key): void
    {
        abort_unless(isset(self::NAMED_UPLOADS[$key]), 400);
        $cfg = self::NAMED_UPLOADS[$key];

        $this->validateOnly("named.{$key}", [
            "named.{$key}" => ['file', 'mimes:' . $cfg['mimes'], 'max:' . $cfg['max'], new SafeSvg()],
        ], [], ["named.{$key}" => mb_strtolower($cfg['label'])]);

        app(SiteImageUploader::class)->store($key, $file);
        unset($this->named[$key]);
        AuditableAction::dispatch('site_image.updated', description: "{$cfg['label']} atualizado");
        session()->now('flash', ['message' => "{$cfg['label']} atualizado.", 'type' => 'success']);
    }

    public function removeNamed(string $key): void
    {
        abort_unless(isset(self::NAMED_UPLOADS[$key]), 400);
        app(SiteImageUploader::class)->delete($key);
        AuditableAction::dispatch('site_image.removed', 'warning', description: self::NAMED_UPLOADS[$key]['label'] . ' removido');
        session()->now('flash', ['message' => self::NAMED_UPLOADS[$key]['label'] . ' removido.', 'type' => 'success']);
    }

    // ── Save ─────────────────────────────────────────────────────────────

    public function save(SiteContentRepositoryInterface $siteContent): void
    {
        $this->dropEmptyRows();

        $color = ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'];
        $this->validate([
            'content.site.site_name' => 'required|string|max:255',
            'content.site.logo_text' => 'required|string|max:255',
            'content.site.copyright' => 'nullable|string|max:255',
            'content.site.whatsapp_button.phone' => ['nullable', 'regex:/^\d{10,15}$/'],
            'content.site.campus_cta_color' => $color,
            'content.site.footer_columns.*.title_color' => $color,
            'content.site.social_links.*.icon' => ['required', 'in:' . implode(',', array_keys(self::SOCIAL_NETWORKS))],
            'content.site.social_links.*.color' => $color,
            'content.site.social_links.*.url' => 'nullable|url|max:2000',
            'content.site.emec_qr_url' => 'nullable|url|max:2000',
            'content.site.cookie_banner.text' => 'nullable|string|max:2000',
            'content.site.main_menu.*.label' => 'required|string|max:255',
            'content.why_univag.cards.*.title' => 'required|string|max:255',
            'content.why_univag.cards.*.slug' => ['nullable', 'regex:/^[a-z0-9-]*$/'],
            'content.why_univag.cards.*.filter_color' => ['nullable', 'regex:/^(#[0-9a-fA-F]{6}([0-9a-fA-F]{2})?|rgba?\(\s*[\d.\s,%]+\))$/'],
            'content.courses.items.*.title' => 'required|string|max:255',
            'content.scholarships.items.*.label' => 'required|string|max:255',
        ], [
            'content.site.whatsapp_button.phone.regex' => 'Use só dígitos com DDI e DDD, ex.: 5565999998888.',
            'content.why_univag.cards.*.slug.regex' => 'Use só letras minúsculas, números e hífen.',
            'content.why_univag.cards.*.filter_color.regex' => 'Use uma cor como #0d1266, #0d126680 ou rgba(13,18,102,.6).',
            '*.regex' => 'Use uma cor no formato #RRGGBB.',
        ], [
            'content.site.site_name' => 'nome do site',
            'content.site.logo_text' => 'texto do logo',
            'content.site.main_menu.*.label' => 'texto do menu',
            'content.site.social_links.*.url' => 'link da rede social',
            'content.site.emec_qr_url' => 'link do e-MEC',
            'content.why_univag.cards.*.title' => 'título do card',
            'content.courses.items.*.title' => 'título do curso',
            'content.scholarships.items.*.label' => 'nome da bolsa',
        ]);

        $edited = $this->content;

        foreach ($edited['courses']['items'] ?? [] as $i => $course) {
            $edited['courses']['items'][$i]['tags'] = self::lines($course['tags'] ?? '');
        }
        $edited['scholarships']['enabled'] = (bool) ($edited['scholarships']['enabled'] ?? false);
        $edited['site']['cookie_banner']['enabled'] = (bool) ($edited['site']['cookie_banner']['enabled'] ?? false);
        $edited['site']['whatsapp_button']['enabled'] = (bool) ($edited['site']['whatsapp_button']['enabled'] ?? false);
        // Legacy: invalid/empty color falls back to WhatsApp green, empty icon to "whatsapp".
        if (!preg_match('/^#[0-9a-fA-F]{6}$/', (string) ($edited['site']['whatsapp_button']['color'] ?? ''))) {
            $edited['site']['whatsapp_button']['color'] = '#25D366';
        }
        if (!preg_match('/^[a-z0-9-]+$/', (string) ($edited['site']['whatsapp_button']['icon'] ?? ''))) {
            $edited['site']['whatsapp_button']['icon'] = 'whatsapp';
        }

        // Merge into the full document so non-edited sections are preserved.
        $siteContent->save(array_replace($siteContent->all(), $edited));

        AuditableAction::dispatch('content_updated', description: 'Conteúdo da home atualizado');
        session()->now('flash', ['message' => 'Conteúdo salvo com sucesso.', 'type' => 'success']);
    }

    /** Custom head/body HTML and SCSS — admin only (it runs on every page of the site). */
    public function saveCode(CustomCodeService $code): void
    {
        Gate::authorize('manage-custom-code');
        $this->resetErrorBag('customScss');

        if (trim($this->customScss) !== '' && ($error = CustomCodeService::lastError($this->customScss)) !== null) {
            $this->addError('customScss', 'Erro de sintaxe no SCSS: ' . $error);

            return;
        }

        $code->set(CustomCodeService::HEAD, $this->customHead);
        $code->set(CustomCodeService::BODY, $this->customBody);
        $code->set(CustomCodeService::SCSS, $this->customScss);

        AuditableAction::dispatch('custom_code_updated', 'warning', description: 'Código personalizado (head/body/SCSS) alterado');
        session()->now('flash', ['message' => 'Código personalizado salvo.', 'type' => 'success']);
    }

    /**
     * Legacy discarded footer columns without title, links without text and
     * menu/social rows left completely blank, instead of refusing to save.
     */
    private function dropEmptyRows(): void
    {
        $blank = fn (array $row, array $fields) => collect($fields)->every(fn ($f) => trim((string) ($row[$f] ?? '')) === '');

        $site = &$this->content['site'];
        $site['footer_columns'] = array_values(array_filter(
            array_map(function ($col) use ($blank) {
                $col['links'] = array_values(array_filter((array) ($col['links'] ?? []), fn ($l) => !$blank($l, ['label'])));

                return $col;
            }, (array) ($site['footer_columns'] ?? [])),
            fn ($col) => !$blank($col, ['title']),
        ));
        foreach (['top_links' => ['label', 'url'], 'main_menu' => ['label', 'url'], 'footer_ctas' => ['label', 'url'], 'addresses' => ['title', 'description']] as $list => $fields) {
            $site[$list] = array_values(array_filter((array) ($site[$list] ?? []), fn ($row) => !$blank($row, $fields)));
        }
        $site['social_links'] = array_values(array_filter((array) ($site['social_links'] ?? []), fn ($row) => !$blank($row, ['url', 'label'])));
        unset($site);
    }

    /** @return list<string> */
    private static function lines(mixed $text): array
    {
        if (is_array($text)) {
            return array_values($text);
        }

        return array_values(array_filter(array_map('trim', preg_split('/\R/', (string) $text)), fn ($l) => $l !== ''));
    }
}

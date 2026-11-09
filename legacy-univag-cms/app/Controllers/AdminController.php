<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\View;
use App\Models\ContentModel;
use App\Models\SiteImageModel;
use App\Models\UserModel;

final class AdminController
{
    private ContentModel $contentModel;
    private UserModel $userModel;
    private SiteImageModel $siteImageModel;

    public function __construct()
    {
        $this->contentModel   = new ContentModel();
        $this->userModel      = new UserModel();
        $this->siteImageModel = new SiteImageModel();
    }

    public function login(): void
    {
        if (is_logged_in()) {
            header('Location: index.php');
            exit;
        }

        $error = '';
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $identifier = trim((string) ($_POST['username'] ?? ''));
            $password   = (string) ($_POST['password'] ?? '');

            if (!admin_attempt_login($identifier, $password)) {
                $error = 'E-mail/usuário ou senha inválidos.';
            } else {
                header('Location: index.php');
                exit;
            }
        }

        View::render('admin.login', ['error' => $error]);
    }

    public function logout(): void
    {
        admin_logout();
        header('Location: login.php');
        exit;
    }

    public function dashboard(): void
    {
        require_login();
        $content = $this->contentModel->getAll();
        $slides = $this->sortedSlides($content);
        $activeSlides = array_values(array_filter($slides, static fn(array $slide): bool => !empty($slide['active'])));
        $newsCount = (new \App\Models\NewsModel())->count();

        View::render('admin.dashboard', [
            'title' => 'Dashboard',
            'active' => 'dashboard',
            'flash' => $this->consumeFlash(),
            'content' => $content,
            'slides' => $slides,
            'activeSlides' => $activeSlides,
            'newsCount' => $newsCount,
        ]);
    }

    public function banners(): void
    {
        require_login();
        $content = $this->contentModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = (string) ($_POST['action'] ?? '');
            $id = (string) ($_POST['id'] ?? '');

            if ($action === 'toggle' && $id !== '') {
                $slide = $this->findSlide($content, $id);
                if ($slide) {
                    $slide['active'] = empty($slide['active']);
                    $this->replaceSlide($content, $id, $slide);
                }
            }

            if ($action === 'delete' && $id !== '') {
                $this->deleteSlide($content, $id);
            }

            if ($action === 'order' && $id !== '') {
                $slide = $this->findSlide($content, $id);
                if ($slide) {
                    $slide['order'] = (int) ($_POST['order'] ?? 0);
                    $this->replaceSlide($content, $id, $slide);
                }
            }

            $this->contentModel->save($content);
            $this->flash('Banners atualizados com sucesso.');
            header('Location: banners.php');
            exit;
        }

        View::render('admin.banners', [
            'title' => 'Gerenciar Banners',
            'active' => 'banners',
            'flash' => $this->consumeFlash(),
            'slides' => $this->sortedSlides($content),
        ]);
    }

    public function uploadBanner(): void
    {
        require_login();
        $flash = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $content = $this->contentModel->getAll();
            $data = $_POST;

            try {
                $image = trim((string) ($_POST['image'] ?? ''));
                if (!empty($_FILES['image_file']['name'])) {
                    $image = $this->uploadImage($_FILES['image_file']);
                }
                $data['image'] = $image;

                if (!empty($_FILES['image_mobile_file']['name'])) {
                    $data['image_mobile'] = $this->uploadImage($_FILES['image_mobile_file']);
                }

                $slide = $this->normalizeSlide($data);
                if ($slide['image'] === '') {
                    throw new \RuntimeException('Imagem obrigatoria.');
                }

                $content['hero']['slides'][] = $slide;
                $this->contentModel->save($content);
                $this->flash('Banner adicionado com sucesso.');
                header('Location: banners.php');
                exit;
            } catch (\Throwable $error) {
                $flash = ['message' => $error->getMessage(), 'type' => 'error'];
            }
        }

        View::render('admin.banner_form', [
            'title' => 'Novo Banner',
            'active' => 'upload',
            'flash' => $flash,
            'slide' => null,
            'isEdit' => false,
        ]);
    }

    public function editBanner(string $id): void
    {
        require_login();
        $content = $this->contentModel->getAll();
        $slide = $this->findSlide($content, $id);

        if (!$slide) {
            $this->flash('Banner nao encontrado.', 'error');
            header('Location: banners.php');
            exit;
        }

        $flash = null;

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $data = $_POST;
            try {
                $image = trim((string) ($_POST['image'] ?? $slide['image']));
                if (!empty($_FILES['image_file']['name'])) {
                    $image = $this->uploadImage($_FILES['image_file']);
                }
                $data['image'] = $image;

                $data['image_mobile'] = trim((string) ($_POST['image_mobile'] ?? ($slide['image_mobile'] ?? '')));
                if (!empty($_FILES['image_mobile_file']['name'])) {
                    $data['image_mobile'] = $this->uploadImage($_FILES['image_mobile_file']);
                }

                $updated = $this->normalizeSlide($data, $slide);
                $this->replaceSlide($content, $id, $updated);
                $this->contentModel->save($content);
                $this->flash('Banner atualizado com sucesso.');
                header('Location: banners.php');
                exit;
            } catch (\Throwable $error) {
                $flash = ['message' => $error->getMessage(), 'type' => 'error'];
                $slide = $this->normalizeSlide($data, $slide);
            }
        }

        View::render('admin.banner_form', [
            'title' => 'Editar Banner',
            'active' => 'banners',
            'flash' => $flash,
            'slide' => $slide,
            'isEdit' => true,
        ]);
    }

    public function content(): void
    {
        require_login();
        $content = $this->contentModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $content['site']['site_name']       = trim((string) ($_POST['site_name']       ?? $content['site']['site_name']));
            $content['site']['logo_text']       = trim((string) ($_POST['logo_text']       ?? $content['site']['logo_text']));
            $content['site']['privacy_text']    = trim((string) ($_POST['privacy_text']    ?? $content['site']['privacy_text']));
            $content['site']['privacy_url']     = trim((string) ($_POST['privacy_url']     ?? $content['site']['privacy_url']));
            $content['site']['copyright']       = trim((string) ($_POST['copyright']       ?? ($content['site']['copyright'] ?? '')));
            $content['site']['campus_cta_text']  = trim((string) ($_POST['campus_cta_text']  ?? ($content['site']['campus_cta_text']  ?? 'Veja como chegar')));
            $content['site']['campus_cta_color'] = trim((string) ($_POST['campus_cta_color'] ?? ($content['site']['campus_cta_color'] ?? '#ffffff')));
            // Favicon upload / remove
            if (!empty($_POST['favicon_remove'])) {
                $this->siteImageModel->delete('favicon');
            } elseif (!empty($_FILES['favicon_image']['name'])) {
                try {
                    $this->siteImageModel->saveUpload($_FILES['favicon_image'], 'favicon');
                } catch (\Throwable $uploadError) {
                    $this->flash('Erro no upload do favicon: ' . $uploadError->getMessage(), 'error');
                    header('Location: content.php');
                    exit;
                }
            }
            $content['site']['whatsapp_number'] = preg_replace('/\D/', '', (string) ($_POST['wa_phone'] ?? $_POST['whatsapp_number'] ?? ''));
            $content['site']['whatsapp_button'] = [
                'enabled' => !empty($_POST['wa_enabled']),
                'phone'   => preg_replace('/\D/', '', (string) ($_POST['wa_phone'] ?? '')),
                'color'   => preg_match('/^#[0-9a-fA-F]{6}$/', (string)($_POST['wa_color'] ?? '')) ? $_POST['wa_color'] : '#25D366',
                'icon'    => preg_match('/^[a-z0-9\-]+$/', (string)($_POST['wa_icon'] ?? '')) ? $_POST['wa_icon'] : 'whatsapp',
            ];

            // Logo + QR code uploads
            foreach (['logo_nav', 'logo_footer', 'emec_qr'] as $logoKey) {
                if (!empty($_FILES[$logoKey]['name'])) {
                    try {
                        $this->siteImageModel->saveUpload($_FILES[$logoKey], $logoKey);
                    } catch (\Throwable $uploadError) {
                        $this->flash('Erro no upload: ' . $uploadError->getMessage(), 'error');
                        header('Location: content.php');
                        exit;
                    }
                }
            }
            if (!empty($_POST['emec_qr_remove'])) { $this->siteImageModel->delete('emec_qr'); }
            $content['site']['emec_qr_label'] = trim((string) ($_POST['emec_qr_label'] ?? ($content['site']['emec_qr_label'] ?? 'Consulta e-MEC')));
            $content['site']['emec_qr_url']   = trim((string) ($_POST['emec_qr_url']   ?? ($content['site']['emec_qr_url']   ?? '')));

            if (isset($_POST['top_links'])) { $content['site']['top_links'] = post_list('top_links', ['label', 'url', 'icon']); }
            if (isset($_POST['main_menu'])) { $content['site']['main_menu'] = post_list('main_menu', ['label', 'url']); }
            if (isset($_POST['footer_ctas'])) { $content['site']['footer_ctas'] = post_list('footer_ctas', ['label', 'url']); }
            if (isset($_POST['addresses'])) { $content['site']['addresses'] = post_list('addresses', ['title', 'description', 'url']); }
            if (isset($_POST['social_links'])) { $content['site']['social_links'] = post_list('social_links', ['icon', 'color', 'label', 'url']); }
            $content['why_univag']['title'] = trim((string) ($_POST['why_title'] ?? $content['why_univag']['title']));
            if (isset($_POST['why_cards'])) { $content['why_univag']['cards'] = post_list('why_cards', ['title', 'slug', 'url', 'icon', 'filter_color']); }
            foreach (($_FILES['why_img']['name'] ?? []) as $i => $fname) {
                if (empty($fname)) continue;
                try {
                    $file = [
                        'name'     => $fname,
                        'type'     => $_FILES['why_img']['type'][$i],
                        'tmp_name' => $_FILES['why_img']['tmp_name'][$i],
                        'error'    => $_FILES['why_img']['error'][$i],
                        'size'     => $_FILES['why_img']['size'][$i],
                    ];
                    $this->siteImageModel->saveUpload($file, 'why_img_' . $i);
                } catch (\Throwable $uploadError) {
                    $this->flash('Erro no upload do card ' . ($i+1) . ': ' . $uploadError->getMessage(), 'error');
                    header('Location: content.php');
                    exit;
                }
            }
            if (isset($_POST['course_items'])) {
                $items = [];
                foreach ($_POST['course_items'] as $i => $item) {
                    $tags = array_values(array_filter(array_map('trim', explode(',', (string)($item['tags'] ?? '')))));
                    $items[] = [
                        'title' => trim((string)($item['title'] ?? '')),
                        'tags'  => $tags,
                        'url'   => trim((string)($item['url'] ?? '')),
                    ];
                }
                $content['courses']['items'] = $items;
            }
            foreach (($_FILES['course_img']['name'] ?? []) as $i => $fname) {
                if (empty($fname)) continue;
                try {
                    $file = [
                        'name'     => $fname,
                        'type'     => $_FILES['course_img']['type'][$i],
                        'tmp_name' => $_FILES['course_img']['tmp_name'][$i],
                        'error'    => $_FILES['course_img']['error'][$i],
                        'size'     => $_FILES['course_img']['size'][$i],
                    ];
                    $this->siteImageModel->saveUpload($file, 'course_img_' . $i);
                } catch (\Throwable $uploadError) {
                    $this->flash('Erro no upload do card ' . ($i+1) . ': ' . $uploadError->getMessage(), 'error');
                    header('Location: content.php');
                    exit;
                }
            }
            $content['modalities']['title'] = trim((string) ($_POST['modalities_title'] ?? $content['modalities']['title']));
            if (isset($_POST['modalities_items'])) { $content['modalities']['items'] = post_list('modalities_items', ['title', 'image', 'content', 'cta_label', 'cta_url']); }
            // Scholarships enabled toggle
            $content['scholarships']['enabled'] = !empty($_POST['scholarships_enabled']);
            // Scholarships items
            if (isset($_POST['scholarships_items'])) {
                $items = [];
                foreach ($_POST['scholarships_items'] as $item) {
                    $label = trim((string)($item['label'] ?? ''));
                    $items[] = ['label' => $label, 'url' => trim((string)($item['url'] ?? ''))];
                }
                $content['scholarships']['items'] = $items;
            }
            // Handle bolsas banner image upload / remove
            if (!empty($_POST['scholarships_cover_remove'])) {
                $this->siteImageModel->delete('scholarships_cover');
            } elseif (!empty($_FILES['scholarships_cover_image']['name'])) {
                try {
                    $this->siteImageModel->saveUpload($_FILES['scholarships_cover_image'], 'scholarships_cover');
                } catch (\Throwable $uploadError) {
                    $this->flash('Erro no upload da imagem: ' . $uploadError->getMessage(), 'error');
                    header('Location: content.php');
                    exit;
                }
            }
            $content['structure']['title'] = trim((string) ($_POST['structure_title'] ?? $content['structure']['title']));
            $content['structure']['cta_label'] = trim((string) ($_POST['structure_cta_label'] ?? $content['structure']['cta_label']));
            $content['structure']['cta_url'] = trim((string) ($_POST['structure_cta_url'] ?? $content['structure']['cta_url']));
            $content['news']['title'] = trim((string) ($_POST['news_title'] ?? $content['news']['title']));
            if (isset($_POST['featured_title']) || isset($_POST['featured_date']) || isset($_POST['featured_excerpt']) || isset($_POST['featured_image']) || isset($_POST['featured_url'])) {
                $content['news']['featured'] = [
                'title' => trim((string) ($_POST['featured_title'] ?? '')),
                'date' => trim((string) ($_POST['featured_date'] ?? '')),
                'excerpt' => trim((string) ($_POST['featured_excerpt'] ?? '')),
                'image' => trim((string) ($_POST['featured_image'] ?? '')),
                'url' => trim((string) ($_POST['featured_url'] ?? '')),
                ];
            }
            if (isset($_POST['news_items'])) { $content['news']['items'] = post_list('news_items', ['title', 'date', 'image', 'url']); }

            $footerColumns = [];
            foreach (($_POST['footer_columns'] ?? []) as $column) {
                $title = trim((string) ($column['title'] ?? ''));
                if ($title === '') {
                    continue;
                }
                $links = [];
                foreach (($column['links'] ?? []) as $link) {
                    $label = trim((string) ($link['label'] ?? ''));
                    if ($label !== '') {
                        $links[] = ['label' => $label, 'url' => trim((string) ($link['url'] ?? ''))];
                    }
                }
                $titleColor = trim((string) ($column['title_color'] ?? ''));
                $footerColumns[] = ['title' => $title, 'title_color' => $titleColor, 'links' => $links];
            }
            if (isset($_POST['footer_columns'])) { $content['site']['footer_columns'] = $footerColumns; }

            $pages = $content['pages'];
            foreach (($_POST['pages'] ?? []) as $slug => $page) {
                $pageData = ['title' => trim((string) ($page['title'] ?? '')), 'intro' => trim((string) ($page['intro'] ?? '')), 'blocks' => []];
                foreach (($page['blocks'] ?? []) as $block) {
                    $blockTitle = trim((string) ($block['title'] ?? ''));
                    if ($blockTitle !== '') {
                        $pageData['blocks'][] = ['title' => $blockTitle, 'content' => trim((string) ($block['content'] ?? ''))];
                    }
                }
                $pages[$slug] = $pageData;
            }
            $content['pages'] = $pages;

            // AVA Guide
            if (isset($_POST['ava_guide_title'])) {
                $steps = [];
                foreach ($_POST['ava_guide_steps'] ?? [] as $fieldKey => $step) {
                    $imgKey = preg_replace('/[^a-z0-9]/', '', (string)($step['img_key'] ?? $fieldKey));
                    if ($imgKey === '') $imgKey = (string)$fieldKey;
                    $steps[] = [
                        'img_key'     => $imgKey,
                        'title'       => trim((string)($step['title'] ?? '')),
                        'description' => trim((string)($step['description'] ?? '')),
                        'cta_label'   => trim((string)($step['cta_label'] ?? '')),
                        'cta_url'     => trim((string)($step['cta_url'] ?? '')),
                    ];
                }
                $content['ava_guide'] = [
                    'enabled'  => !empty($_POST['ava_guide_enabled']),
                    'title'    => trim((string)($_POST['ava_guide_title'] ?? '')),
                    'subtitle' => trim((string)($_POST['ava_guide_subtitle'] ?? '')),
                    'steps'    => $steps,
                ];
            }

            // AVA step images — keyed by img_key for stability across add/remove
            foreach (($_FILES['ava_step_img']['name'] ?? []) as $fieldKey => $fname) {
                if (empty($fname)) continue;
                $imgKey = preg_replace('/[^a-z0-9]/', '', (string)(($_POST['ava_guide_steps'][$fieldKey]['img_key'] ?? $fieldKey)));
                if ($imgKey === '') $imgKey = (string)$fieldKey;
                try {
                    $this->siteImageModel->saveUpload([
                        'name'     => $fname,
                        'type'     => $_FILES['ava_step_img']['type'][$fieldKey],
                        'tmp_name' => $_FILES['ava_step_img']['tmp_name'][$fieldKey],
                        'error'    => $_FILES['ava_step_img']['error'][$fieldKey],
                        'size'     => $_FILES['ava_step_img']['size'][$fieldKey],
                    ], 'ava_step_img_' . $imgKey);
                } catch (\Throwable $uploadError) {
                    $this->flash('Erro no upload do passo: ' . $uploadError->getMessage(), 'error');
                    header('Location: content.php');
                    exit;
                }
            }

            // Cookie banner
            $content['site']['cookie_banner'] = [
                'enabled'     => !empty($_POST['cookie_banner_enabled']),
                'text'        => trim((string) ($_POST['cookie_banner_text']        ?? '')),
                'button_text' => trim((string) ($_POST['cookie_banner_btn']         ?? 'Prosseguir')),
                'policy_text' => trim((string) ($_POST['cookie_banner_policy_text'] ?? 'Política de Privacidade')),
                'policy_url'  => trim((string) ($_POST['cookie_banner_policy_url']  ?? '')),
            ];

            $this->contentModel->save($content);
            if (!empty($_POST['cookie_policy_pdf_remove'])) {
                $this->siteImageModel->delete('cookie_policy_pdf');
            } elseif (!empty($_FILES['cookie_policy_pdf']['name'])) {
                $pdfFile = $_FILES['cookie_policy_pdf'];
                $mime = mime_content_type($pdfFile['tmp_name']);
                if ($mime !== 'application/pdf') {
                    // allow by extension fallback
                    $ext = strtolower(pathinfo((string)$pdfFile['name'], PATHINFO_EXTENSION));
                    if ($ext !== 'pdf') {
                        $this->flash('Somente arquivos PDF são permitidos para a política de privacidade.', 'error');
                        header('Location: content.php'); exit;
                    }
                    $mime = 'application/pdf';
                }
                $data = file_get_contents($pdfFile['tmp_name']);
                $pdo  = get_pdo();
                $pdo->prepare(
                    "INSERT INTO site_images (image_key, image_data, image_mime, image_filename, image_size)
                     VALUES ('cookie_policy_pdf',?,?,?,?)
                     ON DUPLICATE KEY UPDATE image_data=VALUES(image_data), image_mime=VALUES(image_mime),
                     image_filename=VALUES(image_filename), image_size=VALUES(image_size)"
                )->execute([$data, $mime, basename((string)$pdfFile['name']), strlen($data)]);
            }

            // Save custom SCSS / HTML
            $this->contentModel->saveCustomScss((string) ($_POST['custom_scss'] ?? ''));
            $this->contentModel->saveCustomHeadHtml((string) ($_POST['custom_head_html'] ?? ''));
            $this->contentModel->saveCustomBodyHtml((string) ($_POST['custom_body_html'] ?? ''));

            $this->flash('Conteudo do site atualizado com sucesso.');
            header('Location: content.php');
            exit;
        }

        $modalityModel = new \App\Models\ModalityModel();
        View::render('admin.content', [
            'title'       => 'Conteudo do Site',
            'active'      => 'content',
            'flash'       => $this->consumeFlash(),
            'content'     => $content,
            'customScss'     => $this->contentModel->getCustomScss(),
            'customHeadHtml' => $this->contentModel->getCustomHeadHtml(),
            'customBodyHtml' => $this->contentModel->getCustomBodyHtml(),
            'modalityList'   => $modalityModel->all(),
            'modalityCount'  => $modalityModel->count(),
            'modalityModel'  => $modalityModel,
            'modalityEditId' => (int) ($_GET['edit_modality'] ?? 0),
        ]);
    }

    public function manuals(): void
    {
        require_login();
        $manualModel = new \App\Models\ManualModel();
        $action      = trim((string) ($_REQUEST['action'] ?? ''));
        $category    = trim((string) ($_REQUEST['category'] ?? ''));
        $id          = (int) ($_REQUEST['id'] ?? 0);

        // ── POST actions ──────────────────────────────────────────────────
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            // Detecta post_max_size excedido: PHP esvazia $_POST inteiro (inclusive _csrf)
            if (empty($_POST) && !empty($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 0) {
                $limitMb = ini_get('post_max_size') ?: '8M';
                $this->flash("O arquivo enviado excede o limite do servidor ({$limitMb}). Reduza o tamanho do PDF ou contate o administrador.", 'error');
                header('Location: manuals.php');
                exit;
            }
            csrf_verify();

            // Category CRUD
            if ($action === 'add_category') {
                $key   = preg_replace('/[^a-z0-9_\-]/', '', strtolower(trim((string) ($_POST['category_key'] ?? ''))));
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($key === '' || $title === '') {
                    $this->flash('Chave e título são obrigatórios.', 'error');
                } else {
                    $manualModel->createCategory(
                        $key, $title,
                        trim((string) ($_POST['manuals_title'] ?? '')),
                        trim((string) ($_POST['videos_title']  ?? '')),
                        (int) ($_POST['sort_order'] ?? 0)
                    );
                    $this->flash("Categoria '{$title}' criada com sucesso.");
                }
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'edit_category') {
                $key   = trim((string) ($_POST['category_key'] ?? ''));
                $title = trim((string) ($_POST['title'] ?? ''));
                if ($key !== '' && $title !== '') {
                    $manualModel->updateCategory($key, [
                        'title'         => $title,
                        'manuals_title' => trim((string) ($_POST['manuals_title'] ?? '')),
                        'videos_title'  => trim((string) ($_POST['videos_title']  ?? '')),
                        'sort_order'    => (int) ($_POST['sort_order'] ?? 0),
                    ]);
                    $this->flash('Categoria atualizada.');
                }
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'delete_category') {
                $key = trim((string) ($_POST['category_key'] ?? ''));
                if ($key !== '') {
                    $manualModel->deleteCategory($key);
                    $this->flash('Categoria e seus manuais foram excluídos.');
                }
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'save_config') {
                if (!empty($_FILES['manuals_banner']['name'])) {
                    try {
                        $this->siteImageModel->saveUpload($_FILES['manuals_banner'], 'manuals_banner');
                    } catch (\Throwable $uploadError) {
                        $this->flash('Erro no upload do banner: ' . $uploadError->getMessage(), 'error');
                        header('Location: manuals.php');
                        exit;
                    }
                }
                $manualModel->savePageConfig([
                    'title' => trim((string) ($_POST['title'] ?? '')),
                    'intro' => trim((string) ($_POST['intro'] ?? '')),
                ]);
                foreach ($manualModel->getCategories() as $cat) {
                    $catKey = $cat['category_key'];
                    $manualModel->saveCategoryConfig($catKey, [
                        'title'         => trim((string) ($_POST['categories'][$catKey]['title'] ?? '')),
                        'manuals_title' => trim((string) ($_POST['categories'][$catKey]['manuals_title'] ?? '')),
                        'videos_title'  => trim((string) ($_POST['categories'][$catKey]['videos_title']  ?? '')),
                    ]);
                    $videos = [];
                    foreach (($_POST['categories'][$catKey]['videos'] ?? []) as $v) {
                        $t = trim((string) ($v['title'] ?? ''));
                        if ($t !== '') {
                            $videos[] = ['title' => $t, 'video_url' => trim((string) ($v['video_url'] ?? ''))];
                        }
                    }
                    $manualModel->saveVideos($catKey, $videos);
                }
                $this->flash('Configurações salvas com sucesso.');
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'add' && $category !== '') {
                $validKeys = array_column($manualModel->getCategories(), 'category_key');
                if (!in_array($category, $validKeys, true)) {
                    $this->flash('Categoria inválida.', 'error');
                    header('Location: manuals.php');
                    exit;
                }
                // Verifica erro de upload de PDF explicitamente
                $pdfUploadError = $_FILES['pdf']['error'] ?? UPLOAD_ERR_NO_FILE;
                if (!in_array($pdfUploadError, [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
                    $this->flash($this->uploadErrorMessage($pdfUploadError, 'PDF'), 'error');
                    header('Location: manuals.php');
                    exit;
                }
                try {
                    $manualModel->create([
                        'category'    => $category,
                        'title'       => trim((string) ($_POST['title'] ?? '')),
                        'description' => trim((string) ($_POST['description'] ?? '')),
                        'media_type'  => in_array($_POST['media_type'] ?? '', ['pdf', 'video'], true) ? $_POST['media_type'] : 'pdf',
                        'pdf_url'     => trim((string) ($_POST['pdf_url'] ?? '')),
                        'video_url'   => trim((string) ($_POST['video_url'] ?? '')),
                        'sort_order'  => 0,
                    ], $_FILES['image'] ?? null, $_FILES['pdf'] ?? null);
                    $this->flash('Manual lançado com sucesso.');
                } catch (\Throwable $e) {
                    $this->flash('Erro ao salvar manual: ' . $e->getMessage(), 'error');
                }
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'edit' && $id > 0) {
                // Verifica erro de upload de PDF explicitamente
                $pdfUploadError = $_FILES['pdf']['error'] ?? UPLOAD_ERR_NO_FILE;
                if (!in_array($pdfUploadError, [UPLOAD_ERR_OK, UPLOAD_ERR_NO_FILE], true)) {
                    $this->flash($this->uploadErrorMessage($pdfUploadError, 'PDF'), 'error');
                    header('Location: manuals.php');
                    exit;
                }
                try {
                    $manualModel->update($id, [
                        'title'       => trim((string) ($_POST['title'] ?? '')),
                        'description' => trim((string) ($_POST['description'] ?? '')),
                        'media_type'  => in_array($_POST['media_type'] ?? '', ['pdf', 'video'], true) ? $_POST['media_type'] : 'pdf',
                        'pdf_url'     => trim((string) ($_POST['pdf_url'] ?? '')),
                        'video_url'   => trim((string) ($_POST['video_url'] ?? '')),
                        'sort_order'  => (int) ($_POST['sort_order'] ?? 0),
                    ], $_FILES['image'] ?? null, $_FILES['pdf'] ?? null);
                    $this->flash('Manual atualizado com sucesso.');
                } catch (\Throwable $e) {
                    $this->flash('Erro ao atualizar manual: ' . $e->getMessage(), 'error');
                }
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'delete' && $id > 0) {
                $manualModel->delete($id);
                $this->flash('Manual removido.');
                header('Location: manuals.php');
                exit;
            }

            if ($action === 'delete_video' && $id > 0) {
                $manualModel->deleteVideo($id);
                $this->flash('Vídeo removido.');
                header('Location: manuals.php');
                exit;
            }
        }

        // ── GET: show edit form ───────────────────────────────────────────
        $editManual = null;
        if ($action === 'edit' && $id > 0) {
            $editManual = $manualModel->getById($id);
        }

        $allCategories     = $manualModel->getCategories();
        $manualsByCategory = [];
        $videosByCategory  = [];
        foreach ($allCategories as $cat) {
            $key                     = $cat['category_key'];
            $manualsByCategory[$key] = $manualModel->getByCategory($key);
            $videosByCategory[$key]  = $manualModel->getVideos($key);
        }

        View::render('admin.manuals', [
            'title'             => 'Manuais',
            'active'            => 'manuals',
            'flash'             => $this->consumeFlash(),
            'pageConfig'        => $manualModel->getPageConfig(),
            'categories'        => $allCategories,
            'manualsByCategory' => $manualsByCategory,
            'videosByCategory'  => $videosByCategory,
            'editManual'        => $editManual,
            'action'            => $action,
            'manualModel'       => $manualModel,
        ]);
    }

    public function modalities(): void
    {
        require_login();
        $modalityModel = new \App\Models\ModalityModel();
        $action        = (string) ($_POST['action'] ?? '');
        $id            = (int) ($_POST['id'] ?? 0);
        $back          = (string) ($_POST['_back'] ?? 'content');

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            try {
                match ($action) {
                    'create' => $modalityModel->create($_POST, $_FILES['image'] ?? null),
                    'update' => $modalityModel->update($id, $_POST, $_FILES['image'] ?? null),
                    'delete' => $modalityModel->delete($id),
                    'toggle' => $modalityModel->toggle($id),
                    default  => throw new \RuntimeException('Ação inválida.'),
                };
                $this->flash(match ($action) {
                    'create' => 'Modalidade criada.',
                    'update' => 'Modalidade atualizada.',
                    'delete' => 'Modalidade excluída.',
                    'toggle' => 'Status da modalidade alterado.',
                    default  => 'OK.',
                });
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }
            if ($back === 'modalities') {
                $editParam = ($action === 'update') ? "?edit={$id}" : '';
                header("Location: modalities.php{$editParam}");
            } else {
                header('Location: content.php#formatos');
            }
            exit;
        }

        $editId = (int) ($_GET['edit'] ?? 0);

        View::render('admin.modalities', [
            'title'         => 'Modalidades',
            'active'        => 'modalities',
            'flash'         => $this->consumeFlash(),
            'modalityList'  => $modalityModel->all(),
            'count'         => $modalityModel->count(),
            'modalityModel' => $modalityModel,
            'editId'        => $editId,
        ]);
    }

    public function calendar(): void
    {
        require_login();
        $calendarModel = new \App\Models\CalendarModel();
        $action        = (string) ($_POST['action'] ?? '');
        $id            = (int) ($_POST['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $catId = (int) ($_POST['cat_id'] ?? 0);
            try {
                if ($action === 'upload_pdf') {
                    if (!empty($_FILES['calendar_pdf']['name'])) {
                        $f    = $_FILES['calendar_pdf'];
                        $mime = mime_content_type($f['tmp_name']);
                        $ext  = strtolower(pathinfo((string)$f['name'], PATHINFO_EXTENSION));
                        if ($mime !== 'application/pdf' && $ext !== 'pdf') {
                            throw new \RuntimeException('Somente arquivos PDF são aceitos.');
                        }
                        $data = file_get_contents($f['tmp_name']);
                        get_pdo()->prepare(
                            "INSERT INTO site_images (image_key,image_data,image_mime,image_filename,image_size)
                             VALUES ('calendar_pdf',?,?,?,?)
                             ON DUPLICATE KEY UPDATE image_data=VALUES(image_data),image_mime=VALUES(image_mime),
                             image_filename=VALUES(image_filename),image_size=VALUES(image_size)"
                        )->execute([$data, 'application/pdf', basename((string)$f['name']), strlen($data)]);
                        $this->flash('PDF do calendário atualizado.');
                    } elseif (!empty($_POST['remove_pdf'])) {
                        $this->siteImageModel->delete('calendar_pdf');
                        $this->flash('PDF removido.');
                    }
                } elseif ($action === 'cat_create') {
                    $calendarModel->createCategory(
                        trim((string) ($_POST['cat_name'] ?? '')),
                        trim((string) ($_POST['cat_color1'] ?? ''))
                    );
                    $this->flash('Categoria criada.');
                } elseif ($action === 'cat_update') {
                    $calendarModel->updateCategory(
                        $catId,
                        trim((string) ($_POST['cat_name'] ?? '')),
                        trim((string) ($_POST['cat_color1'] ?? ''))
                    );
                    $this->flash('Categoria atualizada.');
                } elseif ($action === 'cat_delete') {
                    $calendarModel->deleteCategory($catId);
                    $this->flash('Categoria excluída.');
                } elseif ($action === 'delete_all') {
                    $n = $calendarModel->deleteAll();
                    $this->flash("Todos os eventos foram excluídos ({$n} removido" . ($n !== 1 ? 's' : '') . ').');
                } else {
                    match ($action) {
                        'create' => $calendarModel->create($_POST),
                        'update' => $calendarModel->update($id, $_POST),
                        'delete' => $calendarModel->delete($id),
                        'toggle' => $calendarModel->toggle($id),
                        default  => throw new \RuntimeException('Ação inválida.'),
                    };
                    $this->flash(match ($action) {
                        'create' => 'Evento criado.',
                        'update' => 'Evento atualizado.',
                        'delete' => 'Evento excluído.',
                        'toggle' => 'Status alterado.',
                        default  => 'OK.',
                    });
                }
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }
            header('Location: calendar.php');
            exit;
        }

        $editId = (int) ($_GET['edit'] ?? 0);

        View::render('admin.calendar', [
            'title'         => 'Calendário Acadêmico',
            'active'        => 'calendar',
            'flash'         => $this->consumeFlash(),
            'eventList'     => $calendarModel->all(),
            'count'         => $calendarModel->count(),
            'calendarModel' => $calendarModel,
            'editId'        => $editId,
            'hasPdf'        => $this->siteImageModel->exists('calendar_pdf'),
            'categories'    => $calendarModel->getCategories(),
            'allCategories' => $calendarModel->allCategories(),
        ]);
    }

    public function faq(): void
    {
        require_login();
        $faqModel = new \App\Models\FaqModel();
        $action   = (string) ($_POST['action'] ?? '');
        $id       = (int) ($_POST['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $catId = (int) ($_POST['cat_id'] ?? 0);
            try {
                if ($action === 'cat_create') {
                    $faqModel->createCategory(trim((string) ($_POST['cat_name'] ?? '')));
                    $this->flash('Categoria criada.');
                } elseif ($action === 'cat_update') {
                    $faqModel->updateCategory($catId, trim((string) ($_POST['cat_name'] ?? '')));
                    $this->flash('Categoria atualizada.');
                } elseif ($action === 'cat_delete') {
                    $faqModel->deleteCategory($catId);
                    $this->flash('Categoria excluída.');
                } else {
                    match ($action) {
                        'create' => $faqModel->create($_POST),
                        'update' => $faqModel->update($id, $_POST),
                        'delete' => $faqModel->delete($id),
                        'toggle' => $faqModel->toggle($id),
                        default  => throw new \RuntimeException('Ação inválida.'),
                    };
                    $this->flash(match ($action) {
                        'create' => 'Pergunta criada.',
                        'update' => 'Pergunta atualizada.',
                        'delete' => 'Pergunta excluída.',
                        'toggle' => 'Status alterado.',
                        default  => 'OK.',
                    });
                }
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }
            header('Location: faq.php');
            exit;
        }

        $editId = (int) ($_GET['edit'] ?? 0);

        View::render('admin.faq', [
            'title'         => 'FAQ — Dúvidas Frequentes',
            'active'        => 'faq',
            'flash'         => $this->consumeFlash(),
            'faqList'       => $faqModel->all(),
            'count'         => $faqModel->count(),
            'editId'        => $editId,
            'categories'    => $faqModel->getCategories(),
            'allCategories' => $faqModel->allCategories(),
        ]);
    }

    public function contact(): void
    {
        require_login();
        $contactModel = new \App\Models\ContactModel();
        $tutorModel   = new \App\Models\TutorModel();
        $tutorModel->ensureSchema();
        $content      = $this->contentModel->getAll();
        $action       = (string) ($_POST['action'] ?? '');
        $id           = (int) ($_POST['id'] ?? 0);

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            try {
                // ── Tutor actions ──────────────────────────────────────
                if ($action === 'save_tutoria_settings') {
                    $content['site']['tutoria_enabled']      = !empty($_POST['tutoria_enabled']) ? '1' : '0';
                    $content['site']['tutoria_button_label'] = trim((string)($_POST['tutoria_button_label'] ?? 'Tutoria'));
                    $this->contentModel->save($content);
                    $this->flash('Configurações de Tutoria salvas.');
                    header('Location: contact.php#tutoria'); exit;
                }
                if ($action === 'create_tutor') {
                    $tutorModel->create($_POST, $_FILES['photo'] ?? null);
                    $this->flash('Tutor criado.');
                    header('Location: contact.php#tutoria'); exit;
                }
                if ($action === 'update_tutor' && $id) {
                    $tutorModel->update($id, $_POST, $_FILES['photo'] ?? null);
                    $this->flash('Tutor atualizado.');
                    header('Location: contact.php?tutor_edit=' . $id . '#tutoria'); exit;
                }
                if ($action === 'delete_tutor_photo' && $id) {
                    $tutorModel->deletePhoto($id);
                    $this->flash('Foto removida.');
                    header('Location: contact.php?tutor_edit=' . $id . '#tutoria'); exit;
                }
                if ($action === 'toggle_tutor' && $id) {
                    $tutorModel->toggle($id);
                    header('Location: contact.php#tutoria'); exit;
                }
                if ($action === 'delete_tutor' && $id) {
                    $tutorModel->delete($id);
                    $this->flash('Tutor removido.');
                    header('Location: contact.php#tutoria'); exit;
                }

                // ── Contact card actions ───────────────────────────────
                if ($action === 'save_config') {
                    $emails = [];
                    foreach ((array) ($_POST['contact_emails'] ?? []) as $email) {
                        $email = trim((string) $email);
                        if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)) {
                            $emails[] = $email;
                        }
                    }
                    $content['site']['contact_emails'] = $emails;
                    $content['site']['contact_form'] = [
                        'enabled'  => !empty($_POST['form_enabled']),
                        'title'    => trim((string) ($_POST['form_title']    ?? 'Envie uma mensagem')),
                        'subtitle' => trim((string) ($_POST['form_subtitle'] ?? '')),
                    ];
                    $this->contentModel->save($content);
                    $this->flash('Configurações do formulário salvas.');
                } else {
                    match ($action) {
                        'create'            => $contactModel->create($_POST, $_FILES['image'] ?? null, $_FILES['local_image'] ?? null),
                        'update'            => $contactModel->update($id, $_POST, $_FILES['image'] ?? null, $_FILES['local_image'] ?? null),
                        'delete'            => $contactModel->delete($id),
                        'toggle'            => $contactModel->toggle($id),
                        'clear_local_image' => $contactModel->clearLocalImage($id),
                        default             => throw new \RuntimeException('Ação inválida.'),
                    };
                    $this->flash(match ($action) {
                        'create'            => 'Card criado.',
                        'update'            => 'Card atualizado.',
                        'delete'            => 'Card excluído.',
                        'toggle'            => 'Status alterado.',
                        'clear_local_image' => 'Foto do local removida.',
                        default             => 'OK.',
                    });
                }
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }
            header('Location: contact.php');
            exit;
        }

        $editId      = (int) ($_GET['edit']       ?? 0);
        $tutorEditId = (int) ($_GET['tutor_edit'] ?? 0);

        View::render('admin.contact', [
            'title'        => 'Atendimento',
            'active'       => 'contact',
            'flash'        => $this->consumeFlash(),
            'cardList'     => $contactModel->all(),
            'count'        => $contactModel->count(),
            'contactModel' => $contactModel,
            'editId'       => $editId,
            'content'      => $content,
            'tutors'       => $tutorModel->all(),
            'tutorModel'   => $tutorModel,
            'tutorEditId'  => $tutorEditId,
        ]);
    }

    public function news(): void
    {
        require_login();
        $newsModel = new \App\Models\NewsModel();
        $action    = (string) ($_GET['action'] ?? ($_POST['action'] ?? ''));
        $id        = (int) ($_GET['id'] ?? ($_POST['id'] ?? 0));

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();

            if ($action === 'save_settings') {
                $content = $this->contentModel->getAll();
                $content['news']['title'] = trim((string)($_POST['news_title'] ?? $content['news']['title']));
                $this->contentModel->save($content);
                $this->flash('Título da seção atualizado.');
                header('Location: news.php'); exit;
            }

            try {
                match ($action) {
                    'create'  => $newsModel->create($_POST, $_FILES['image'] ?? null),
                    'update'  => $newsModel->update($id, $_POST, $_FILES['image'] ?? null),
                    'delete'  => $newsModel->delete($id),
                    'feature' => $newsModel->setFeatured($id),
                    'toggle'  => $newsModel->toggle($id),
                    default   => throw new \RuntimeException('Ação inválida.'),
                };
                $this->flash(match ($action) {
                    'create'  => 'Notícia criada.',
                    'update'  => 'Notícia atualizada.',
                    'delete'  => 'Notícia excluída.',
                    'feature' => 'Notícia marcada como destaque.',
                    'toggle'  => 'Status da notícia alterado.',
                    default   => 'OK.',
                });
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }
            header('Location: news.php');
            exit;
        }

        $editNews  = ($action === 'edit' && $id > 0) ? $newsModel->getById($id) : null;
        $content   = $this->contentModel->getAll();

        View::render('admin.news', [
            'title'      => 'Notícias',
            'active'     => 'news',
            'flash'      => $this->consumeFlash(),
            'newsList'   => $newsModel->all(),
            'count'      => $newsModel->count(),
            'newsModel'  => $newsModel,
            'editNews'   => $editNews,
            'newsTitle'  => $content['news']['title'] ?? 'Notícias',
        ]);
    }

    public function users(): void
    {
        require_login();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = (string) ($_POST['action'] ?? '');
            $userId = (int) ($_POST['user_id'] ?? 0);

            try {
                match ($action) {
                    'create' => (function () {
                        $pw      = (string) ($_POST['password'] ?? '');
                        $confirm = (string) ($_POST['confirm_password'] ?? '');
                        if ($pw !== $confirm) throw new \RuntimeException('As senhas não conferem.');
                        $this->userModel->create(
                            trim((string) ($_POST['username'] ?? '')),
                            $pw,
                            (string) ($_POST['role'] ?? 'admin'),
                            trim((string) ($_POST['email'] ?? ''))
                        );
                        $newId = (int) get_pdo()->lastInsertId();
                        $avatarFile = $_FILES['avatar'] ?? null;
                        if ($newId > 0 && $avatarFile && ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                            if (($avatarFile['size'] ?? 0) > 2 * 1024 * 1024) {
                                throw new \RuntimeException('Foto muito grande. Máximo 2 MB.');
                            }
                            $mime = mime_content_type($avatarFile['tmp_name']);
                            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                                throw new \RuntimeException('Formato inválido. Use JPG, PNG ou WebP.');
                            }
                            $this->userModel->saveAvatar($newId, (string) file_get_contents($avatarFile['tmp_name']), $mime);
                        }
                        $this->flash('Usuário criado com sucesso.');
                    })(),

                    'update' => (function () use ($userId) {
                        $this->userModel->update(
                            $userId,
                            trim((string) ($_POST['username'] ?? '')),
                            (string) ($_POST['role'] ?? 'admin'),
                            (bool) ($_POST['active'] ?? true),
                            trim((string) ($_POST['email'] ?? ''))
                        );
                        if (isset($_POST['ui_color'])) {
                            $this->userModel->saveUiTheme(
                                $userId,
                                trim((string) ($_POST['ui_color']     ?? '')),
                                trim((string) ($_POST['ui_color_2']   ?? '')),
                                (int) ($_POST['ui_grad_deg'] ?? 135),
                                trim((string) ($_POST['ui_font']      ?? ''))
                            );
                        }
                        $avatarFile = $_FILES['avatar'] ?? null;
                        if ($avatarFile && ($avatarFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                            if (($avatarFile['size'] ?? 0) > 2 * 1024 * 1024) {
                                throw new \RuntimeException('Foto muito grande. Máximo 2 MB.');
                            }
                            $mime = mime_content_type($avatarFile['tmp_name']);
                            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp', 'image/gif'], true)) {
                                throw new \RuntimeException('Formato inválido. Use JPG, PNG ou WebP.');
                            }
                            $this->userModel->saveAvatar($userId, (string) file_get_contents($avatarFile['tmp_name']), $mime);
                        }
                        if (!empty($_POST['remove_avatar'])) {
                            $this->userModel->deleteAvatar($userId);
                        }
                        $newPw = (string) ($_POST['new_password'] ?? '');
                        if ($newPw !== '') {
                            $confirmPw = (string) ($_POST['confirm_password'] ?? '');
                            if ($newPw !== $confirmPw) throw new \RuntimeException('As senhas não conferem.');
                            $this->userModel->resetPassword($userId, $newPw);
                        }
                        $this->flash('Usuário atualizado.');
                    })(),

                    'reset_password' => (function () use ($userId) {
                        $pw      = (string) ($_POST['new_password'] ?? '');
                        $confirm = (string) ($_POST['confirm_password'] ?? '');
                        if ($pw !== $confirm) throw new \RuntimeException('As senhas não conferem.');
                        $this->userModel->resetPassword($userId, $pw);
                        $this->flash('Senha resetada com sucesso.');
                    })(),

                    'delete' => (function () use ($userId) {
                        $this->userModel->delete($userId);
                        $this->flash('Usuário excluído.');
                    })(),

                    default => throw new \RuntimeException('Ação inválida.'),
                };
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }

            header('Location: users.php');
            exit;
        }

        View::render('admin.users', [
            'title'     => 'Usuários do CMS',
            'active'    => 'users',
            'flash'     => $this->consumeFlash(),
            'users'     => $this->userModel->all(),
            'userModel' => $this->userModel,
        ]);
    }

    public function settings(): void
    {
        require_login();
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $current = (string) ($_POST['current_password'] ?? '');
            $new = (string) ($_POST['new_password'] ?? '');
            $confirm = (string) ($_POST['confirm_password'] ?? '');
            $user = (string) ($_SESSION['admin_user'] ?? 'admin');

            if (!$this->userModel->verifyByUsername($user, $current)) {
                $this->flash('Senha atual invalida.', 'error');
            } elseif ($new === '' || strlen($new) < 6) {
                $this->flash('A nova senha precisa ter no minimo 6 caracteres.', 'error');
            } elseif ($new !== $confirm) {
                $this->flash('A confirmacao de senha nao confere.', 'error');
            } else {
                $this->userModel->savePassword($user, $new);
                $this->flash('Senha alterada com sucesso.');
            }

            header('Location: settings.php');
            exit;
        }

        try {
            $mysqlVersion = (string) get_pdo()->query("SELECT VERSION()")->fetchColumn();
        } catch (\Throwable) {
            $mysqlVersion = 'n/d';
        }

        View::render('admin.settings', [
            'title'        => 'Configurações',
            'active'       => 'settings',
            'flash'        => $this->consumeFlash(),
            'mysqlVersion' => $mysqlVersion,
        ]);
    }

    private function uploadErrorMessage(int $error, string $field = 'arquivo'): string
    {
        return match ($error) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE =>
                "O {$field} excede o limite de tamanho permitido pelo servidor. Reduza o arquivo ou peça ao administrador para aumentar upload_max_filesize.",
            UPLOAD_ERR_PARTIAL =>
                "O upload do {$field} foi interrompido. Tente novamente.",
            UPLOAD_ERR_NO_TMP_DIR =>
                "Erro interno: pasta temporária não encontrada no servidor.",
            UPLOAD_ERR_CANT_WRITE =>
                "Erro interno: não foi possível gravar o arquivo temporário.",
            default =>
                "Erro de upload do {$field} (código {$error}). Tente novamente.",
        };
    }

    // ── Backup / Restore ────────────────────────────────────────────────────

    public function backup(): void
    {
        require_login();

        $backupModel = new \App\Models\BackupModel();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $action = (string) ($_POST['action'] ?? '');

            // Download is read-only: validate token but don't rotate so the
            // restore form (same page, no reload) keeps a valid token.
            if ($action === 'download') {
                csrf_verify_readonly();
            } else {
                csrf_verify();
            }

            // ── Download backup ──────────────────────────────────────────────
            if ($action === 'download') {
                try {
                    @set_time_limit(120);
                    $tmpFile  = $backupModel->export();
                    $filename = 'univag_backup_' . date('Y-m-d_H-i-s') . '.zip';

                    // Flush every output buffer level so no stray bytes
                    // (PHP warnings, session output) corrupt the binary ZIP.
                    while (ob_get_level()) ob_end_clean();
                    session_write_close();

                    header('Content-Type: application/zip');
                    header('Content-Disposition: attachment; filename="' . $filename . '"');
                    header('Content-Length: ' . filesize($tmpFile));
                    header('Cache-Control: no-store, no-cache, must-revalidate');
                    header('Pragma: no-cache');

                    readfile($tmpFile);
                    unlink($tmpFile);
                    exit;
                } catch (\Exception $e) {
                    $this->flash('Erro ao gerar backup: ' . $e->getMessage(), 'error');
                    header('Location: backup.php');
                    exit;
                }
            }

            // ── Restore ──────────────────────────────────────────────────────
            if ($action === 'restore') {
                $file = $_FILES['backup_file'] ?? null;

                if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
                    $this->flash('Nenhum arquivo selecionado ou erro no upload.', 'error');
                    header('Location: backup.php');
                    exit;
                }

                $name = strtolower((string) ($file['name'] ?? ''));
                if (!str_ends_with($name, '.zip')) {
                    $this->flash('Apenas arquivos .zip são aceitos.', 'error');
                    header('Location: backup.php');
                    exit;
                }

                $includeUsers = !empty($_POST['include_users']);

                try {
                    @set_time_limit(120);
                    // Peek at manifest first
                    $manifest = $backupModel->inspect($file['tmp_name']);
                    $summary  = $backupModel->import($file['tmp_name'], $includeUsers);

                    $parts = array_map(
                        fn($t, $c) => "<strong>{$t}</strong>: {$c} registro(s)",
                        array_keys($summary),
                        $summary
                    );
                    $this->flash(
                        'Restore concluído (backup de ' . ($manifest['created_at'] ?? '?') . '): ' . implode(', ', $parts)
                    );
                } catch (\Exception $e) {
                    $this->flash('Erro no restore: ' . $e->getMessage(), 'error');
                }

                header('Location: backup.php');
                exit;
            }
        }

        View::render('admin.backup', [
            'title'  => 'Backup / Restore',
            'active' => 'backup',
            'flash'  => $this->consumeFlash(),
        ]);
    }

    private function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];
    }

    private function consumeFlash(): ?array
    {
        $flash = $_SESSION['flash'] ?? null;
        unset($_SESSION['flash']);
        return is_array($flash) ? $flash : null;
    }

    private function sortedSlides(array $content): array
    {
        $slides = $content['hero']['slides'] ?? [];
        usort($slides, static fn(array $a, array $b): int => ((int) ($a['order'] ?? 0)) <=> ((int) ($b['order'] ?? 0)));
        return $slides;
    }

    // ── Pages ──────────────────────────────────────────────────────────────
    public function pages(): void
    {
        require_login();
        $content = $this->contentModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = (string) ($_POST['action'] ?? '');

            if ($action === 'delete') {
                $slug = (string) ($_POST['slug'] ?? '');
                if ($slug !== '' && isset($content['pages'][$slug])) {
                    unset($content['pages'][$slug]);
                    $this->contentModel->save($content);
                    $this->flash('Página excluída.');
                }
                header('Location: pages.php');
                exit;
            }

            if ($action === 'save') {
                $oldSlug = trim((string) ($_POST['old_slug'] ?? ''));
                $slug    = trim((string) ($_POST['slug'] ?? ''));
                $slug    = preg_replace('/[^a-z0-9\-]/', '', strtolower($slug));

                if ($slug === '') {
                    $this->flash('Slug inválido.', 'error');
                    header('Location: pages.php');
                    exit;
                }

                // If slug changed, remove old entry
                if ($oldSlug !== '' && $oldSlug !== $slug && isset($content['pages'][$oldSlug])) {
                    unset($content['pages'][$oldSlug]);
                }

                $content['pages'][$slug] = [
                    'title'        => trim((string) ($_POST['title'] ?? '')),
                    'show_nav'     => !empty($_POST['show_nav']),
                    'show_footer'  => !empty($_POST['show_footer']),
                    'bg_color'     => preg_replace('/[^#a-fA-F0-9]/', '', (string) ($_POST['bg_color'] ?? '#ffffff')),
                    'content_html' => $_POST['content_html'] ?? '',
                    // keep legacy fields empty so page.php stays compatible
                    'intro'        => '',
                    'blocks'       => [],
                ];

                $this->contentModel->save($content);
                $this->flash('Página salva. URL: page.php?slug=' . $slug);
                header('Location: pages.php?edit=' . urlencode($slug));
                exit;
            }
        }

        $editSlug = isset($_GET['edit']) ? (string) $_GET['edit'] : null;
        $editPage = ($editSlug !== null) ? ($content['pages'][$editSlug] ?? null) : null;

        View::render('admin.pages', [
            'title'    => 'Páginas',
            'active'   => 'pages',
            'flash'    => $this->consumeFlash(),
            'pages'    => $content['pages'] ?? [],
            'editSlug' => $editSlug,
            'editPage' => $editPage,
        ]);
    }

    // ── Sobre ───────────────────────────────────────────────────────────
    public function sobre(): void
    {
        require_login();
        $content = $this->contentModel->getAll();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = (string) ($_POST['action'] ?? '');
            try {
                if ($action === 'upload_hero') {
                    if (!empty($_FILES['sobre_hero']['name'])) {
                        $f    = $_FILES['sobre_hero'];
                        $mime = mime_content_type($f['tmp_name']);
                        $allowed = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                        if (!in_array($mime, $allowed, true)) {
                            throw new \RuntimeException('Formato inválido. Use JPG, PNG ou WebP.');
                        }
                        $data = file_get_contents($f['tmp_name']);
                        get_pdo()->prepare(
                            "INSERT INTO site_images (image_key,image_data,image_mime,image_filename,image_size)
                             VALUES ('sobre_hero',?,?,?,?)
                             ON DUPLICATE KEY UPDATE image_data=VALUES(image_data),image_mime=VALUES(image_mime),
                             image_filename=VALUES(image_filename),image_size=VALUES(image_size)"
                        )->execute([$data, $mime, basename((string)$f['name']), strlen($data)]);
                        $this->flash('Imagem de fundo atualizada.');
                    } elseif (!empty($_POST['remove_hero'])) {
                        $this->siteImageModel->delete('sobre_hero');
                        $this->flash('Imagem removida.');
                    }
                } elseif ($action === 'save_text') {
                    $content['sobre']['title']        = trim((string) ($_POST['title'] ?? ''));
                    $content['sobre']['subtitle']     = trim((string) ($_POST['subtitle'] ?? ''));
                    $content['sobre']['content_html'] = $_POST['content_html'] ?? '';
                    $this->contentModel->save($content);
                    $this->flash('Conteúdo salvo.');
                } elseif ($action === 'upload_slide') {
                    if (!empty($_FILES['sobre_slide']['name'])) {
                        $existing = $this->siteImageModel->listByPrefix('sobre_slide_');
                        $n = 1;
                        while (in_array("sobre_slide_{$n}", $existing, true)) { $n++; }
                        if ($n > 10) throw new \RuntimeException('Máximo de 10 slides atingido.');
                        $this->siteImageModel->saveUpload($_FILES['sobre_slide'], "sobre_slide_{$n}");
                        $this->flash('Slide adicionado.');
                    }
                } elseif ($action === 'delete_slide') {
                    $key = (string) ($_POST['slide_key'] ?? '');
                    if (!preg_match('/^sobre_slide_\d+$/', $key)) throw new \RuntimeException('Chave inválida.');
                    $this->siteImageModel->delete($key);
                    $this->flash('Slide removido.');
                } else {
                    throw new \RuntimeException('Ação inválida.');
                }
            } catch (\Throwable $e) {
                $this->flash($e->getMessage(), 'error');
            }
            header('Location: sobre.php');
            exit;
        }

        $slideKeys = $this->siteImageModel->listByPrefix('sobre_slide_');

        View::render('admin.sobre', [
            'title'     => 'Página Sobre',
            'active'    => 'sobre',
            'flash'     => $this->consumeFlash(),
            'sobre'     => $content['sobre'] ?? [],
            'hasHero'   => $this->siteImageModel->exists('sobre_hero'),
            'slideKeys' => $slideKeys,
        ]);
    }

    private function findSlide(array $content, string $id): ?array
    {
        foreach (($content['hero']['slides'] ?? []) as $slide) {
            if (($slide['id'] ?? '') === $id) {
                return $slide;
            }
        }
        return null;
    }

    private function replaceSlide(array &$content, string $id, array $newSlide): void
    {
        foreach (($content['hero']['slides'] ?? []) as $index => $slide) {
            if (($slide['id'] ?? '') === $id) {
                $content['hero']['slides'][$index] = $newSlide;
                return;
            }
        }
    }

    private function deleteSlide(array &$content, string $id): void
    {
        $slides = $content['hero']['slides'] ?? [];
        foreach ($slides as $index => $slide) {
            if (($slide['id'] ?? '') === $id) {
                array_splice($slides, $index, 1);
                $content['hero']['slides'] = $slides;
                return;
            }
        }
    }

    private function normalizeSlide(array $data, ?array $existing = null): array
    {
        $slide = $existing ?? [];
        $slide['id']                   = $existing['id'] ?? bin2hex(random_bytes(6));
        $slide['image']                = trim((string) ($data['image']        ?? ($existing['image']        ?? '')));
        $slide['image_mobile']         = trim((string) ($data['image_mobile'] ?? ($existing['image_mobile'] ?? '')));
        $slide['cta_label']            = trim((string) ($data['cta_label'] ?? ''));
        $slide['cta_url']              = trim((string) ($data['cta_url'] ?? ''));
        $slide['secondary_cta_label']  = trim((string) ($data['secondary_cta_label'] ?? ''));
        $slide['secondary_cta_url']    = trim((string) ($data['secondary_cta_url'] ?? ''));
        $slide['active']               = !empty($data['active']);
        $slide['order']                = (int) ($data['order'] ?? 0);
        return $slide;
    }

    public function tutors(): void
    {
        require_login();
        $model = new \App\Models\TutorModel();
        $model->ensureSchema();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = (string)($_POST['action'] ?? '');
            $id     = (int)($_POST['id'] ?? 0);

            if ($action === 'save_settings') {
                $content = $this->contentModel->getAll();
                $content['site']['tutoria_enabled']      = !empty($_POST['tutoria_enabled']) ? '1' : '0';
                $content['site']['tutoria_button_label'] = trim((string)($_POST['tutoria_button_label'] ?? 'Tutoria'));
                $this->contentModel->save($content);
                $this->flash('Configurações de Tutoria salvas.');
                header('Location: tutors.php'); exit;
            }

            if ($action === 'create') {
                try {
                    $model->create($_POST, $_FILES['photo'] ?? null);
                    $this->flash('Tutor criado com sucesso.');
                } catch (\Throwable $e) {
                    $this->flash('Erro ao criar: ' . $e->getMessage(), 'error');
                }
                header('Location: tutors.php'); exit;
            }

            if ($action === 'update' && $id) {
                try {
                    $model->update($id, $_POST, $_FILES['photo'] ?? null);
                    $this->flash('Tutor atualizado.');
                } catch (\Throwable $e) {
                    $this->flash('Erro ao atualizar: ' . $e->getMessage(), 'error');
                }
                header('Location: tutors.php?action=edit&id=' . $id); exit;
            }

            if ($action === 'delete_photo' && $id) {
                $model->deletePhoto($id);
                $this->flash('Foto removida.');
                header('Location: tutors.php?action=edit&id=' . $id); exit;
            }

            if ($action === 'toggle' && $id) {
                $model->toggle($id);
                header('Location: tutors.php'); exit;
            }

            if ($action === 'delete' && $id) {
                $model->delete($id);
                $this->flash('Tutor removido.');
                header('Location: tutors.php'); exit;
            }
        }

        $editTutor = null;
        if (($_GET['action'] ?? '') === 'edit' && ($eid = (int)($_GET['id'] ?? 0))) {
            $editTutor = $model->getById($eid);
        }

        $content = $this->contentModel->getAll();
        View::render('admin.tutors', [
            'title'     => 'Tutores',
            'active'    => 'tutores',
            'flash'     => $this->consumeFlash(),
            'tutors'    => $model->all(),
            'editTutor' => $editTutor,
            'model'     => $model,
            'site'      => $content['site'] ?? [],
        ]);
    }

    public function nivelamento(): void
    {
        require_login();
        $model = new \App\Models\NivelamentoModel();
        $model->ensureSchema();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            csrf_verify();
            $action = (string)($_POST['action'] ?? '');
            $id     = (int)($_POST['id'] ?? 0);

            if ($action === 'save_hero') {
                $content = $this->contentModel->getAll();
                $content['nivelamento']['hero_title']    = trim($_POST['hero_title'] ?? '');
                $content['nivelamento']['hero_subtitle'] = trim($_POST['hero_subtitle'] ?? '');
                $this->contentModel->save($content);
                $this->flash('Textos do hero atualizados.');
                header('Location: nivelamento.php'); exit;
            }

            if ($action === 'create') {
                try {
                    $model->create(
                        $_POST,
                        $_FILES['cover']            ?? null,
                        $_FILES['certificate']      ?? null,
                        $_FILES['instructor_photo'] ?? null,
                        $_FILES['edital']           ?? null
                    );
                    $this->flash('Curso de nivelamento criado com sucesso.');
                } catch (\Throwable $e) {
                    $this->flash('Erro ao criar: ' . $e->getMessage(), 'error');
                }
                header('Location: nivelamento.php'); exit;
            }

            if ($action === 'update' && $id) {
                try {
                    $model->update(
                        $id, $_POST,
                        $_FILES['cover']            ?? null,
                        $_FILES['certificate']      ?? null,
                        $_FILES['instructor_photo'] ?? null,
                        $_FILES['edital']           ?? null
                    );
                    $this->flash('Curso atualizado com sucesso.');
                } catch (\Throwable $e) {
                    $this->flash('Erro ao atualizar: ' . $e->getMessage(), 'error');
                }
                header('Location: nivelamento.php?action=edit&id=' . $id); exit;
            }

            if ($action === 'delete_file' && $id) {
                $model->deleteFile($id, (string)($_POST['file_type'] ?? ''));
                $this->flash('Arquivo removido.');
                header('Location: nivelamento.php?action=edit&id=' . $id); exit;
            }

            if ($action === 'toggle' && $id) {
                $model->toggle($id);
                header('Location: nivelamento.php'); exit;
            }

            if ($action === 'delete' && $id) {
                $model->delete($id);
                $this->flash('Curso removido.');
                header('Location: nivelamento.php'); exit;
            }
        }

        $editCourse = null;
        if (($_GET['action'] ?? '') === 'edit' && ($eid = (int)($_GET['id'] ?? 0))) {
            $editCourse = $model->getById($eid);
        }

        $content = $this->contentModel->getAll();
        View::render('admin.nivelamento', [
            'title'       => 'Nivelamento',
            'active'      => 'nivelamento',
            'flash'       => $this->consumeFlash(),
            'courses'     => $model->all(),
            'editCourse'  => $editCourse,
            'nivelamento' => $content['nivelamento'] ?? [],
        ]);
    }

    private function uploadImage(array $file, string $folder = 'slides'): string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return '';
        }

        $ext = strtolower(pathinfo((string) $file['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        if (!in_array($ext, $allowed, true)) {
            throw new \RuntimeException('Formato de imagem invalido.');
        }

        $targetDir = MEDIA_PATH . '/' . $folder;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0777, true);
        }

        $filename = bin2hex(random_bytes(6)) . '.' . $ext;
        $target = $targetDir . '/' . $filename;
        if (!move_uploaded_file((string) $file['tmp_name'], $target)) {
            throw new \RuntimeException('Falha ao salvar a imagem enviada.');
        }

        return 'media/' . $folder . '/' . $filename;
    }
}

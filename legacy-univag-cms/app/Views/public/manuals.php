<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageConfig['title'] ?? 'Manuais') ?> | <?= e($site['site_name']) ?></title>
    <?php if ((new \App\Models\SiteImageModel())->exists('favicon')): ?><link rel="icon" href="/favicon.ico"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/site.css?v=2">
    <link rel="stylesheet" href="/custom-style">
    <link rel="stylesheet" href="/manuais/css/style.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (is_file(DATA_PATH . '/custom-head.html')) echo file_get_contents(DATA_PATH . '/custom-head.html'); ?>
</head>
<body>

<?php
    $menuItems = $site['main_menu'];
    $half      = (int) ceil(count($menuItems) / 2);
    $leftMenu  = array_slice($menuItems, 0, $half);
    $rightMenu = array_slice($menuItems, $half);
    $__topIcons = [
        'phone' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.32.57 3.58.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10.18 21 3 13.82 3 5c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.27.2 2.48.57 3.61.1.35.02.74-.24 1.01L6.6 10.8z"/></svg>',
        'book'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-1 9H9V9h10v2zm-4 4H9v-2h6v2zm4-8H9V5h10v2z"/></svg>',
        'user'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="7" r="3.5"/><path d="M9 12c-3.33 0-7 1.34-7 4v1.5h11.81A6.48 6.48 0 0 1 9 12z"/><path d="M21.5 8h-6c-.55 0-1 .45-1 1v4.5c0 .55.45 1 1 1h1V16l2.25-2.5H21.5c.55 0 1-.45 1-1V9c0-.55-.45-1-1-1z"/></svg>',
        'chat'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>',
        'mail'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
        'map'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>',
        'link'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg>',
    ];
?>

<header class="header">
    <div class="topbar">
        <div class="container topbar__links">
            <?php foreach ($site['top_links'] as $link):
                $url   = $link['url'];
                $label = $link['label'];
                $lc    = mb_strtolower($label);
                $key   = trim($link['icon'] ?? '');
                if ($key && str_starts_with($key, 'bi-')) {
                    $icon = '<i class="bi ' . e($key) . '" aria-hidden="true"></i>';
                } elseif ($key && isset($__topIcons[$key])) {
                    $icon = $__topIcons[$key];
                } elseif (str_starts_with($url, 'tel:')) {
                    $icon = $__topIcons['phone'];
                } elseif (str_contains($lc, 'biblioteca')) {
                    $icon = $__topIcons['book'];
                } elseif (str_contains($lc, 'ouvidoria')) {
                    $icon = $__topIcons['user'];
                } else {
                    $icon = $__topIcons['link'];
                }
            ?><a href="<?= e($url) ?>"><span class="topbar__icon"><?= $icon ?></span><span class="topbar__text"><?= e($label) ?></span></a><?php endforeach; ?>
        </div>
    </div>
    <div class="nav">
        <div class="container nav__inner">
            <?php $__hasNavLogo = (new \App\Models\SiteImageModel())->exists('logo_nav'); ?>
            <button class="nav__hamburger" aria-label="Menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <?php
            $__toRoot = static function(string $url): string {
                if ($url === '' || preg_match('~^(https?:|//|/|#|tel:|mailto:)~', $url)) return $url;
                return '../' . $url;
            };
            ?>
            <nav class="nav__menu nav__menu--left">
                <?php foreach ($leftMenu as $item): ?><a href="<?= e($__toRoot($item['url'])) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
            </nav>
            <a class="nav__brand" href="/">
                <?php if ($__hasNavLogo): ?>
                    <img src="/site-image?key=logo_nav" alt="<?= e($site['logo_text']) ?>" class="nav__logo-img">
                <?php else: ?>
                    <?= e($site['logo_text']) ?>
                <?php endif; ?>
            </a>
            <nav class="nav__menu nav__menu--right">
                <?php foreach ($rightMenu as $item): ?><a href="<?= e($__toRoot($item['url'])) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
                <a id="nav-ava-btn" class="nav__ava-btn" href="https://avaunivag.univagead.com.br/login/index.php" target="_blank" rel="noopener">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor"/></svg>
                    <span class="nav__ava-short">AVA</span><span class="nav__ava-text">Plataforma AVA</span>
                </a>
            </nav>
        </div>
    </div>
</header>

<!-- Hero da página de manuais -->
<section class="manuals-hero">
    <?php if ((new \App\Models\SiteImageModel())->exists('manuals_banner')): ?>
        <div class="manuals-hero__img">
            <img src="/site-image?key=manuals_banner" alt="<?= e($pageConfig['title'] ?? 'Manuais') ?>">
            <div class="manuals-hero__overlay"></div>
        </div>
    <?php endif; ?>
    <div class="container manuals-hero__content">
        <h1 class="manuals-hero__title"><?= e($pageConfig['title'] ?? 'Manuais e Tutoriais') ?></h1>
        <?php if (!empty($pageConfig['intro'])): ?>
            <p class="manuals-hero__intro"><?= e($pageConfig['intro']) ?></p>
        <?php endif; ?>
    </div>
</section>

<!-- Navegação por categorias (pills/tabs) -->
<?php if (!empty($categories)): ?>
<div class="manuals-nav-wrap">
    <div class="container">
        <div class="manuals-tabs" role="tablist" aria-label="Categorias de manuais">
            <?php foreach ($categories as $i => $cat): ?>
                <button type="button"
                        class="manuals-tab<?= $i === 0 ? ' is-active' : '' ?>"
                        role="tab"
                        data-tab="<?= e($cat['category_key']) ?>"
                        aria-selected="<?= $i === 0 ? 'true' : 'false' ?>"
                        aria-controls="panel-<?= e($cat['category_key']) ?>">
                    <?= e($cat['title']) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Conteúdo das categorias -->
<main class="manuals-main">
    <div class="container">
        <?php foreach ($categories as $i => $cat): ?>
            <?php
                $key     = $cat['category_key'];
                $manuals = $manualsByCategory[$key] ?? [];
                $videos  = $videosByCategory[$key]  ?? [];
            ?>
            <div class="manuals-panel"
                 id="panel-<?= e($key) ?>"
                 role="tabpanel"
                 aria-labelledby="tab-<?= e($key) ?>"
                 <?= $i > 0 ? 'hidden' : '' ?>>

                <?php if (!empty($manuals)): ?>
                    <?php if (!empty($cat['manuals_title'])): ?>
                        <h2 class="manuals-section-title"><?= e($cat['manuals_title']) ?></h2>
                    <?php endif; ?>
                    <div class="manuals-grid">
                        <?php foreach ($manuals as $manual): ?>
                            <?php
                                // Tipo de mídia definido no CMS
                                $isVideoType = ($manual['media_type'] === 'video');
                                // URL de embed válida (YouTube/Vimeo)
                                $embedUrl = ($isVideoType && !empty($manual['video_url']))
                                    ? youtube_embed_url($manual['video_url'])
                                    : null;
                                // Link do PDF (só para tipo PDF)
                                $cardHref = !$isVideoType
                                    ? ($manual['pdf_mime']
                                        ? '/file?id=' . (int)$manual['id']
                                        : ($manual['pdf_url'] ?? ''))
                                    : null;
                            ?>
                            <article class="manual-card<?= $isVideoType ? ' manual-card--video' : '' ?>">
                                <!-- Fundo A4 -->
                                <?php if ($manual['image_mime']): ?>
                                    <div class="manual-card__bg">
                                        <img src="/image?id=<?= (int)$manual['id'] ?>&type=manual" alt="<?= e($manual['title']) ?>">
                                    </div>
                                <?php else: ?>
                                    <div class="manual-card__bg manual-card__bg--placeholder">
                                        <?php if ($isVideoType): ?>
                                            <svg width="64" height="64" viewBox="0 0 80 80" fill="none"><circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.12)" stroke="rgba(255,255,255,.3)" stroke-width="2"/><polygon points="32,24 60,40 32,56" fill="rgba(255,255,255,.9)"/></svg>
                                        <?php else: ?>
                                            <svg width="52" height="52" viewBox="0 0 24 24" fill="none"><rect x="4" y="2" width="12" height="18" rx="2" fill="rgba(255,255,255,.15)" stroke="rgba(255,255,255,.5)" stroke-width="1.5"/><path d="M8 7h6M8 10h6M8 13h4" stroke="rgba(255,255,255,.7)" stroke-width="1.5" stroke-linecap="round"/><path d="M14 2l4 4h-4V2z" fill="rgba(255,255,255,.4)"/></svg>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>

                                <!-- Badge fixo canto superior direito (play = vídeo, PDF = documento) -->
                                <div class="manual-card__play-badge">
                                    <?php if ($isVideoType): ?>
                                        <svg width="28" height="28" viewBox="0 0 28 28" fill="none" aria-hidden="true">
                                            <circle cx="14" cy="14" r="13" fill="rgba(0,0,0,.52)" stroke="rgba(255,255,255,.35)" stroke-width="1.5"/>
                                            <polygon points="11,8 22,14 11,20" fill="white"/>
                                        </svg>
                                    <?php else: ?>
                                        <svg width="28" height="30" viewBox="0 0 28 30" fill="none" aria-hidden="true">
                                            <!-- Documento -->
                                            <rect x="1" y="1" width="18" height="22" rx="3" fill="rgba(0,0,0,.52)" stroke="rgba(255,255,255,.35)" stroke-width="1.5"/>
                                            <path d="M13 1 L19 7 L13 7 Z" fill="rgba(255,255,255,.25)" stroke="rgba(255,255,255,.35)" stroke-width="1"/>
                                            <line x1="5" y1="11" x2="15" y2="11" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round"/>
                                            <line x1="5" y1="14" x2="15" y2="14" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round"/>
                                            <line x1="5" y1="17" x2="11" y2="17" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linecap="round"/>
                                            <!-- Badge PDF -->
                                            <rect x="8" y="19" width="19" height="10" rx="3" fill="#e53935"/>
                                            <text x="17.5" y="27" font-family="Arial,sans-serif" font-weight="800" font-size="6.5" fill="white" text-anchor="middle">PDF</text>
                                        </svg>
                                    <?php endif; ?>
                                </div>

                                <!-- Overlay hover -->
                                <div class="manual-card__overlay">

                                    <!-- Ícone central: play para vídeo, PDF para documento -->
                                    <div class="manual-card__hover-icon">
                                        <?php if ($isVideoType): ?>
                                            <svg width="80" height="80" viewBox="0 0 80 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <circle cx="40" cy="40" r="38" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2.5"/>
                                                <polygon points="32,22 62,40 32,58" fill="white"/>
                                            </svg>
                                        <?php else: ?>
                                            <svg width="72" height="80" viewBox="0 0 72 80" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                                                <!-- Corpo do documento -->
                                                <rect x="4" y="2" width="48" height="60" rx="5" fill="rgba(255,255,255,.18)" stroke="rgba(255,255,255,.55)" stroke-width="2"/>
                                                <!-- Dobra do canto -->
                                                <path d="M36 2 L52 18 L36 18 Z" fill="rgba(255,255,255,.35)" stroke="rgba(255,255,255,.55)" stroke-width="1.5" stroke-linejoin="round"/>
                                                <!-- Linhas de texto -->
                                                <line x1="13" y1="30" x2="43" y2="30" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round"/>
                                                <line x1="13" y1="38" x2="43" y2="38" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round"/>
                                                <line x1="13" y1="46" x2="32" y2="46" stroke="rgba(255,255,255,.5)" stroke-width="2.5" stroke-linecap="round"/>
                                                <!-- Badge PDF -->
                                                <rect x="0" y="54" width="72" height="26" rx="6" fill="#e53935"/>
                                                <!-- Letras PDF em path -->
                                                <!-- P -->
                                                <path d="M10 63 L10 77 M10 63 L16 63 Q20 63 20 68 Q20 73 16 73 L10 73" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                <!-- D -->
                                                <path d="M25 63 L25 77 M25 63 L30 63 Q37 63 37 70 Q37 77 30 77 L25 77" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                                <!-- F -->
                                                <path d="M42 63 L42 77 M42 63 L52 63 M42 70 L50 70" stroke="white" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
                                            </svg>
                                        <?php endif; ?>
                                    </div>

                                    <div class="manual-card__overlay-inner">
                                        <h3><?= e($manual['title']) ?></h3>
                                        <?php if (!empty($manual['description'])): ?>
                                            <p><?= e($manual['description']) ?></p>
                                        <?php endif; ?>

                                        <?php if ($isVideoType && $embedUrl): ?>
                                            <button type="button" class="btn-manual btn-manual--video"
                                                    data-modal-embed="<?= e($embedUrl) ?>"
                                                    data-modal-title="<?= e($manual['title']) ?>">
                                                <svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="12" cy="12" r="11" fill="rgba(255,255,255,.2)"/><polygon points="10,7.5 18,12 10,16.5" fill="currentColor"/></svg>
                                                Assista já
                                            </button>
                                        <?php elseif ($isVideoType): ?>
                                            <span class="btn-manual btn-manual--na">Vídeo não disponível</span>
                                        <?php elseif ($cardHref): ?>
                                            <a class="btn-manual" href="<?= e($cardHref) ?>" target="_blank" rel="noopener">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M19 9h-4V3H9v6H5l7 7 7-7zM5 18v2h14v-2H5z"/></svg>
                                                Baixar Manual
                                            </a>
                                        <?php else: ?>
                                            <span class="btn-manual btn-manual--na">Arquivo não disponível</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <!-- Título sempre visível na base -->
                                <div class="manual-card__footer">
                                    <span><?= e($manual['title']) ?></span>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($videos)): ?>
                    <div class="manuals-videos-section">
                        <h2 class="manuals-section-title"><?= e($cat['videos_title'] ?: 'Vídeos Tutoriais') ?></h2>
                        <div class="manuals-videos-grid">
                            <?php foreach ($videos as $video): ?>
                                <?php $embed = youtube_embed_url($video['video_url'] ?? ''); ?>
                                <?php if (!$embed) continue; ?>
                                <article class="manual-video-card">
                                    <div class="manual-video-frame">
                                        <iframe src="<?= e($embed) ?>" title="<?= e($video['title']) ?>" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen loading="lazy"></iframe>
                                    </div>
                                    <?php if (!empty($video['title'])): ?>
                                        <p class="manual-video-card__title"><?= e($video['title']) ?></p>
                                    <?php endif; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if (empty($manuals) && empty($videos)): ?>
                    <div class="manuals-empty">
                        <span>&#128196;</span>
                        <p>Nenhum conteúdo disponível nesta categoria ainda.</p>
                    </div>
                <?php endif; ?>

            </div>
        <?php endforeach; ?>

        <?php if (empty($categories)): ?>
            <div class="manuals-empty">
                <span>&#128196;</span>
                <p>Nenhuma categoria de manuais cadastrada ainda.</p>
            </div>
        <?php endif; ?>
    </div>
</main>

<!-- Footer -->
<footer class="footer">
    <div class="container footer__cta">
        <?php foreach ($site['footer_ctas'] as $cta): ?><a href="<?= e($cta['url']) ?>"><?= e($cta['label']) ?></a><?php endforeach; ?>
    </div>
    <div class="container footer__main">
        <div class="footer__brand">
            <?php $__hasFooterLogo = (new \App\Models\SiteImageModel())->exists('logo_footer'); $__emecImg = (new \App\Models\SiteImageModel())->exists('emec_qr'); ?>
            <a href="/" class="nav__brand nav__brand--footer">
                <?php if ($__hasFooterLogo): ?>
                    <img src="/site-image?key=logo_footer" alt="<?= e($site['logo_text']) ?>" class="nav__logo-img nav__logo-img--footer">
                <?php else: ?>
                    <?= e($site['logo_text']) ?>
                <?php endif; ?>
            </a>
            <?php if ($__emecImg): $__emecUrl = $site['emec_qr_url'] ?? ''; $__emecLabel = $site['emec_qr_label'] ?? 'Consulta e-MEC'; ?><span class="footer__brand-sep"></span><?php if ($__emecUrl): ?><a href="<?= e($__emecUrl) ?>" target="_blank" rel="noopener" class="footer__emec"><?php else: ?><div class="footer__emec"><?php endif; ?><img src="/site-image?key=emec_qr" alt="<?= e($__emecLabel) ?>" class="footer__emec-img"><?php if ($__emecUrl): ?></a><?php else: ?></div><?php endif; ?><?php endif; ?>
        </div>
        <div class="footer__columns">
            <?php foreach ($site['footer_columns'] as $column): ?>
                <div>
                    <h3><?= e($column['title']) ?></h3>
                    <?php foreach ($column['links'] as $link): ?><a href="<?= e($link['url']) ?>"><?= e($link['label']) ?></a><?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="footer__addresses">
        <div class="container footer__address-grid">
            <?php foreach ($site['addresses'] as $address): ?>
                <a href="<?= e($address['url']) ?>">
                    <h3><?= e($address['title']) ?></h3>
                    <p><?= nl2html($address['description']) ?></p>
                </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php if (array_filter($site['social_links'] ?? [], function($s){ return !empty($s['url']); })): ?>
    <div class="footer__social">
        <div class="container footer__social-row">
            <?php foreach ($site['social_links'] as $soc): if (empty($soc['url'])) continue; ?>
            <a class="footer__social-btn" href="<?= e($soc['url']) ?>" target="_blank" rel="noopener noreferrer"
               style="--sc:<?= e($soc['color']) ?>;" title="<?= e($soc['label'] ?? '') ?>">
                <i class="bi <?= e($soc['icon']) ?>"></i>
            </a>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
    <div class="footer__bottom">
        <div class="container">
            <a href="<?= e($site['privacy_url']) ?>"><?= e($site['privacy_text']) ?></a>
        </div>
    </div>
</footer>

<?php $wa = $site['whatsapp_button'] ?? []; if (!empty($wa['enabled']) && !empty($wa['phone'])): ?>
<a href="https://wa.me/<?= e($wa['phone']) ?>" target="_blank" rel="noopener noreferrer"
   class="wa-float" title="WhatsApp" style="background:<?= e($wa['color'] ?? '#25D366') ?>;">
    <i class="bi bi-<?= e($wa['icon'] ?? 'whatsapp') ?>"></i>
</a>
<?php endif; ?>

<!-- Modal de vídeo -->
<div id="video-modal" class="vmodal" role="dialog" aria-modal="true" aria-label="Vídeo" hidden>
    <div class="vmodal__backdrop"></div>
    <div class="vmodal__box">
        <button class="vmodal__close" aria-label="Fechar">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M19 6.41L17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/></svg>
        </button>
        <p class="vmodal__title"></p>
        <div class="vmodal__frame">
            <iframe id="video-modal-iframe" src="" allow="autoplay; encrypted-media; picture-in-picture" allowfullscreen></iframe>
        </div>
    </div>
</div>

<script src="/assets/js/site.js"></script>

<!-- Hamburger (mesmo padrão da home) -->
<script>
(function () {
    var btn = document.querySelector('.nav__hamburger');
    if (!btn) return;
    var navEl  = document.querySelector('.nav');
    var inner  = document.querySelector('.nav__inner');
    var drawer = document.createElement('div');
    drawer.className = 'nav__drawer';
    navEl.appendChild(drawer);
    function buildDrawer() {
        drawer.innerHTML = '';
        ['.nav__menu--left a', '.nav__menu--right a:not(#nav-ava-btn)'].forEach(function (sel) {
            document.querySelectorAll(sel).forEach(function (link) {
                drawer.appendChild(link.cloneNode(true));
            });
        });
    }
    btn.addEventListener('click', function () {
        var open = inner.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) { buildDrawer(); drawer.style.display = 'flex'; }
        else       { drawer.style.display = 'none'; drawer.innerHTML = ''; }
    });
})();
</script>

<!-- Tab switching -->
<script>
(function () {
    var tabs   = document.querySelectorAll('.manuals-tab');
    var panels = document.querySelectorAll('.manuals-panel');

    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            var key = tab.dataset.tab;
            tabs.forEach(function (t) { t.classList.remove('is-active'); t.setAttribute('aria-selected', 'false'); });
            panels.forEach(function (p) { p.hidden = true; });
            tab.classList.add('is-active');
            tab.setAttribute('aria-selected', 'true');
            var panel = document.getElementById('panel-' + key);
            if (panel) panel.hidden = false;
        });
    });
})();
</script>

<!-- Modal de vídeo -->
<script>
(function () {
    var modal   = document.getElementById('video-modal');
    var iframe  = document.getElementById('video-modal-iframe');
    var titleEl = modal.querySelector('.vmodal__title');
    var closeBtn = modal.querySelector('.vmodal__close');
    var backdrop = modal.querySelector('.vmodal__backdrop');

    function openModal(embedUrl, title) {
        iframe.src  = embedUrl + '?autoplay=1&rel=0';
        titleEl.textContent = title || '';
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        closeBtn.focus();
    }

    function closeModal() {
        iframe.src  = '';
        modal.hidden = true;
        document.body.style.overflow = '';
    }

    // Botões "Assista já"
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-modal-embed]');
        if (btn) {
            e.preventDefault();
            openModal(btn.dataset.modalEmbed, btn.dataset.modalTitle);
        }
    });

    closeBtn.addEventListener('click', closeModal);
    backdrop.addEventListener('click', closeModal);

    // Fechar com ESC
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && !modal.hidden) closeModal();
    });
})();
</script>
<?php if (is_file(DATA_PATH . '/custom-body.html')) echo file_get_contents(DATA_PATH . '/custom-body.html'); ?>
</body>
</html>

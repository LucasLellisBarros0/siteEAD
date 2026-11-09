<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($site['site_name']) ?></title>
    <?php if ((new \App\Models\SiteImageModel())->exists('favicon')): ?><link rel="icon" href="/favicon.ico"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/site.css?v=2">
    <link rel="stylesheet" href="/custom-style">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (is_file(DATA_PATH . '/custom-head.html')) echo file_get_contents(DATA_PATH . '/custom-head.html'); ?>
</head>
<body>
    <header class="header">
        <div class="topbar">
            <div class="container topbar__links">
                <?php
                $__topIcons = [
                    'phone'   => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.32.57 3.58.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10.18 21 3 13.82 3 5c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.27.2 2.48.57 3.61.1.35.02.74-.24 1.01L6.6 10.8z"/></svg>',
                    'book'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-1 9H9V9h10v2zm-4 4H9v-2h6v2zm4-8H9V5h10v2z"/></svg>',
                    'user'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="9" cy="7" r="3.5"/><path d="M9 12c-3.33 0-7 1.34-7 4v1.5h11.81A6.48 6.48 0 0 1 9 12z"/><path d="M21.5 8h-6c-.55 0-1 .45-1 1v4.5c0 .55.45 1 1 1h1V16l2.25-2.5H21.5c.55 0 1-.45 1-1V9c0-.55-.45-1-1-1z"/></svg>',
                    'chat'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>',
                    'mail'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4-8 5-8-5V6l8 5 8-5v2z"/></svg>',
                    'map'     => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5c-1.38 0-2.5-1.12-2.5-2.5s1.12-2.5 2.5-2.5 2.5 1.12 2.5 2.5-1.12 2.5-2.5 2.5z"/></svg>',
                    'link'    => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg>',
                ];
                foreach ($site['top_links'] as $link):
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
                <?php
                    $menuItems  = $site['main_menu'];
                    $half       = (int) ceil(count($menuItems) / 2);
                    $leftMenu   = array_slice($menuItems, 0, $half);
                    $rightMenu  = array_slice($menuItems, $half);
                ?>
                <button class="nav__hamburger" aria-label="Menu" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
                <nav class="nav__menu nav__menu--left">
                    <?php foreach ($leftMenu as $item): ?><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
                </nav>
                <?php $__hasNavLogo = (new \App\Models\SiteImageModel())->exists('logo_nav'); ?>
                <a class="nav__brand" href="/">
                    <?php if ($__hasNavLogo): ?>
                        <img src="/site-image?key=logo_nav" alt="<?= e($site['logo_text']) ?>" class="nav__logo-img">
                    <?php else: ?>
                        <?= e($site['logo_text']) ?>
                    <?php endif; ?>
                </a>
                <nav class="nav__menu nav__menu--right">
                    <?php foreach ($rightMenu as $item): ?><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
                    <a id="nav-ava-btn" class="nav__ava-btn" href="https://avaunivag.univagead.com.br/login/index.php" target="_blank" rel="noopener">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor"/></svg>
                        <span class="nav__ava-short">AVA</span><span class="nav__ava-text">Plataforma AVA</span>
                    </a>
                </nav>
            </div>
        </div>
    </header>
    <main>
        <section class="hero">
            <div class="hero__track" data-carousel>
                <?php foreach ($heroSlides as $index => $slide): ?>
                    <article class="hero__slide <?= $index === 0 ? 'is-active' : '' ?>">
                        <?php if (!empty($slide['image']) || !empty($slide['image_mobile'])): ?>
                            <picture>
                                <?php if (!empty($slide['image_mobile'])): ?>
                                <source media="(max-width:768px)" srcset="<?= e($slide['image_mobile']) ?>">
                                <?php endif; ?>
                                <img class="hero__bg"
                                     src="<?= e(!empty($slide['image']) ? $slide['image'] : $slide['image_mobile']) ?>"
                                     alt="banner">
                            </picture>
                        <?php endif; ?>
                        <?php
                            $hasCta  = !empty($slide['cta_label'])           && !empty($slide['cta_url']);
                            $hasCta2 = !empty($slide['secondary_cta_label']) && !empty($slide['secondary_cta_url']);
                        ?>
                        <?php if ($hasCta || $hasCta2): ?>
                            <div class="hero__buttons">
                                <?php if ($hasCta): ?><a class="hero__btn hero__btn--primary" href="<?= e($slide['cta_url']) ?>"><?= e($slide['cta_label']) ?></a><?php endif; ?>
                                <?php if ($hasCta2): ?><a class="hero__btn hero__btn--secondary" href="<?= e($slide['secondary_cta_url']) ?>"><?= e($slide['secondary_cta_label']) ?></a><?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
            <button class="hero__arrow hero__arrow--prev" type="button" data-carousel-prev>&#8249;</button>
            <button class="hero__arrow hero__arrow--next" type="button" data-carousel-next>&#8250;</button>
            <div class="hero__dots">
                <?php foreach ($heroSlides as $index => $slide): ?>
                    <button type="button" class="<?= $index === 0 ? 'is-active' : '' ?>" data-carousel-dot="<?= $index + 1 ?>"></button>
                <?php endforeach; ?>
            </div>
        </section>
        <section class="section section--dark" id="porque-univag">
            <?php $whyImgM = new \App\Models\SiteImageModel(); ?>
            <div class="container"><h2 class="section__title section__title--light"><?= e($content['why_univag']['title']) ?></h2><div class="card-grid card-grid--4"><?php foreach ($content['why_univag']['cards'] as $idx => $card): ?><?php $cardUrl = !empty($card['url']) ? $card['url'] : ($card['slug'] === 'manuais' ? 'manuais/index.php' : 'page.php?slug=' . rawurlencode((string) $card['slug'])); ?><?php $imgSrc = $whyImgM->exists('why_img_' . $idx) ? '/site-image?key=why_img_' . $idx : e($card['image'] ?? ''); ?><?php $fc = trim($card['filter_color'] ?? ''); $fcStyle = $fc ? '--fc-filter:' . e($fc) . ';' : ''; ?><a class="feature-card" href="<?= e($cardUrl) ?>" style="<?= $fcStyle ?>"><?php if ($imgSrc): ?><div class="feature-card__img-wrap"><img src="<?= $imgSrc ?>" alt="<?= e($card['title']) ?>"></div><?php endif; ?><span class="feature-card__icon"><?php $ci=$card['icon']??''; echo str_starts_with($ci,'bi-') ? '<i class="bi '.e($ci).'" aria-hidden="true"></i>' : e($ci); ?></span><h3><?= e($card['title']) ?></h3></a><?php endforeach; ?></div></div>
        </section>
        <?php
            $siteImgM = new \App\Models\SiteImageModel();
            $courseItems = array_filter($content['courses']['items'] ?? [], fn($c) => !empty($c['title']) || $siteImgM->exists('course_img_' . array_search($c, $content['courses']['items'] ?? [])));
        ?>
        <?php if (!empty($content['courses']['items'])): ?>
        <section class="section" id="cursos">
            <div class="container">
                <div class="card-grid card-grid--courses">
                    <?php foreach ($content['courses']['items'] as $i => $course): ?>
                        <?php if (empty($course['title']) && !$siteImgM->exists('course_img_' . $i)) continue; ?>
                        <?php $bgImg = $siteImgM->exists('course_img_' . $i) ? '/site-image?key=course_img_' . $i : ''; ?>
                        <a class="course-card" href="<?= e($course['url'] ?? '#') ?>"
                           style="<?= $bgImg ? 'background-image: linear-gradient(rgba(10,20,90,.78),rgba(10,20,90,.78)), url(\'' . e($bgImg) . '\')' : 'background:#1a2a6c' ?>">
                            <h3><?= e($course['title']) ?></h3>
                            <?php if (!empty($course['tags'])): ?>
                            <div class="course-card__tags">
                                <?php foreach ($course['tags'] as $tag): ?><span><?= e($tag) ?></span><?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
        <?php
            $modalityModel = new \App\Models\ModalityModel();
            $modalityItems = $modalityModel->active();
        ?>
        <?php if ($modalityItems): ?>
        <section class="section section--soft" id="modalidades">
            <div class="container">
                <h2 class="section__title"><?= e($content['modalities']['title']) ?></h2>
                <div class="modality-list">
                    <?php foreach ($modalityItems as $index => $item): ?>
                        <article class="modality <?= $index % 2 === 1 ? 'modality--reverse' : '' ?>">
                            <?php if ($modalityModel->hasImage((int) $item['id'])): ?>
                                <img src="/modality-image?id=<?= (int) $item['id'] ?>" alt="<?= e($item['title']) ?>">
                            <?php endif; ?>
                            <div class="modality__content">
                                <h3><?= e($item['title']) ?></h3>
                                <?php if (!empty($item['content'])): ?>
                                <div class="modality__text" id="mtext-<?= (int)$item['id'] ?>">
                                    <p><?= nl2html($item['content']) ?></p>
                                </div>
                                <button class="modality__read-more" onclick="modalityToggle(this)" aria-expanded="false">
                                    Leia Mais
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                                </button>
                                <?php endif; ?>
                                <?php if (!empty($item['cta_label']) && !empty($item['cta_url'])): ?>
                                    <a class="btn" href="<?= e($item['cta_url']) ?>"><?= e($item['cta_label']) ?></a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>
        <?php
            $scholarships     = $content['scholarships'] ?? [];
            $scholarshipItems = array_filter($scholarships['items'] ?? [], fn($i) => !empty($i['label']));
            $scholarshipsCover = (new \App\Models\SiteImageModel())->exists('scholarships_cover');
        ?>
        <?php if (!empty($scholarships['enabled']) && ($scholarshipItems || $scholarshipsCover)): ?>
        <section class="bolsas" id="bolsas">
            <div class="bolsas__inner">
                <?php if ($scholarshipsCover): ?>
                <div class="bolsas__img">
                    <img src="/site-image?key=scholarships_cover" alt="">
                </div>
                <?php endif; ?>
                <div class="bolsas__content <?= $scholarshipsCover ? '' : 'bolsas__content--full' ?>">
                    <?php if (!empty($scholarships['title'])): ?>
                    <h2 class="bolsas__title"><?= e($scholarships['title']) ?></h2>
                    <?php endif; ?>
                    <?php if ($scholarshipItems): ?>
                    <div class="bolsas__grid">
                        <?php foreach ($scholarshipItems as $sItem): ?>
                        <a class="bolsas__item" href="<?= e($sItem['url'] ?? '#') ?>">
                            <span class="bolsas__tri"></span>
                            <?= e($sItem['label']) ?>
                        </a>
                        <?php endforeach; ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <?php
            $newsModel    = new \App\Models\NewsModel();
            $newsFeatured = $newsModel->getFeatured();
            $newsRegular  = $newsModel->getRegular();
        ?>
        <?php if ($newsFeatured || $newsRegular): ?>
        <section class="section" id="noticias">
            <div class="container">
                <h2 class="section__title"><?= e($content['news']['title']) ?></h2>
                <?php if ($newsFeatured): ?>
                    <a class="news-featured" href="<?= e($newsFeatured['url'] ?? '#') ?>">
                        <?php if ($newsModel->hasImage((int) $newsFeatured['id'])): ?>
                        <div class="news-featured__bg" style="background-image:url('/news-image?id=<?= (int) $newsFeatured['id'] ?>')"></div>
                        <div class="news-featured__img-col">
                            <img src="/news-image?id=<?= (int) $newsFeatured['id'] ?>" alt="<?= e($newsFeatured['title']) ?>">
                        </div>
                        <?php else: ?>
                        <div class="news-featured__img-col"></div>
                        <?php endif; ?>
                        <div class="news-featured__body">
                            <span><?= e(format_date_br($newsFeatured['published_at'])) ?></span>
                            <h3><?= e($newsFeatured['title']) ?></h3>
                            <?php if (!empty($newsFeatured['excerpt'])): ?><p><?= e($newsFeatured['excerpt']) ?></p><?php endif; ?>
                        </div>
                    </a>
                <?php endif; ?>
                <?php if ($newsRegular): ?>
                    <?php $useCarousel = count($newsRegular) > 4; ?>
                    <?php if ($useCarousel): ?>
                        <div class="news-carousel">
                            <button class="news-carousel__btn news-carousel__btn--prev" aria-label="Anterior">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="15 18 9 12 15 6"/></svg>
                            </button>
                            <div class="news-carousel__track" id="news-track">
                    <?php else: ?>
                        <div class="news-grid">
                    <?php endif; ?>

                        <?php foreach ($newsRegular as $item): ?>
                            <a class="news-card" href="<?= e($item['url'] ?? '#') ?>">
                                <?php if ($newsModel->hasImage((int)$item['id'])): ?>
                                    <img src="/news-image?id=<?= (int)$item['id'] ?>" alt="<?= e($item['title']) ?>">
                                <?php else: ?>
                                    <div style="height:220px;background:#e0e4f0;"></div>
                                <?php endif; ?>
                                <span><?= e(format_date_br($item['published_at'])) ?></span>
                                <h3><?= e($item['title']) ?></h3>
                            </a>
                        <?php endforeach; ?>

                    <?php if ($useCarousel): ?>
                            </div><!-- /.news-carousel__track -->
                            <button class="news-carousel__btn news-carousel__btn--next" aria-label="Próxima">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="9 18 15 12 9 6"/></svg>
                            </button>
                        </div><!-- /.news-carousel -->
                    <?php else: ?>
                        </div><!-- /.news-grid -->
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </section>
        <?php endif; ?>
    </main>
    <footer class="footer"><div class="container footer__cta"><?php foreach ($site['footer_ctas'] as $cta): ?><a href="<?= e($cta['url']) ?>"><?= e($cta['label']) ?></a><?php endforeach; ?></div><div class="container footer__main"><div class="footer__brand"><?php
    $__hasFooterLogo = (new \App\Models\SiteImageModel())->exists('logo_footer');
    $__emecImg       = (new \App\Models\SiteImageModel())->exists('emec_qr');
?><a href="/" class="nav__brand nav__brand--footer"><?php if ($__hasFooterLogo): ?><img src="/site-image?key=logo_footer" alt="<?= e($site['logo_text']) ?>" class="nav__logo-img nav__logo-img--footer"><?php else: ?><?= e($site['logo_text']) ?><?php endif; ?></a><?php if ($__emecImg):
    $__emecUrl = $site['emec_qr_url'] ?? '';
    $__emecLabel = $site['emec_qr_label'] ?? 'Consulta e-MEC';
?><span class="footer__brand-sep"></span><?php if ($__emecUrl): ?><a href="<?= e($__emecUrl) ?>" target="_blank" rel="noopener" class="footer__emec"><?php else: ?><div class="footer__emec"><?php endif; ?><img src="/site-image?key=emec_qr" alt="<?= e($__emecLabel) ?>" class="footer__emec-img"><?php if ($__emecUrl): ?></a><?php else: ?></div><?php endif; ?><?php endif; ?></div><div class="footer__columns"><?php foreach ($site['footer_columns'] as $column): ?><div><h3<?= !empty($column['title_color']) ? ' style="color:' . e($column['title_color']) . '"' : '' ?>><?= e($column['title']) ?></h3><?php foreach ($column['links'] as $link): ?><a href="<?= e($link['url']) ?>"><?= e($link['label']) ?></a><?php endforeach; ?></div><?php endforeach; ?></div></div><div class="footer__addresses"><div class="container footer__address-grid"><?php foreach ($site['addresses'] as $address): ?><a href="<?= e($address['url']) ?>"><h3><?= e($address['title']) ?></h3><p><?= nl2html($address['description']) ?></p><?php if (!empty($site['campus_cta_text'])): ?><span class="footer__addr-cta" style="color:<?= e($site['campus_cta_color'] ?? '#ffffff') ?>"><i class="bi bi-geo-alt-fill"></i><?= e($site['campus_cta_text']) ?></span><?php endif; ?></a><?php endforeach; ?></div></div><?php if (array_filter($site['social_links'] ?? [], function($s){ return !empty($s['url']); })): ?><div class="footer__social"><div class="container footer__social-row"><?php foreach ($site['social_links'] as $soc): if (empty($soc['url'])) continue; ?><a class="footer__social-btn" href="<?= e($soc['url']) ?>" target="_blank" rel="noopener noreferrer" style="--sc:<?= e($soc['color']) ?>;" title="<?= e($soc['label'] ?? '') ?>"><i class="bi <?= e($soc['icon']) ?>"></i></a><?php endforeach; ?></div></div><?php endif; ?><div class="footer__bottom"><div class="container"><?php if (!empty($site['copyright'])): ?><span><?= e($site['copyright']) ?></span><?php endif; ?><a href="<?= e($site['privacy_url']) ?>"><?= e($site['privacy_text']) ?></a></div></div></footer>
    <style>
    /* ── News carousel ─────────────────────────────────────── */
    .news-carousel {
        position: relative;
        padding: 0 48px;
    }
    .news-carousel__track {
        display: flex;
        gap: 24px;
        overflow-x: auto;
        scroll-snap-type: x mandatory;
        scrollbar-width: none;
        -ms-overflow-style: none;
        padding-bottom: 4px;
    }
    .news-carousel__track::-webkit-scrollbar { display: none; }
    .news-carousel__track .news-card {
        flex: 0 0 calc(25% - 18px);
        min-width: 220px;
        scroll-snap-align: start;
    }
    .news-carousel__btn {
        position: absolute;
        top: 50%;
        transform: translateY(-50%);
        z-index: 2;
        width: 40px;
        height: 40px;
        border-radius: 50%;
        border: 2px solid rgba(13,15,94,.2);
        background: #fff;
        color: #0d0f5e;
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 4px 14px rgba(0,0,0,.12);
        transition: background .18s, border-color .18s, transform .18s;
    }
    .news-carousel__btn:hover {
        background: #0d0f5e;
        color: #fff;
        border-color: #0d0f5e;
        transform: translateY(-50%) scale(1.08);
    }
    .news-carousel__btn--prev { left: 0; }
    .news-carousel__btn--next { right: 0; }
    @media (max-width: 768px) {
        .news-carousel { padding: 0 36px; }
        .news-carousel__track .news-card { flex: 0 0 calc(50% - 12px); }
    }
    @media (max-width: 480px) {
        .news-carousel { padding: 0 32px; }
        .news-carousel__track .news-card { flex: 0 0 85%; }
    }
    </style>

    <script src="/assets/js/site.js"></script>
    <script>
    // ── Modality "Leia Mais" collapse ──────────────────────────────────
    function modalityToggle(btn) {
        var el       = btn.previousElementSibling;
        var expanded = el.classList.toggle('is-expanded');
        el.style.maxHeight = expanded ? el.scrollHeight + 'px' : '160px';
        btn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
        btn.innerHTML = expanded
            ? 'Leia Menos <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>'
            : 'Leia Mais <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>';
    }
    (function initReadMore() {
        document.querySelectorAll('.modality__text').forEach(function (el) {
            var btn = el.nextElementSibling;
            if (!btn || !btn.classList.contains('modality__read-more')) return;
            if (el.scrollHeight > el.offsetHeight + 4) {
                btn.style.display = 'inline-flex';
            }
        });
    })();

    // ── News carousel ─────────────────────────────────────────────────
    (function () {
        var carousel = document.querySelector('.news-carousel');
        if (!carousel) return;
        var track = document.getElementById('news-track');
        var prev  = carousel.querySelector('.news-carousel__btn--prev');
        var next  = carousel.querySelector('.news-carousel__btn--next');
        function scrollBy(dir) {
            var card = track.querySelector('.news-card');
            if (!card) return;
            var gap = 24;
            track.scrollBy({ left: dir * (card.offsetWidth + gap), behavior: 'smooth' });
        }
        prev.addEventListener('click', function () { scrollBy(-1); });
        next.addEventListener('click', function () { scrollBy(1); });
    })();
    </script>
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
            var sources = [
                '.nav__menu--left a',
                '.nav__menu--right a:not(#nav-ava-btn)'
            ];
            sources.forEach(function (sel) {
                document.querySelectorAll(sel).forEach(function (link) {
                    drawer.appendChild(link.cloneNode(true));
                });
            });
        }

        btn.addEventListener('click', function () {
            var open = inner.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                buildDrawer();
                drawer.style.display = 'flex';
            } else {
                drawer.style.display = 'none';
                drawer.innerHTML = '';
            }
        });
    })();
    </script>

    <?php
        $cb = $content['site']['cookie_banner'] ?? [];
        if (!empty($cb['enabled'])):
            $cbText   = $cb['text']        ?? '';
            $cbBtn    = $cb['button_text'] ?? 'Prosseguir';
            $cbPlbl   = $cb['policy_text'] ?? 'Política de Privacidade';
            $cbPurl   = $cb['policy_url']  ?? '';
            $hasCbPdf = (new \App\Models\SiteImageModel())->exists('cookie_policy_pdf');
            $policyHref = $cbPurl ?: ($hasCbPdf ? '/site-image?key=cookie_policy_pdf' : '');
    ?>
    <div id="cookie-banner" style="display:none; position:fixed; bottom:0; left:0; right:0; z-index:9999;
         background:#fff; border-top:1px solid #e5e7eb;
         box-shadow:0 -4px 32px rgba(0,0,0,.12); padding:20px 32px;">
        <div style="max-width:1180px; margin:0 auto; display:flex; align-items:center; justify-content:space-between; gap:24px; flex-wrap:wrap;">
            <p style="margin:0; font-size:.88rem; color:#374151; line-height:1.55; flex:1; min-width:200px;">
                <?= e($cbText) ?>
                <?php if ($policyHref): ?>
                <a href="<?= e($policyHref) ?>" target="_blank"
                   style="font-weight:700; text-decoration:underline; color:inherit; white-space:nowrap;">
                    <?= e($cbPlbl) ?>
                </a>.
                <?php endif; ?>
            </p>
            <button onclick="(function(){localStorage.setItem('cookie_ok','1');document.getElementById('cookie-banner').style.display='none';})()"
                    style="background:var(--brand); color:#fff; border:none; padding:13px 32px; border-radius:8px;
                           font-weight:700; font-size:.88rem; cursor:pointer; white-space:nowrap; flex-shrink:0;
                           transition:opacity .18s;" onmouseenter="this.style.opacity='.82'" onmouseleave="this.style.opacity='1'">
                <?= e($cbBtn) ?>
            </button>
        </div>
    </div>
    <script>if(!localStorage.getItem('cookie_ok'))document.getElementById('cookie-banner').style.display='block';</script>
    <?php endif; ?>

    <?php $wa = $site['whatsapp_button'] ?? []; if (!empty($wa['enabled']) && !empty($wa['phone'])): ?>
    <a href="https://wa.me/<?= e($wa['phone']) ?>" target="_blank" rel="noopener noreferrer"
       class="wa-float" title="WhatsApp"
       style="background:<?= e($wa['color'] ?? '#25D366') ?>;">
        <i class="bi bi-<?= e($wa['icon'] ?? 'whatsapp') ?>"></i>
    </a>
    <?php endif; ?>
    <?php if (is_file(DATA_PATH . '/custom-body.html')) echo file_get_contents(DATA_PATH . '/custom-body.html'); ?>
</body>
</html>

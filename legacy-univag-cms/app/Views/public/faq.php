<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dúvidas Frequentes | <?= e($site['site_name']) ?></title>
    <?php if ((new \App\Models\SiteImageModel())->exists('favicon')): ?><link rel="icon" href="/favicon.ico"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/site.css?v=2">
    <link rel="stylesheet" href="/custom-style">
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
        'phone' => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M6.6 10.8c1.4 2.8 3.8 5.1 6.6 6.6l2.2-2.2c.27-.27.67-.36 1.02-.24 1.12.37 2.32.57 3.58.57.55 0 1 .45 1 1V20c0 .55-.45 1-1 1C10.18 21 3 13.82 3 5c0-.55.45-1 1-1h3.5c.55 0 1 .45 1 1 0 1.27.2 2.48.57 3.61.1.35.02.74-.24 1.01L6.6 10.8z"/></svg>',
        'book'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M4 6H2v14c0 1.1.9 2 2 2h14v-2H4V6zm16-4H8c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2zm-1 9H9V9h10v2zm-4 4H9v-2h6v2zm4-8H9V5h10v2z"/></svg>',
        'user'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><circle cx="9" cy="7" r="3.5"/><path d="M9 12c-3.33 0-7 1.34-7 4v1.5h11.81A6.48 6.48 0 0 1 9 12z"/><path d="M21.5 8h-6c-.55 0-1 .45-1 1v4.5c0 .55.45 1 1 1h1V16l2.25-2.5H21.5c.55 0 1-.45 1-1V9c0-.55-.45-1-1-1z"/></svg>',
        'chat'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M20 2H4c-1.1 0-2 .9-2 2v18l4-4h14c1.1 0 2-.9 2-2V4c0-1.1-.9-2-2-2z"/></svg>',
        'link'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg>',
    ];
?>

<header class="header">
    <div class="topbar">
        <div class="container topbar__links">
            <?php foreach ($site['top_links'] as $link):
                $url = $link['url']; $label = $link['label']; $lc = mb_strtolower($label);
                $key = trim($link['icon'] ?? '');
                if ($key && str_starts_with($key, 'bi-')) { $icon = '<i class="bi ' . e($key) . '"></i>'; }
                elseif ($key && isset($__topIcons[$key])) { $icon = $__topIcons[$key]; }
                elseif (str_starts_with($url, 'tel:')) { $icon = $__topIcons['phone']; }
                elseif (str_contains($lc, 'biblioteca')) { $icon = $__topIcons['book']; }
                elseif (str_contains($lc, 'ouvidoria')) { $icon = $__topIcons['user']; }
                else { $icon = $__topIcons['link']; }
            ?><a href="<?= e($url) ?>"><span class="topbar__icon"><?= $icon ?></span><span class="topbar__text"><?= e($label) ?></span></a><?php endforeach; ?>
        </div>
    </div>
    <div class="nav">
        <div class="container nav__inner">
            <?php $__hasNavLogo = (new \App\Models\SiteImageModel())->exists('logo_nav'); ?>
            <button class="nav__hamburger" aria-label="Menu" aria-expanded="false">
                <span></span><span></span><span></span>
            </button>
            <nav class="nav__menu nav__menu--left">
                <?php foreach ($leftMenu as $item): ?><a href="<?= e($item['url']) ?>"><?= e($item['label']) ?></a><?php endforeach; ?>
            </nav>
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
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"><path d="M12 3L1 9l11 6 9-4.91V17h2V9L12 3z" fill="currentColor"/><path d="M5 13.18v4L12 21l7-3.82v-4L12 17l-7-3.82z" fill="currentColor"/></svg>
                    <span class="nav__ava-short">AVA</span><span class="nav__ava-text">Plataforma AVA</span>
                </a>
            </nav>
        </div>
    </div>
</header>

<main>
    <div class="faq-hero">
        <div class="container">
            <h1 class="faq-hero__title">Dúvidas Frequentes</h1>
            <p class="faq-hero__sub">Encontre respostas rápidas para as perguntas mais comuns</p>
            <div class="faq-search-wrap">
                <i class="bi bi-search faq-search-icon" aria-hidden="true"></i>
                <input type="search" id="faq-search" class="faq-search"
                       placeholder="Buscar pergunta..." autocomplete="off">
            </div>
        </div>
    </div>

    <section class="section" style="padding-top:52px; padding-bottom:72px;">
        <div class="container" style="max-width:780px;">
            <!-- Category tabs -->
            <?php if (count($categories) > 1): ?>
            <div class="faq-cats" id="faq-cats">
                <button type="button" class="faq-cat-btn is-active" data-cat="">Todas as categorias</button>
                <?php foreach ($categories as $key => $label):
                    if (empty($grouped[$key])) continue;
                ?>
                <button type="button" class="faq-cat-btn" data-cat="<?= e($key) ?>"><?= e($label) ?></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <!-- FAQ Items -->
            <div id="faq-list">
                <?php if (empty($faqs)): ?>
                <div class="faq-none">
                    <i class="bi bi-question-circle" style="font-size:2.4rem; display:block; margin-bottom:12px;"></i>
                    Nenhuma pergunta cadastrada no momento.
                </div>
                <?php endif; ?>

                <?php foreach ($categories as $catKey => $catLabel):
                    if (empty($grouped[$catKey])) continue;
                ?>
                <div class="faq-group" data-cat="<?= e($catKey) ?>">
                    <h2 class="faq-group-title"><?= e($catLabel) ?></h2>
                    <?php foreach ($grouped[$catKey] as $faq): ?>
                    <details class="faq-item">
                        <summary class="faq-item__q">
                            <span><?= e($faq['question']) ?></span>
                            <i class="bi bi-chevron-down faq-item__chevron" aria-hidden="true"></i>
                        </summary>
                        <div class="faq-item__a"><?= nl2br(e($faq['answer'])) ?></div>
                    </details>
                    <?php endforeach; ?>
                </div>
                <?php endforeach; ?>

                <div class="faq-none" id="faq-noresult" style="display:none;">
                    <i class="bi bi-search" style="font-size:2rem; display:block; margin-bottom:10px;"></i>
                    Nenhuma pergunta encontrada para sua busca.
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="footer">
    <div class="footer__main container">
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
            <?php if (!empty($site['copyright'])): ?><span><?= e($site['copyright']) ?></span><?php endif; ?>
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

<script src="/assets/js/site.js"></script>
<script>
(function () {
    // Nav hamburger
    var btn = document.querySelector('.nav__hamburger');
    if (btn) {
        var navEl = document.querySelector('.nav');
        var drawer = document.createElement('div');
        drawer.className = 'nav__drawer';
        navEl.appendChild(drawer);
        function buildDrawer() {
            drawer.innerHTML = '';
            ['.nav__menu--left a', '.nav__menu--right a:not(#nav-ava-btn)'].forEach(function (sel) {
                document.querySelectorAll(sel).forEach(function (a) {
                    var c = a.cloneNode(true); c.style = ''; drawer.appendChild(c);
                });
            });
        }
        buildDrawer();
        btn.addEventListener('click', function () {
            var inner = document.querySelector('.nav__inner');
            var open = inner.classList.toggle('is-open');
            btn.setAttribute('aria-expanded', open);
            drawer.style.display = open ? 'flex' : 'none';
        });
    }

    // Category filter
    var catBtns = document.querySelectorAll('.faq-cat-btn');
    var groups  = document.querySelectorAll('.faq-group');
    catBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            catBtns.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            var cat = btn.getAttribute('data-cat');
            groups.forEach(function (g) {
                g.style.display = (!cat || g.getAttribute('data-cat') === cat) ? '' : 'none';
            });
            document.getElementById('faq-search').value = '';
            document.getElementById('faq-noresult').style.display = 'none';
        });
    });

    // Search filter
    var searchInput = document.getElementById('faq-search');
    var items       = document.querySelectorAll('.faq-item');
    var noResult    = document.getElementById('faq-noresult');

    searchInput.addEventListener('input', function () {
        var q = this.value.trim().toLowerCase();

        // Reset category filter
        catBtns.forEach(function (b) { b.classList.remove('is-active'); });
        catBtns[0] && catBtns[0].classList.add('is-active');
        groups.forEach(function (g) { g.style.display = ''; });

        var anyVisible = false;
        items.forEach(function (item) {
            var text = item.textContent.toLowerCase();
            var show = !q || text.includes(q);
            item.style.display = show ? '' : 'none';
            if (show) anyVisible = true;
        });

        // Hide empty groups
        groups.forEach(function (g) {
            var visible = Array.from(g.querySelectorAll('.faq-item')).some(function (i) { return i.style.display !== 'none'; });
            g.style.display = visible ? '' : 'none';
        });

        noResult.style.display = (!anyVisible && q) ? '' : 'none';
    });
})();
</script>
<?php if (is_file(DATA_PATH . '/custom-body.html')) echo file_get_contents(DATA_PATH . '/custom-body.html'); ?>
</body>
</html>

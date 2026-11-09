<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($nivelamento['hero_title'] ?? 'Cursos de Nivelamento') ?> | <?= e($site['site_name']) ?></title>
    <?php if ((new \App\Models\SiteImageModel())->exists('favicon')): ?><link rel="icon" href="/favicon.ico"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/site.css?v=8">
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
        'link'  => '<svg width="15" height="15" viewBox="0 0 24 24" fill="currentColor"><path d="M3.9 12c0-1.71 1.39-3.1 3.1-3.1h4V7H7c-2.76 0-5 2.24-5 5s2.24 5 5 5h4v-1.9H7c-1.71 0-3.1-1.39-3.1-3.1zM8 13h8v-2H8v2zm9-6h-4v1.9h4c1.71 0 3.1 1.39 3.1 3.1s-1.39 3.1-3.1 3.1h-4V17h4c2.76 0 5-2.24 5-5s-2.24-5-5-5z"/></svg>',
    ];
    function fmtDate(?string $d): string {
        if (!$d) return '';
        [$y, $m, $dia] = explode('-', $d);
        $meses = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
        return $dia . ' ' . $meses[(int)$m] . ' ' . $y;
    }
    function fmtDateParts(?string $d): array {
        if (!$d) return ['day' => '', 'mon' => '', 'yr' => ''];
        [$y, $m, $dia] = explode('-', $d);
        $meses = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
        return ['day' => $dia, 'mon' => $meses[(int)$m], 'yr' => $y];
    }
    $firstCover = '';
    foreach ($courses as $c) {
        if ($c['has_cover']) { $firstCover = '/nivelamento-image?id=' . $c['id'] . '&type=cover'; break; }
    }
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

<!-- ══════════════════════════ HERO ══════════════════════════ -->
<div class="nivel-hero">
    <div class="nivel-hero__bg" style="background-image:<?= $firstCover ? "url('{$firstCover}')" : 'none' ?>"></div>
    <div class="nivel-hero__overlay"></div>
    <div class="nivel-hero__body container">
        <p class="nivel-hero__label">UNIVAG EAD</p>
        <h1 class="nivel-hero__title"><?= e($nivelamento['hero_title'] ?? 'Cursos de Nivelamento') ?></h1>
        <p class="nivel-hero__sub"><?= nl2br(e($nivelamento['hero_subtitle'] ?? 'Fortaleça sua base acadêmica com cursos preparatórios de qualidade, instrutores especializados e certificação incluída.')) ?></p>
        <?php if (count($courses) > 1): ?>
        <div class="nivel-hero__tabs">
            <?php foreach ($courses as $i => $c): ?>
            <a class="nivel-hero__tab" href="#curso-<?= $c['id'] ?>"><?= e($c['title']) ?></a>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($courses)): ?>
<div style="text-align:center; padding:80px 24px; color:#9ca3af;">Nenhum curso disponível no momento.</div>
<?php else: ?>

<!-- ══════════════════ COURSE SECTIONS ══════════════════ -->
<?php foreach ($courses as $i => $c):
    $regStart   = fmtDate($c['registration_start'] ?? null);
    $regEnd     = fmtDate($c['registration_end'] ?? null);
    $classStart = fmtDate($c['classes_start'] ?? null);
    $enrollUrl  = trim($c['enrollment_url'] ?? '');
    $cid        = $c['id'];
?>
<section class="nivel-detail <?= $i % 2 === 1 ? 'nivel-detail--alt' : '' ?>" id="curso-<?= $cid ?>">
    <div class="container">

        <h2 class="nivel-course__title"><?= e($c['title']) ?></h2>

        <div class="nivel-detail__grid">

            <!-- ── Col 1: Certificado ── -->
            <div class="nivel-col-cert">
                <div class="nivel-tilt js-tilt"
                     data-tilt-max="8" data-tilt-perspective="1000"
                     data-tilt-glare="true" data-tilt-max-glare="0.18"
                     data-tilt-scale="1.02" data-tilt-speed="500">
                    <?php if ($c['has_certificate']): ?>
                    <img src="/nivelamento-image?id=<?= $cid ?>&type=certificate"
                         alt="Certificado – <?= e($c['title']) ?>" class="nivel-cert-img">
                    <?php else: ?>
                    <div class="nivel-cert-ph">
                        <i class="bi bi-award-fill"></i><span>Certificado</span>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="nivel-cert-card">
                    <div class="nivel-cert-card__icon">
                        <i class="bi bi-patch-check-fill"></i>
                    </div>
                    <div class="nivel-cert-card__body">
                        <span class="nivel-cert-card__label">Incluso no curso</span>
                        <span class="nivel-cert-card__title">Certificado de Conclusão</span>
                    </div>
                </div>
            </div>

            <!-- ── Col 2: Info ── -->
            <div class="nivel-col-info">

                <!-- Info boxes estilo calendário -->
                <div class="nivel-info-boxes">

                    <?php if (!empty($c['carga_horaria'])): ?>
                    <div class="nivel-info-box">
                        <div class="nivel-info-box__badge nivel-info-box__badge--blue">
                            <i class="bi bi-clock-fill nivel-info-box__badge-icon"></i>
                        </div>
                        <div class="nivel-info-box__content">
                            <span class="nivel-info-box__label">Carga Horária</span>
                            <span class="nivel-info-box__value"><?= e($c['carga_horaria']) ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($regStart || $regEnd):
                        $rsParts = fmtDateParts($c['registration_start'] ?? null);
                    ?>
                    <div class="nivel-info-box">
                        <div class="nivel-info-box__badge nivel-info-box__badge--pink">
                            <?php if ($rsParts['day']): ?>
                            <span class="nivel-info-box__badge-day"><?= $rsParts['day'] ?></span>
                            <span class="nivel-info-box__badge-mon"><?= $rsParts['mon'] ?></span>
                            <span class="nivel-info-box__badge-yr"><?= $rsParts['yr'] ?></span>
                            <?php else: ?>
                            <i class="bi bi-calendar-check-fill nivel-info-box__badge-icon"></i>
                            <?php endif; ?>
                        </div>
                        <div class="nivel-info-box__content">
                            <span class="nivel-info-box__label">Período de Inscrição</span>
                            <span class="nivel-info-box__value">
                                <?php if ($regStart && $regEnd): ?>
                                    <?= $regStart ?> <em>até</em> <?= $regEnd ?>
                                <?php elseif ($regStart): ?>
                                    A partir de <?= $regStart ?>
                                <?php else: ?>
                                    Até <?= $regEnd ?>
                                <?php endif; ?>
                            </span>
                        </div>
                    </div>
                    <?php endif; ?>

                    <?php if ($classStart):
                        $csParts = fmtDateParts($c['classes_start'] ?? null);
                    ?>
                    <div class="nivel-info-box">
                        <div class="nivel-info-box__badge nivel-info-box__badge--light-blue">
                            <span class="nivel-info-box__badge-day"><?= $csParts['day'] ?></span>
                            <span class="nivel-info-box__badge-mon"><?= $csParts['mon'] ?></span>
                            <span class="nivel-info-box__badge-yr"><?= $csParts['yr'] ?></span>
                        </div>
                        <div class="nivel-info-box__content">
                            <span class="nivel-info-box__label">Início das Aulas</span>
                            <span class="nivel-info-box__value"><?= $classStart ?></span>
                        </div>
                    </div>
                    <?php endif; ?>

                </div>


                <!-- Instrutor -->
                <div class="nivel-inst">
                    <?php if ($c['has_instructor']): ?>
                    <img src="/nivelamento-image?id=<?= $cid ?>&type=instructor"
                         alt="<?= e($c['instructor_name']) ?>" class="nivel-inst__photo">
                    <?php else: ?>
                    <div class="nivel-inst__avatar"><i class="bi bi-person-fill"></i></div>
                    <?php endif; ?>
                    <div class="nivel-inst__body">
                        <div class="nivel-inst__role">Instrutor(a)</div>
                        <div class="nivel-inst__name"><?= e($c['instructor_name'] ?: 'A definir') ?></div>
                        <?php if (!empty($c['instructor_email'])): ?>
                        <a href="mailto:<?= e($c['instructor_email']) ?>" class="nivel-inst__email">
                            <i class="bi bi-envelope-fill"></i><?= e($c['instructor_email']) ?>
                        </a>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- 3 botões na mesma linha -->
                <div class="nivel-btns">
                    <?php if ($c['has_edital']): ?>
                    <a href="/nivelamento-image?id=<?= $cid ?>&type=edital"
                       target="_blank" rel="noopener" class="nivel-btn nivel-btn--edital">
                        <i class="bi bi-file-earmark-pdf-fill"></i>
                        <span>Acessar Edital</span>
                    </a>
                    <?php else: ?>
                    <span class="nivel-btn nivel-btn--disabled">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <span>Edital em breve</span>
                    </span>
                    <?php endif; ?>

                    <?php if ($enrollUrl): ?>
                    <a href="<?= e($enrollUrl) ?>" target="_blank" rel="noopener"
                       class="nivel-btn nivel-btn--enroll">
                        <i class="bi bi-pencil-square"></i>
                        <span>Fazer Inscrição</span>
                    </a>
                    <?php else: ?>
                    <span class="nivel-btn nivel-btn--disabled">
                        <i class="bi bi-pencil-square"></i>
                        <span>Fazer Inscrição</span>
                    </span>
                    <?php endif; ?>

                    <?php if (!empty($c['ementa'])): ?>
                    <button type="button" class="nivel-btn nivel-btn--ementa"
                            id="btn-ementa-<?= $cid ?>"
                            onclick="toggleEmenta(<?= $cid ?>)">
                        <i class="bi bi-list-columns-reverse"></i>
                        <span>Conteúdo Programático</span>
                        <i class="bi bi-chevron-down nivel-btn__chev" id="chev-<?= $cid ?>"></i>
                    </button>
                    <?php endif; ?>
                </div>

            </div><!-- /col-info -->
        </div><!-- /grid -->

        <!-- Ementa colapsável -->
        <?php if (!empty($c['ementa'])): ?>
        <div class="nivel-ementa-wrap" id="ementa-<?= $cid ?>" style="display:none;">
            <p class="nivel-ementa-lbl">
                <i class="bi bi-list-columns-reverse"></i> Conteúdo Programático
            </p>
            <div class="nivel-ementa-body"><?= $c['ementa'] ?></div>
        </div>
        <?php endif; ?>

    </div>
</section>
<?php endforeach; ?>
<?php endif; ?>

</main>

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
<script src="https://cdn.jsdelivr.net/npm/vanilla-tilt@1.8.1/dist/vanilla-tilt.min.js"></script>
<script>
(function () {
    var btn = document.querySelector('.nav__hamburger');
    if (!btn) return;
    var navEl  = document.querySelector('.nav');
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
    btn.addEventListener('click', function () {
        var inner = document.querySelector('.nav__inner');
        var open  = inner.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open);
        if (open) { buildDrawer(); drawer.style.display = 'flex'; }
        else       { drawer.style.display = 'none'; drawer.innerHTML = ''; }
    });
})();

function toggleEmenta(id) {
    var wrap = document.getElementById('ementa-' + id);
    var btn  = document.getElementById('btn-ementa-' + id);
    var chev = document.getElementById('chev-' + id);
    if (!wrap) return;
    var isOpen = wrap.style.display !== 'none';
    if (isOpen) {
        wrap.classList.remove('nivel-ementa-wrap--in');
        setTimeout(function() { wrap.style.display = 'none'; }, 300);
    } else {
        wrap.style.display = 'block';
        requestAnimationFrame(function() { wrap.classList.add('nivel-ementa-wrap--in'); });
    }
    if (chev) chev.style.transform = isOpen ? '' : 'rotate(180deg)';
    if (btn)  btn.classList.toggle('is-active', !isOpen);
}

if (typeof VanillaTilt !== 'undefined') {
    VanillaTilt.init(document.querySelectorAll('.js-tilt'), {
        max:8, perspective:1000, glare:true, 'max-glare':0.18, scale:1.02, speed:500
    });
}
</script>
<?php if (is_file(DATA_PATH . '/custom-body.html')) echo file_get_contents(DATA_PATH . '/custom-body.html'); ?>
</body>
</html>

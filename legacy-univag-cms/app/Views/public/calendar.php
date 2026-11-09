<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Calendário Acadêmico | <?= e($site['site_name']) ?></title>
    <?php if ((new \App\Models\SiteImageModel())->exists('favicon')): ?><link rel="icon" href="/favicon.ico"><?php endif; ?>
    <link rel="stylesheet" href="/assets/css/site.css?v=2">
    <link rel="stylesheet" href="/custom-style">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if (is_file(DATA_PATH . '/custom-head.html')) echo file_get_contents(DATA_PATH . '/custom-head.html'); ?>
    <style>
    /* Tela: logo de print oculto */
    .cal-print-logo { display:none; }

    @media print {
        * { -webkit-print-color-adjust:exact !important; print-color-adjust:exact !important; }

        /* Ocultar tudo que não é o calendário */
        .topbar, .header, .nav, .cal-spotlight-section,
        .cal-toolbar, .cal-sidebar, footer, .wa-float,
        .cal-event__gcal { display:none !important; }

        body    { background:#fff !important; color:#111 !important; margin:0; }
        main    { padding:0 !important; }
        .section { padding:0 !important; }
        .container { max-width:100% !important; padding:0 20px !important; }
        .cal-layout { flex-direction:column !important; }
        #cal-main { width:100% !important; }

        /* Sem margens laterais — hero sangra até a borda */
        @page { margin:14mm 0 18mm; }
        body  { padding:0 !important; }

        /* Hero full-width */
        .calendar-hero {
            background:#0d0f5e !important;
            padding:32px 40px 28px !important;
            margin:0 !important;
            text-align:center;
        }
        /* Oculta título e subtítulo originais */
        .calendar-hero__title,
        .calendar-hero__sub { display:none !important; }

        /* Logo centralizado + ano abaixo */
        .cal-print-logo {
            display:flex !important;
            flex-direction:column;
            align-items:center;
            gap:0;
        }
        .cal-print-logo img         { height:52px; width:auto; margin-bottom:20px; }
        .cal-print-logo__text       { color:#fff; font-weight:900; font-size:20px; }
        .cal-print-logo__year {
            color:rgba(255,255,255,.95);
            font-size:20px;
            font-weight:800;
            letter-spacing:.22em;
            text-transform:uppercase;
            border-top:1px solid rgba(255,255,255,.25);
            margin-top:20px;
            padding-top:16px;
            width:100%;
            text-align:center;
        }

        /* Conteúdo com padding lateral */
        .section   { padding:0 !important; }
        .container { padding:0 40px !important; max-width:100% !important; }

        /* Espaço entre hero e primeiro mês */
        #cal-main { padding-top:20px !important; }

        /* Mês */
        .cal-month-label {
            background:#0d0f5e !important;
            color:#fff !important;
            padding:5px 12px !important;
            border-radius:6px !important;
            font-size:11px !important;
            margin:0 0 8px !important;
        }
        .cal-month-group {
            background:transparent !important;
            border-radius:0 !important;
            box-shadow:none !important;
            margin-bottom:16px !important;
            break-inside:avoid;
            page-break-inside:avoid;
        }

        /* Evento */
        .cal-event {
            padding:8px 10px !important;
            border-left-width:3px !important;
            break-inside:avoid;
            page-break-inside:avoid;
            box-shadow:none !important;
        }
        .cal-event__title { font-size:13px !important; }
        .cal-event__day   { font-size:20px !important; }
        .cal-event__mon   { font-size:10px !important; }
        .cal-event__cat   { font-size:10px !important; padding:2px 7px !important; }
        .cal-event__desc  { font-size:11px !important; }
    }
    </style>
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

    $ptMonths = ['','Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    $ptShort  = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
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
    <div class="calendar-hero">
        <div class="container">
            <!-- Logo + ano: visível só no print, dentro do hero escuro -->
            <div class="cal-print-logo">
                <?php $__hasPrintLogo = (new \App\Models\SiteImageModel())->exists('logo_footer'); ?>
                <?php if ($__hasPrintLogo): ?>
                    <img src="/site-image?key=logo_footer" alt="<?= e($site['site_name']) ?>">
                <?php else: ?>
                    <span class="cal-print-logo__text"><?= e($site['site_name']) ?></span>
                <?php endif; ?>
                <span class="cal-print-logo__year">Calendário Acadêmico <?= date('Y') ?></span>
            </div>
            <h1 class="calendar-hero__title">Calendário Acadêmico</h1>
            <p class="calendar-hero__sub">Acompanhe as datas importantes do seu semestre</p>
        </div>
    </div>

    <?php
    /* ── Spotlight: flatten + find nearest event ──────────────────── */
    $__spotEvts  = [];
    foreach ($grouped as $__mev) {
        foreach ($__mev as $__ev) {
            $__cat = $categories[$__ev['category']] ?? $categories['other'] ?? ['label'=>'Outros','color'=>'#6b7280'];
            $__ts  = strtotime($__ev['date_start']);
            $__gcEnd = (!empty($__ev['date_end']) && $__ev['date_end'] !== $__ev['date_start'])
                       ? $__ev['date_end'] : $__ev['date_start'];
            $__spotEvts[] = [
                'title' => $__ev['title'],
                'ts'    => $__ts,
                'start' => $__ev['date_start'],
                'end'   => $__ev['date_end'] ?? $__ev['date_start'],
                'cat'   => $__cat['label'],
                'color' => $__cat['color'],
                'desc'  => $__ev['description'] ?? '',
                'gcal'  => 'https://calendar.google.com/calendar/render?' . http_build_query([
                    'action'  => 'TEMPLATE',
                    'text'    => $__ev['title'],
                    'dates'   => date('Ymd', $__ts) . '/' . date('Ymd', strtotime($__gcEnd . ' +1 day')),
                    'details' => $__ev['description'] ?? '',
                ]),
            ];
        }
    }
    $__today    = strtotime(date('Y-m-d'));
    $__spotFocus = 0;
    foreach ($__spotEvts as $__idx => $__ev2) {
        if ($__ev2['ts'] >= $__today) { $__spotFocus = $__idx; break; }
        $__spotFocus = $__idx;
    }
    ?>

    <!-- ── Spotlight Carousel ──────────────────────────────────── -->
    <?php if (!empty($__spotEvts)): ?>
    <section class="cal-spotlight-section">
        <div class="container">
            <div class="cal-spot">
                <p class="cal-spot__label">
                    <i class="bi bi-calendar-event-fill"></i>
                    Calendário Acadêmico EAD — evento em destaque
                </p>
                <button class="cal-spot__arrow" id="calPrev" aria-label="Evento anterior">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 15 12 9 6 15"/></svg>
                </button>
                <div class="cal-spot__track" id="calTrack"></div>
                <button class="cal-spot__arrow" id="calNext" aria-label="Próximo evento">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <p class="cal-spot__counter" id="calCounter"></p>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="section" style="padding-top:48px; padding-bottom:72px;">
        <div class="container">
            <!-- Toolbar: category filter + PDF download -->
            <div class="cal-toolbar">
                <div class="cal-filter" id="cal-filter">
                    <button type="button" class="cal-filter-btn is-active" data-cat="">Todos</button>
                    <?php foreach ($categories as $key => $cat): ?>
                    <button type="button" class="cal-filter-btn" data-cat="<?= e($key) ?>">
                        <span class="cal-dot" style="background:<?= e($cat['color']) ?>;"></span>
                        <?= e($cat['label']) ?>
                    </button>
                    <?php endforeach; ?>
                </div>
                <button type="button" class="cal-pdf-btn" onclick="window.print()">
                    <i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626;"></i>
                    Baixar Calendário PDF
                </button>
            </div>

            <!-- Layout: main list + sidebar upcoming -->
            <div style="display:flex; gap:32px; align-items:flex-start;" class="cal-layout">
                <!-- Main events list -->
                <div style="flex:1; min-width:0;" id="cal-main">
                    <?php if (empty($grouped)): ?>
                    <div class="cal-empty">
                        <i class="bi bi-calendar3" style="font-size:2.4rem; display:block; margin-bottom:12px;"></i>
                        Nenhum evento cadastrado no momento.
                    </div>
                    <?php endif; ?>

                    <?php foreach ($grouped as $monthKey => $monthEvents): ?>
                    <?php
                        [$yr, $mo] = explode('-', $monthKey);
                        $monthLabel = ($ptMonths[(int)$mo] ?? '') . ' ' . $yr;
                    ?>
                    <div class="cal-month-group" data-month="<?= e($monthKey) ?>">
                        <h2 class="cal-month-label"><?= e($monthLabel) ?></h2>

                        <?php foreach ($monthEvents as $ev):
                            $cat = $categories[$ev['category']] ?? $categories['other'] ?? ['label'=>'Outros','color'=>'#6b7280'];
                            $ts  = strtotime($ev['date_start']);
                            $day = date('d', $ts);
                            $mon = $ptShort[(int)date('m', $ts)] ?? '';
                            $gcEndRaw = (!empty($ev['date_end']) && $ev['date_end'] !== $ev['date_start'])
                                ? $ev['date_end'] : $ev['date_start'];
                            $gcUrl = 'https://calendar.google.com/calendar/render?' . http_build_query([
                                'action'  => 'TEMPLATE',
                                'text'    => $ev['title'],
                                'dates'   => date('Ymd', $ts) . '/' . date('Ymd', strtotime($gcEndRaw . ' +1 day')),
                                'details' => $ev['description'] ?? '',
                            ]);
                        ?>
                        <div class="cal-event" data-cat="<?= e($ev['category']) ?>"
                             style="border-left-color:<?= e($cat['color']) ?>;">
                            <div class="cal-event__date" style="color:<?= e($cat['color']) ?>;">
                                <span class="cal-event__day"><?= $day ?></span>
                                <span class="cal-event__mon"><?= $mon ?></span>
                            </div>
                            <div class="cal-event__body">
                                <h3 class="cal-event__title"><?= e($ev['title']) ?></h3>
                                <div class="cal-event__meta">
                                    <span class="cal-event__cat"
                                          style="background:<?= e($cat['color']) ?>22; color:<?= e($cat['color']) ?>;">
                                        <?= e($cat['label']) ?>
                                    </span>
                                    <?php if (!empty($ev['date_end']) && $ev['date_end'] !== $ev['date_start']): ?>
                                    <span class="cal-event__range">
                                        até <?= date('d/m/Y', strtotime($ev['date_end'])) ?>
                                    </span>
                                    <?php endif; ?>
                                </div>
                                <?php if (!empty($ev['description'])): ?>
                                <p class="cal-event__desc"><?= e($ev['description']) ?></p>
                                <?php endif; ?>
                            </div>
                            <a class="cal-event__gcal" href="<?= e($gcUrl) ?>" target="_blank" rel="noopener"
                               title="Adicionar ao Google Agenda">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                    <rect x="3" y="4" width="18" height="18" rx="2" stroke="#1a73e8" stroke-width="2"/>
                                    <line x1="3" y1="9" x2="21" y2="9" stroke="#1a73e8" stroke-width="2"/>
                                    <line x1="8" y1="2" x2="8" y2="6" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                    <line x1="16" y1="2" x2="16" y2="6" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                    <line x1="12" y1="13" x2="12" y2="17" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                    <line x1="10" y1="15" x2="14" y2="15" stroke="#1a73e8" stroke-width="2" stroke-linecap="round"/>
                                </svg>
                                Google Agenda
                            </a>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <?php endforeach; ?>
                </div>

                <!-- Sidebar: upcoming events -->
                <?php if (!empty($upcoming)): ?>
                <aside style="width:260px; flex-shrink:0; position:sticky; top:24px;" class="cal-sidebar">
                    <div class="cal-upcoming">
                        <p class="cal-upcoming__title">
                            <i class="bi bi-alarm-fill" style="margin-right:6px;"></i>
                            Próximos eventos
                        </p>
                        <?php foreach ($upcoming as $ev):
                            $cat = $categories[$ev['category']] ?? $categories['other'] ?? ['label'=>'Outros','color'=>'#6b7280'];
                        ?>
                        <div class="cal-upcoming-item">
                            <span class="cal-upcoming-item__dot" style="background:<?= e($cat['color']) ?>;"></span>
                            <span class="cal-upcoming-item__title"><?= e($ev['title']) ?></span>
                            <span class="cal-upcoming-item__date"><?= date('d/m', strtotime($ev['date_start'])) ?></span>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </aside>
                <?php endif; ?>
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
    var filterBtns = document.querySelectorAll('.cal-filter-btn');
    var events     = document.querySelectorAll('.cal-event');
    var groups     = document.querySelectorAll('.cal-month-group');

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            var cat = btn.getAttribute('data-cat');

            events.forEach(function (ev) {
                ev.style.display = (!cat || ev.getAttribute('data-cat') === cat) ? '' : 'none';
            });

            // Hide empty month groups
            groups.forEach(function (g) {
                var visible = Array.from(g.querySelectorAll('.cal-event')).some(function (e) { return e.style.display !== 'none'; });
                g.style.display = visible ? '' : 'none';
            });
        });
    });
})();
</script>

<?php if (!empty($__spotEvts)): ?>
<script>
(function () {
    /* ── Data ────────────────────────────────────────────────── */
    var EVTS  = <?= json_encode(array_values($__spotEvts), JSON_HEX_TAG | JSON_HEX_AMP) ?>;
    var focus = <?= (int) $__spotFocus ?>;
    var total = EVTS.length;

    /* ── Slot config: [dist0, dist1, dist2] ─────────────────── */
    var Y_OFF  = [0, 118, 210];        /* px offset from center  */
    var SCALES = [1, 0.74, 0.56];
    var OPACS  = [1, 0.42, 0.18];
    var BLURS  = [0, 4,    8   ];

    /* ── DOM refs ───────────────────────────────────────────── */
    var track   = document.getElementById('calTrack');
    var prevBtn = document.getElementById('calPrev');
    var nextBtn = document.getElementById('calNext');
    var counter = document.getElementById('calCounter');
    if (!track) return;

    var MONTHS = ['Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];

    function hexAlpha(color, pct) {
        /* append 2-digit hex alpha to a #rrggbb color */
        var a = Math.round(pct * 255).toString(16).padStart(2, '0');
        return color + a;
    }

    function fmtDate(str) {
        /* 'YYYY-MM-DD' → {day, mon, yr} */
        var p = str.split('-');
        return { day: p[2], mon: MONTHS[+p[1] - 1], yr: p[0] };
    }

    function fmtEndLabel(ev) {
        if (!ev.end || ev.end === ev.start) return '';
        var p = ev.end.split('-');
        return 'até ' + p[2] + '/' + p[1] + '/' + p[0];
    }

    /* ── Build item HTML ────────────────────────────────────── */
    function makeItem(idx) {
        var ev  = EVTS[idx];
        var d   = fmtDate(ev.start);
        var end = fmtEndLabel(ev);
        var bg  = hexAlpha(ev.color, 0.13);

        var el = document.createElement('div');
        el.className = 'cal-spot__item';

        el.innerHTML =
            '<div class="cal-spot__card" style="--cc:' + ev.color + ';--cc-bg:' + bg + '">' +
              '<div class="cal-spot__badge">' +
                '<span class="cal-spot__badge-day">' + d.day + '</span>' +
                '<span class="cal-spot__badge-mon">' + d.mon + '</span>' +
                '<span class="cal-spot__badge-yr">'  + d.yr  + '</span>' +
              '</div>' +
              '<div class="cal-spot__info">' +
                '<span class="cal-spot__tag">' + ev.cat + '</span>' +
                '<h3 class="cal-spot__title">' + ev.title + '</h3>' +
                (ev.desc ? '<p class="cal-spot__desc">' + ev.desc + '</p>' : '') +
                '<div class="cal-spot__foot">' +
                  (end ? '<span class="cal-spot__range">' + end + '</span>' : '<span></span>') +
                  '<a class="cal-spot__gcal-link" href="' + ev.gcal + '" target="_blank" rel="noopener">' +
                    '<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="8" y1="2" x2="8" y2="6" stroke-linecap="round"/><line x1="16" y1="2" x2="16" y2="6" stroke-linecap="round"/></svg>' +
                    'Google Agenda' +
                  '</a>' +
                '</div>' +
              '</div>' +
            '</div>';

        return el;
    }

    /* ── Apply position styles ──────────────────────────────── */
    function applyPos(el, dist) {
        var ad = Math.abs(dist);
        var hidden = ad > 2;
        var y = hidden ? Y_OFF[2] * 1.6 * Math.sign(dist || 1)
                       : Y_OFF[ad] * Math.sign(dist);
        var s = hidden ? 0.38 : SCALES[ad];
        var o = hidden ? 0    : OPACS[ad];
        var b = hidden ? 0    : BLURS[ad];

        el.style.transform  = 'translateY(calc(-50% + ' + y + 'px)) scale(' + s + ')';
        el.style.opacity    = o;
        el.style.filter     = b > 0 ? 'blur(' + b + 'px)' : '';
        el.style.zIndex     = hidden ? '0' : String(10 - ad);
        el.style.pointerEvents = hidden ? 'none' : (ad === 0 ? 'auto' : 'none');
        el.setAttribute('data-active', ad === 0 ? '1' : '0');
        el.setAttribute('aria-hidden',  ad === 0 ? 'false' : 'true');
    }

    /* ── Render all items ───────────────────────────────────── */
    var items = [];
    EVTS.forEach(function (_, idx) {
        var el = makeItem(idx);
        track.appendChild(el);
        items.push(el);
    });

    function render(animate) {
        if (!animate) {
            /* disable transitions for initial paint */
            items.forEach(function (el) { el.style.transition = 'none'; });
        }
        items.forEach(function (el, idx) { applyPos(el, idx - focus); });
        if (!animate) {
            /* re-enable after paint */
            requestAnimationFrame(function () {
                requestAnimationFrame(function () {
                    items.forEach(function (el) { el.style.transition = ''; });
                });
            });
        }
        counter.textContent = 'Evento ' + (focus + 1) + ' de ' + total;
        prevBtn.disabled = focus <= 0;
        nextBtn.disabled = focus >= total - 1;
    }

    /* ── Navigation ─────────────────────────────────────────── */
    prevBtn.addEventListener('click', function () {
        if (focus > 0) { focus--; render(true); }
    });
    nextBtn.addEventListener('click', function () {
        if (focus < total - 1) { focus++; render(true); }
    });

    /* click on a visible non-center item to jump to it */
    track.addEventListener('click', function (e) {
        var item = e.target.closest('.cal-spot__item');
        if (!item || item.getAttribute('data-active') === '1') return;
        var idx = items.indexOf(item);
        if (idx !== -1) { focus = idx; render(true); }
    });

    /* keyboard */
    document.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowUp'   && focus > 0)           { focus--; render(true); e.preventDefault(); }
        if (e.key === 'ArrowDown' && focus < total - 1)   { focus++; render(true); e.preventDefault(); }
    });

    /* touch/swipe */
    var touchY = null;
    track.addEventListener('touchstart', function (e) { touchY = e.touches[0].clientY; }, { passive: true });
    track.addEventListener('touchend', function (e) {
        if (touchY === null) return;
        var dy = touchY - e.changedTouches[0].clientY;
        if (Math.abs(dy) > 40) {
            if (dy > 0 && focus < total - 1) { focus++; render(true); }
            if (dy < 0 && focus > 0)         { focus--; render(true); }
        }
        touchY = null;
    }, { passive: true });

    /* initial paint (no animation) */
    render(false);
})();
</script>
<?php endif; ?>

<?php if (is_file(DATA_PATH . '/custom-body.html')) echo file_get_contents(DATA_PATH . '/custom-body.html'); ?>
</body>
</html>

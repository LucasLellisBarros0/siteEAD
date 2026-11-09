<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Atendimento | <?= e($site['site_name']) ?></title>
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
    <!-- Hero -->
    <div class="contact-hero">
        <div class="container">
            <h1 class="contact-hero__title">Atendimento</h1>
            <p class="contact-hero__sub">Escolha o canal de atendimento mais próximo de você</p>
        </div>
    </div>

    <!-- Cards + Detail -->
    <section class="section" style="padding-top:56px; padding-bottom:60px;">
        <div class="container">
            <?php if (!empty($contactCards)): ?>
            <div class="contact-grid">
                <?php foreach ($contactCards as $card):
                    $hasImg = !empty($card['image_mime']);
                ?>
                <div class="contact-card" data-id="<?= (int)$card['id'] ?>"
                     data-show-tutors="<?= !empty($card['show_tutors']) ? '1' : '0' ?>"
                     onclick="openContactDetail(<?= (int)$card['id'] ?>)">
                    <?php if ($hasImg): ?>
                        <img src="/contact-image?id=<?= (int)$card['id'] ?>"
                             alt="<?= e($card['title']) ?>" class="contact-card__bg">
                    <?php else: ?>
                        <div class="contact-card__bg contact-card__bg--placeholder"></div>
                    <?php endif; ?>
                    <div class="contact-card__overlay"></div>
                    <div class="contact-card__body">
                        <span class="contact-card__title"><?= e($card['title']) ?></span>
                        <span class="contact-card__cta">Ver detalhes <i class="bi bi-arrow-right"></i></span>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <!-- Detail panels (one per card, shown on click) -->
            <div id="contact-detail-wrap">
                <?php foreach ($contactCards as $card):
                    $cardPhones    = $card['phones']    ?? [];
                    $cardWhatsapps = $card['whatsapps'] ?? [];
                    $cardEmails    = $card['emails']    ?? [];
                    $hasLocalImg   = !empty($card['local_image_mime']);
                    $hasMaps       = !empty($card['maps_embed']);
                    $colClass      = $hasLocalImg && $hasMaps ? 'contact-detail__cols-3'
                                   : ($hasLocalImg || $hasMaps ? 'contact-detail__cols-2' : '');
                    $__ic          = $card['icon_config'] ?? [];
                    $__icHourIcon  = $__ic['hours']['icon']    ?? 'bi-clock-fill';
                    $__icHourColor = $__ic['hours']['color']   ?? '#6366f1';
                    $__icPhIcon    = $__ic['phone']['icon']    ?? 'bi-telephone-fill';
                    $__icPhColor   = $__ic['phone']['color']   ?? '#1d23b8';
                    $__icWaIcon    = $__ic['whatsapp']['icon'] ?? 'bi-whatsapp';
                    $__icWaColor   = $__ic['whatsapp']['color'] ?? '#25d366';
                    $__icEmIcon    = $__ic['email']['icon']    ?? 'bi-envelope-fill';
                    $__icEmColor   = $__ic['email']['color']   ?? '#fd429f';
                    $__icAdIcon    = $__ic['address']['icon']  ?? 'bi-geo-alt-fill';
                    $__icAdColor   = $__ic['address']['color'] ?? '#ef4444';
                ?>
                <div class="contact-detail" id="contact-detail-<?= (int)$card['id'] ?>">
                    <div class="contact-detail__header">
                        <div class="contact-detail__header-left">
                            <div class="contact-detail__header-icon"><i class="bi bi-building"></i></div>
                            <div>
                                <div class="contact-detail__name"><?= e($card['title']) ?></div>
                                <div class="contact-detail__name-sub">Informações de Atendimento</div>
                            </div>
                        </div>
                        <button type="button" class="contact-detail__close"
                                onclick="closeContactDetail(event)" aria-label="Fechar">
                            <i class="bi bi-x-lg"></i>
                        </button>
                    </div>
                    <div class="contact-detail__grid <?= $colClass ?>">

                        <!-- Col 1: Info -->
                        <div class="contact-detail__info">

                            <?php if (!empty($card['hours'])): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon" style="background:<?= e($__icHourColor) ?>;"><i class="bi <?= e($__icHourIcon) ?>"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">Horário de Atendimento</span>
                                    <span class="tutor-card__info-value"><?= nl2html($card['hours']) ?></span>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($cardPhones)): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon" style="background:<?= e($__icPhColor) ?>;"><i class="bi <?= e($__icPhIcon) ?>"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">Telefone<?= count($cardPhones) > 1 ? 's' : '' ?></span>
                                    <?php foreach ($cardPhones as $ph): ?>
                                    <a href="tel:+<?= preg_replace('/\D/', '', $ph) ?>" class="tutor-card__info-value"><?= e($ph) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($cardWhatsapps)): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon" style="background:<?= e($__icWaColor) ?>;"><i class="bi <?= e($__icWaIcon) ?>"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">WhatsApp<?= count($cardWhatsapps) > 1 ? 's' : '' ?></span>
                                    <?php foreach ($cardWhatsapps as $wa): ?>
                                    <a href="https://wa.me/<?= preg_replace('/\D/', '', $wa) ?>" target="_blank" rel="noopener" class="tutor-card__info-value" style="color:#15803d;"><?= e($wa) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($cardEmails)): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon" style="background:<?= e($__icEmColor) ?>;"><i class="bi <?= e($__icEmIcon) ?>"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">E-mail<?= count($cardEmails) > 1 ? 's' : '' ?></span>
                                    <?php foreach ($cardEmails as $em): ?>
                                    <a href="mailto:<?= e($em) ?>" class="tutor-card__info-value"><?= e($em) ?></a>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                            <?php endif; ?>

                            <?php if (!empty($card['address'])): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon" style="background:<?= e($__icAdColor) ?>;"><i class="bi <?= e($__icAdIcon) ?>"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">Localização</span>
                                    <span class="tutor-card__info-value"><?= nl2html($card['address']) ?></span>
                                </div>
                            </div>
                            <?php endif; ?>

                        </div>

                        <!-- Col 2: Local photo -->
                        <?php if ($hasLocalImg): ?>
                        <div class="contact-detail__photo">
                            <img src="/contact-image?type=local&id=<?= (int)$card['id'] ?>"
                                 alt="<?= e($card['title']) ?>">
                        </div>
                        <?php endif; ?>

                        <!-- Col 3: Google Maps -->
                        <?php if ($hasMaps): ?>
                        <div class="contact-detail__map">
                            <iframe src="<?= e($card['maps_embed']) ?>"
                                    loading="lazy" allowfullscreen
                                    referrerpolicy="no-referrer-when-downgrade"></iframe>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Seção de Tutoria -->
    <?php
        $tutoriaEnabled = ($site['tutoria_enabled'] ?? '0') === '1';
        $tutoriaLabel   = $site['tutoria_button_label'] ?? 'Tutoria';
        $__allTags = [];
        if ($tutoriaEnabled && !empty($tutors)) {
            foreach ($tutors as $t) {
                foreach (array_merge(
                    json_decode($t['courses']    ?? '[]', true) ?: [],
                    json_decode($t['modalities'] ?? '[]', true) ?: []
                ) as $tag) {
                    $__allTags[$tag] = $tag;
                }
            }
        }
    ?>
    <?php if ($tutoriaEnabled && !empty($tutors)): ?>
    <section class="section" id="tutoria" style="display:none;padding-top:64px;padding-bottom:80px;">
        <div class="container">
            <h2 class="section__title" style="font-size:clamp(1.8rem,4vw,3rem);margin-bottom:8px;">
                <?= e($tutoriaLabel) ?>
            </h2>
            <p style="text-align:center;color:#6b7280;margin:0 0 36px;">Encontre seu tutor e tire suas dúvidas</p>

            <?php if (count($__allTags) > 1): ?>
            <div class="tutor-filters" id="tutor-filters">
                <button class="tutor-filter is-active" data-filter="all">Todos</button>
                <?php foreach ($__allTags as $tag): ?>
                <button class="tutor-filter" data-filter="<?= e($tag) ?>"><?= e($tag) ?></button>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="tutor-grid" id="tutor-grid">
                <?php foreach ($tutors as $t):
                    $tCourses = json_decode($t['courses']    ?? '[]', true) ?: [];
                    $tMods    = json_decode($t['modalities'] ?? '[]', true) ?: [];
                    $allTags  = array_merge($tCourses, $tMods);
                    $tagAttr  = e(implode('|', $allTags));
                    $hasPhoto = !empty($t['photo_mime']);
                    $initials = strtoupper(mb_substr((string)$t['name'], 0, 2));
                ?>
                <div class="tutor-card" data-tags="<?= $tagAttr ?>">

                    <!-- Foto circular -->
                    <div class="tutor-card__photo">
                        <?php if ($hasPhoto): ?>
                            <img src="/tutor-photo?id=<?= (int)$t['id'] ?>" alt="<?= e($t['name']) ?>">
                        <?php else: ?>
                            <span><?= $initials ?></span>
                        <?php endif; ?>
                    </div>

                    <!-- Corpo -->
                    <div class="tutor-card__body">

                        <!-- Nome -->
                        <div class="tutor-card__info tutor-card__info--name">
                            <strong class="tutor-card__name"><?= e($t['name']) ?></strong>
                        </div>

                        <!-- Horário + E-mail -->
                        <div class="tutor-card__infos">
                            <?php if (!empty($t['schedule'])): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon"><i class="bi bi-clock-fill"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">Horário de Tutoria</span>
                                    <span class="tutor-card__info-value"><?= e($t['schedule']) ?></span>
                                </div>
                            </div>
                            <?php endif; ?>
                            <?php if (!empty($t['email'])): ?>
                            <div class="tutor-card__info">
                                <div class="tutor-card__info-icon" style="background:#fd429f;"><i class="bi bi-envelope-fill"></i></div>
                                <div class="tutor-card__info-text">
                                    <span class="tutor-card__info-label">E-mail</span>
                                    <a href="mailto:<?= e($t['email']) ?>" class="tutor-card__info-value"><?= e($t['email']) ?></a>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>

                        <!-- Tags -->
                        <?php if (!empty($allTags)): ?>
                        <div class="tutor-card__info tutor-card__info--tags">
                            <div class="tutor-card__info-icon" style="background:#7c3aed;"><i class="bi bi-tag-fill"></i></div>
                            <div class="tutor-card__tags">
                                <?php foreach ($tCourses as $tag): ?><span class="tutor-card__tag tutor-card__tag--course"><?= e($tag) ?></span><?php endforeach; ?>
                                <?php foreach ($tMods    as $tag): ?><span class="tutor-card__tag tutor-card__tag--mod"><?= e($tag) ?></span><?php endforeach; ?>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- AVA -->
                        <?php if (!empty($t['ava_chat_url'])): ?>
                        <div class="tutor-card__info tutor-card__info--ava">
                            <a href="<?= e($t['ava_chat_url']) ?>" target="_blank" rel="noopener" class="tutor-card__ava-btn">
                                <i class="bi bi-chat-dots-fill"></i> Chat AVA
                            </a>
                        </div>
                        <?php endif; ?>

                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <script>
    (function(){
        var filters = document.querySelectorAll('.tutor-filter');
        var cards   = document.querySelectorAll('.tutor-card');
        filters.forEach(function(btn){
            btn.addEventListener('click', function(){
                filters.forEach(function(b){ b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                var f = btn.dataset.filter;
                cards.forEach(function(card){
                    if (f === 'all') { card.style.display = ''; return; }
                    var tags = (card.dataset.tags || '').split('|');
                    card.style.display = tags.indexOf(f) !== -1 ? '' : 'none';
                });
            });
        });
    })();
    </script>
    <?php endif; ?>

    <!-- Formulário de contato -->
    <?php $cf = $site['contact_form'] ?? []; if (!empty($cf['enabled'])): ?>
    <section class="section section--soft" style="padding-top:64px; padding-bottom:80px;">
        <div class="container">
            <div class="contact-form-wrap">

                <div class="contact-form-head">
                    <h2 class="section__title" style="font-size:clamp(1.8rem,4vw,3rem); margin-bottom:8px;">
                        <?= e($cf['title'] ?? 'Envie uma mensagem') ?>
                    </h2>
                    <?php if (!empty($cf['subtitle'])): ?>
                    <p style="text-align:center; opacity:.65; margin:0 0 32px;"><?= e($cf['subtitle']) ?></p>
                    <?php else: ?>
                    <div style="margin-bottom:32px;"></div>
                    <?php endif; ?>
                </div>

                <?php if (!empty($sent)): ?>
                <div class="contact-alert contact-alert--success">
                    <i class="bi bi-check-circle-fill"></i>
                    Mensagem enviada com sucesso! Em breve entraremos em contato.
                </div>
                <?php elseif (!empty($formError)): ?>
                <div class="contact-alert contact-alert--error">
                    <i class="bi bi-exclamation-circle-fill"></i>
                    <?= e($formError) ?>
                </div>
                <?php endif; ?>

                <form method="post" class="contact-form" novalidate>
                    <input type="hidden" name="action" value="submit_form">
                    <div class="contact-form__row">
                        <div class="contact-form__field">
                            <label>Nome <span class="contact-form__req">*</span></label>
                            <input type="text" name="nome" value="<?= e($formData['nome'] ?? '') ?>"
                                   placeholder="Seu nome" required>
                        </div>
                        <div class="contact-form__field">
                            <label>Sobrenome</label>
                            <input type="text" name="sobrenome" value="<?= e($formData['sobrenome'] ?? '') ?>"
                                   placeholder="Seu sobrenome">
                        </div>
                    </div>
                    <div class="contact-form__row">
                        <div class="contact-form__field">
                            <label>E-mail <span class="contact-form__req">*</span></label>
                            <input type="email" name="email" value="<?= e($formData['email'] ?? '') ?>"
                                   placeholder="seu@email.com" required>
                        </div>
                        <div class="contact-form__field">
                            <label>Matrícula</label>
                            <input type="text" name="matricula" value="<?= e($formData['matricula'] ?? '') ?>"
                                   placeholder="Número de matrícula">
                        </div>
                    </div>
                    <div class="contact-form__field">
                        <label>Assunto <span class="contact-form__req">*</span></label>
                        <input type="text" name="assunto" value="<?= e($formData['assunto'] ?? '') ?>"
                               placeholder="Assunto da mensagem" required>
                    </div>
                    <div class="contact-form__field">
                        <label>Mensagem <span class="contact-form__req">*</span></label>
                        <textarea name="mensagem" rows="5" placeholder="Escreva sua mensagem aqui…" required><?= e($formData['mensagem'] ?? '') ?></textarea>
                    </div>
                    <button type="submit" class="contact-form__btn">
                        <i class="bi bi-send-fill"></i> Enviar
                    </button>
                </form>

            </div>
        </div>
    </section>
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
    buildDrawer();
    btn.addEventListener('click', function () {
        var inner = document.querySelector('.nav__inner');
        var open  = inner.classList.toggle('is-open');
        btn.setAttribute('aria-expanded', open);
        drawer.style.display = open ? 'flex' : 'none';
    });
})();

function openContactDetail(id) {
    var wrap    = document.getElementById('contact-detail-wrap');
    var target  = document.getElementById('contact-detail-' + id);
    var card    = document.querySelector('.contact-card[data-id="' + id + '"]');
    var wasOpen = target && target.classList.contains('is-open');
    var wasTutor = card && card.classList.contains('is-selected') && card.dataset.showTutors === '1';
    var tutoria = document.getElementById('tutoria');
    var isTutor = card && card.dataset.showTutors === '1';

    wrap.querySelectorAll('.contact-detail').forEach(function (el) { el.classList.remove('is-open'); });
    document.querySelectorAll('.contact-card').forEach(function (c) { c.classList.remove('is-selected'); });
    if (tutoria) tutoria.style.display = 'none';

    var isToggleClose = isTutor ? wasTutor : wasOpen;
    if (!isToggleClose) {
        card.classList.add('is-selected');
        if (isTutor) {
            if (tutoria) {
                tutoria.style.display = '';
                requestAnimationFrame(function () {
                    requestAnimationFrame(function () {
                        var top = tutoria.getBoundingClientRect().top + window.pageYOffset - 24;
                        window.scrollTo({ top: top, behavior: 'smooth' });
                    });
                });
            }
        } else {
            target.classList.add('is-open');
            setTimeout(function () { target.scrollIntoView({ behavior: 'smooth', block: 'nearest' }); }, 60);
        }
    }
}

function closeContactDetail(e) {
    e.stopPropagation();
    document.querySelectorAll('.contact-detail').forEach(function (el) { el.classList.remove('is-open'); });
    document.querySelectorAll('.contact-card').forEach(function (c) { c.classList.remove('is-selected'); });
    var tutoria = document.getElementById('tutoria');
    if (tutoria) tutoria.style.display = 'none';
}
</script>
<?php if (is_file(DATA_PATH . '/custom-body.html')) echo file_get_contents(DATA_PATH . '/custom-body.html'); ?>
</body>
</html>

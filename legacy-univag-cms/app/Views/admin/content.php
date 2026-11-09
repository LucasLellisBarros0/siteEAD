<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title">Conteúdo do Website</h1>
<form method="post" enctype="multipart/form-data" id="content-form">

    <!-- ── Configurações gerais / Logos e Favicon ───────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Configurações gerais</h2>
            <p style="margin:4px 0 0; font-size:.88rem; opacity:.65;">Upload dos logos substitui o texto no header e footer. Use SVG ou PNG com fundo transparente.</p>
        </div>
        <?php $siteImg = new \App\Models\SiteImageModel(); $hasFavicon = $siteImg->exists('favicon'); ?>
        <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:24px; align-items:flex-end;">
            <!-- Nome do Site -->
            <div>
                <div class="admin-infield">
                    <label>Nome do Site</label>
                    <input type="text" name="site_name" value="<?= e($content['site']['site_name']) ?>" placeholder="Ex: UNIVAG EAD">
                </div>
            </div>
            <!-- Logo Header -->
            <div style="display:flex; flex-direction:column; gap:4px;">
                <span style="font-size:.75rem; font-weight:600; color:#6b7280; white-space:nowrap;">Logo Header <small style="font-weight:400;opacity:.7;">(fundo escuro)</small></span>
                <label style="display:flex; align-items:center; justify-content:center; background:#0d1266; border-radius:10px; width:100%; height:52px; cursor:pointer; overflow:hidden;" title="Clique para alterar">
                    <?php if ($siteImg->exists('logo_nav')): ?>
                        <img src="/site-image?key=logo_nav" alt="logo header" style="max-width:100%; max-height:100%; object-fit:contain; padding:6px;">
                    <?php else: ?>
                        <i class="bi bi-image" style="color:rgba(255,255,255,.4); font-size:1.4rem;"></i>
                    <?php endif; ?>
                    <input type="file" name="logo_nav" accept="image/svg+xml,image/png,image/webp,image/jpeg" style="display:none;">
                </label>
            </div>
            <!-- Logo Footer -->
            <div style="display:flex; flex-direction:column; gap:4px;">
                <span style="font-size:.75rem; font-weight:600; color:#6b7280; white-space:nowrap;">Logo Footer <small style="font-weight:400;opacity:.7;">(fundo escuro)</small></span>
                <label style="display:flex; align-items:center; justify-content:center; background:#0d1266; border-radius:10px; width:100%; height:52px; cursor:pointer; overflow:hidden;" title="Clique para alterar">
                    <?php if ($siteImg->exists('logo_footer')): ?>
                        <img src="/site-image?key=logo_footer" alt="logo footer" style="max-width:100%; max-height:100%; object-fit:contain; padding:6px;">
                    <?php else: ?>
                        <i class="bi bi-image" style="color:rgba(255,255,255,.4); font-size:1.4rem;"></i>
                    <?php endif; ?>
                    <input type="file" name="logo_footer" accept="image/svg+xml,image/png,image/webp,image/jpeg" style="display:none;">
                </label>
            </div>
            <!-- Favicon -->
            <div style="display:flex; flex-direction:column; align-items:center; gap:4px;">
                <span style="font-size:.75rem; font-weight:600; color:#6b7280; white-space:nowrap;">Favicon <small style="font-weight:400;opacity:.7;">(.ico, .png)</small></span>
                <div class="admin-img-wrap" id="wrap-favicon">
                    <label class="admin-img-upload__preview" style="width:56px; height:56px; border-radius:10px;" title="Upload favicon">
                        <?php if ($hasFavicon): ?>
                            <img src="/favicon.ico?v=<?= time() ?>" alt="favicon" style="image-rendering:pixelated;">
                        <?php else: ?>
                            <i class="bi bi-globe2" style="font-size:1.2rem;"></i>
                        <?php endif; ?>
                        <input type="file" name="favicon_image" accept=".ico,.png,image/x-icon,image/png">
                    </label>
                    <?php if ($hasFavicon): ?>
                    <input type="checkbox" name="favicon_remove" value="1" id="favicon-remove" style="display:none;">
                    <button type="button" class="admin-img-trash" title="Remover" onclick="imgRemove('wrap-favicon','favicon-remove')">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                    <button type="button" class="admin-img-undo" onclick="imgUndo('wrap-favicon','favicon-remove')">
                        <i class="bi bi-arrow-counterclockwise"></i> Desfazer
                    </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Cabeçalho ─────────────────────────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header"><h2>Cabeçalho (HEADER)</h2></div>

        <!-- Top Links -->
        <div class="admin-subpanel">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                <h3 style="margin:0;">Top Links</h3>
                <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addTopLink()">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div id="top-links-list">
                <?php foreach ($content['site']['top_links'] as $index => $item): ?>
                <?php $iconVal = e($item['icon'] ?? ''); $iconId = 'icon-tl-'.$index; ?>
                <div class="tl-item" style="display:grid; grid-template-columns:auto 1fr 1fr auto; gap:10px; align-items:center; margin-bottom:6px;">
                    <div style="display:flex; align-items:center; gap:6px;">
                        <div class="admin-icon-preview" data-empty="<?= $iconVal ? '' : '1' ?>"
                             style="cursor:pointer;" onclick="iconPickerOpen('<?= $iconId ?>', 'prev-<?= $iconId ?>')">
                            <i id="prev-<?= $iconId ?>" class="<?= $iconVal ? 'bi '.$iconVal.' admin-icon-preview__icon' : '' ?>"></i>
                        </div>
                        <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                                onclick="iconPickerOpen('<?= $iconId ?>', 'prev-<?= $iconId ?>')">
                            <i class="bi bi-grid-3x3-gap-fill"></i>
                        </button>
                        <input type="text" name="top_links[<?= $index ?>][icon]"
                               id="<?= $iconId ?>" value="<?= $iconVal ?>" style="display:none;">
                    </div>
                    <div class="admin-infield">
                        <label>Texto</label>
                        <input type="text" name="top_links[<?= $index ?>][label]" value="<?= e($item['label']) ?>" placeholder="Texto do link">
                    </div>
                    <div class="admin-infield">
                        <label>URL</label>
                        <input type="text" name="top_links[<?= $index ?>][url]" value="<?= e($item['url']) ?>" placeholder="https://...">
                    </div>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                            onclick="this.closest('.tl-item').remove()" title="Remover">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Menu Principal -->
        <div class="admin-subpanel">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                <h3 style="margin:0;">Menu Principal</h3>
                <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addMenuItem()">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div id="main-menu-list">
                <?php foreach ($content['site']['main_menu'] as $index => $item): ?>
                <div class="mm-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:center; margin-bottom:6px;">
                    <div class="admin-infield">
                        <label>Texto</label>
                        <input type="text" name="main_menu[<?= $index ?>][label]" value="<?= e($item['label']) ?>" placeholder="Texto do link">
                    </div>
                    <div class="admin-infield">
                        <label>URL</label>
                        <input type="text" name="main_menu[<?= $index ?>][url]" value="<?= e($item['url']) ?>" placeholder="https://...">
                    </div>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                            onclick="this.closest('.mm-item').remove()" title="Remover">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <template id="tl-item-tpl">
            <div class="tl-item" style="display:grid; grid-template-columns:auto 1fr 1fr auto; gap:10px; align-items:center; margin-bottom:6px;">
                <div style="display:flex; align-items:center; gap:6px;">
                    <div class="admin-icon-preview" data-empty="1"
                         style="cursor:pointer;" onclick="iconPickerOpen('icon-tl-__I__','prev-icon-tl-__I__')">
                        <i id="prev-icon-tl-__I__"></i>
                    </div>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="iconPickerOpen('icon-tl-__I__','prev-icon-tl-__I__')">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                    </button>
                    <input type="text" name="top_links[__I__][icon]" id="icon-tl-__I__" value="" style="display:none;">
                </div>
                <div class="admin-infield">
                    <label>Texto</label>
                    <input type="text" name="top_links[__I__][label]" value="" placeholder="Texto do link">
                </div>
                <div class="admin-infield">
                    <label>URL</label>
                    <input type="text" name="top_links[__I__][url]" value="" placeholder="https://...">
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                        onclick="this.closest('.tl-item').remove()" title="Remover">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>

        <template id="mm-item-tpl">
            <div class="mm-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:center; margin-bottom:6px;">
                <div class="admin-infield">
                    <label>Texto</label>
                    <input type="text" name="main_menu[__I__][label]" value="" placeholder="Texto do link">
                </div>
                <div class="admin-infield">
                    <label>URL</label>
                    <input type="text" name="main_menu[__I__][url]" value="" placeholder="https://...">
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                        onclick="this.closest('.mm-item').remove()" title="Remover">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>
        <script>
        var _tlIdx = <?= count($content['site']['top_links']) ?>;
        var _mmIdx = <?= count($content['site']['main_menu']) ?>;
        function addTopLink() {
            var html = document.getElementById('tl-item-tpl').innerHTML.replaceAll('__I__', _tlIdx++);
            var div = document.createElement('div'); div.innerHTML = html;
            document.getElementById('top-links-list').appendChild(div.firstElementChild);
        }
        function addMenuItem() {
            var html = document.getElementById('mm-item-tpl').innerHTML.replaceAll('__I__', _mmIdx++);
            var div = document.createElement('div'); div.innerHTML = html;
            document.getElementById('main-menu-list').appendChild(div.firstElementChild);
        }
        </script>
    </section>

    <!-- ── Seções Principais ──────────────────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header"><h2>Seções Principais</h2></div>
        <div class="admin-infield" style="max-width:480px; margin-bottom:20px;">
            <label>Título — Seção "Por que Univag"</label>
            <input type="text" name="why_title" value="<?= e($content['why_univag']['title']) ?>" placeholder="Por que ser Univag">
        </div>
        <?php
            $whyImgModel = new \App\Models\SiteImageModel();
            $whyCards = $content['why_univag']['cards'];
            while (count($whyCards) < 4) { $whyCards[] = ['title' => '', 'slug' => '', 'url' => '', 'icon' => '']; }
        ?>
        <?php foreach ($whyCards as $index => $card): ?>
            <div style="display:grid; grid-template-columns:auto 1fr 1fr 1fr minmax(140px,180px) auto; gap:10px; align-items:center; margin-bottom:12px; padding-bottom:14px; border-bottom:1px solid var(--line);">
                <label class="admin-img-upload__preview" title="Upload imagem">
                    <?php if ($whyImgModel->exists('why_img_' . $index)): ?>
                        <img src="/site-image?key=why_img_<?= $index ?>" alt="">
                    <?php else: ?>
                        <i class="bi bi-image"></i>
                    <?php endif; ?>
                    <input type="file" name="why_img[<?= $index ?>]" accept="image/jpeg,image/png,image/webp,image/gif">
                </label>
                <div class="admin-infield">
                    <label>Título</label>
                    <input type="text" name="why_cards[<?= $index ?>][title]" value="<?= e($card['title']) ?>" placeholder="Ex: Qualidade">
                </div>
                <div class="admin-infield">
                    <label>Slug</label>
                    <input type="text" name="why_cards[<?= $index ?>][slug]" value="<?= e($card['slug']) ?>" placeholder="qualidade">
                </div>
                <div class="admin-infield">
                    <label>Link</label>
                    <input type="text" name="why_cards[<?= $index ?>][url]" value="<?= e($card['url'] ?? '') ?>" placeholder="https://... (sobrepõe slug)">
                </div>
                <?php $iconVal2 = e($card['icon'] ?? ''); $iconId2 = 'icon-why-'.$index; ?>
                <div style="display:flex; align-items:center; gap:6px;">
                    <div class="admin-icon-preview" data-empty="<?= $iconVal2 ? '' : '1' ?>"
                         style="cursor:pointer;" onclick="iconPickerOpen('<?= $iconId2 ?>', 'prev-<?= $iconId2 ?>')">
                        <i id="prev-<?= $iconId2 ?>" class="<?= $iconVal2 ? 'bi '.$iconVal2.' admin-icon-preview__icon' : '' ?>"></i>
                    </div>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="iconPickerOpen('<?= $iconId2 ?>', 'prev-<?= $iconId2 ?>')">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                    </button>
                    <input type="text" name="why_cards[<?= $index ?>][icon]"
                           id="<?= $iconId2 ?>" value="<?= $iconVal2 ?>"
                           style="display:none;">
                </div>
                <?php
                    $rawColor = $card['filter_color'] ?? '';
                    $fcR = 10; $fcG = 20; $fcB = 90; $fcA = 0.62;
                    if ($rawColor && preg_match('/rgba?\(\s*(\d+)\s*,\s*(\d+)\s*,\s*(\d+)\s*(?:,\s*([\d.]+))?\s*\)/i', $rawColor, $cm)) {
                        $fcR = (int)$cm[1]; $fcG = (int)$cm[2]; $fcB = (int)$cm[3];
                        $fcA = isset($cm[4]) ? (float)$cm[4] : 0.62;
                    } elseif ($rawColor && preg_match('/^#([0-9a-f]{2})([0-9a-f]{2})([0-9a-f]{2})$/i', $rawColor, $cm)) {
                        $fcR = hexdec($cm[1]); $fcG = hexdec($cm[2]); $fcB = hexdec($cm[3]);
                    }
                    $fcHex = sprintf('#%02x%02x%02x', $fcR, $fcG, $fcB);
                ?>
                <div style="display:flex; flex-direction:column; gap:5px; min-width:160px;">
                    <label style="font-size:.65rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.06em;">Filtro RGBA</label>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <input type="color" id="why-color-<?= $index ?>" value="<?= e($fcHex) ?>"
                               style="width:34px; height:34px; padding:2px; border-radius:8px; border:1.5px solid var(--line); cursor:pointer; flex-shrink:0;"
                               oninput="updateFilterColor(<?= $index ?>)">
                        <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:4px;">
                            <?php foreach (['R'=>$fcR,'G'=>$fcG,'B'=>$fcB] as $lbl=>$val): ?>
                            <div style="display:flex; flex-direction:column; align-items:center; gap:1px;">
                                <input type="number" id="why-<?= strtolower($lbl) ?>-<?= $index ?>"
                                       min="0" max="255" value="<?= $val ?>"
                                       style="width:40px; text-align:center; font-size:.75rem; padding:3px 2px; border:1.5px solid var(--line); border-radius:6px;"
                                       oninput="updateFilterColor(<?= $index ?>)">
                                <span style="font-size:.55rem; font-weight:800; color:#9ca3af; letter-spacing:.08em;"><?= $lbl ?></span>
                            </div>
                            <?php endforeach; ?>
                            <div style="display:flex; flex-direction:column; align-items:center; gap:1px;">
                                <input type="number" id="why-a-<?= $index ?>"
                                       min="0" max="100" value="<?= (int)round($fcA * 100) ?>"
                                       style="width:40px; text-align:center; font-size:.75rem; padding:3px 2px; border:1.5px solid var(--line); border-radius:6px;"
                                       oninput="updateFilterColor(<?= $index ?>)">
                                <span style="font-size:.55rem; font-weight:800; color:#9ca3af; letter-spacing:.08em;">A%</span>
                            </div>
                        </div>
                    </div>
                    <input type="hidden" name="why_cards[<?= $index ?>][filter_color]"
                           id="why-filter-<?= $index ?>" value="<?= e($rawColor ?: 'rgba(10,20,90,0.62)') ?>">
                </div>
            </div>
        <?php endforeach; ?>
    </section>

    <!-- ── Cursos ────────────────────────────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Cursos</h2>
            <p style="margin:4px 0 0; font-size:.88rem; opacity:.65;">Cards de cursos exibidos na seção principal.</p>
        </div>
        <?php
            $siteImgModel = new \App\Models\SiteImageModel();
            $courseItems = $content['courses']['items'] ?? [
                ['title'=>'','tags'=>'','url'=>''],
                ['title'=>'','tags'=>'','url'=>''],
                ['title'=>'','tags'=>'','url'=>''],
                ['title'=>'','tags'=>'','url'=>''],
            ];
        ?>
        <?php foreach ($courseItems as $i => $item): ?>
        <div class="admin-panel" style="margin-top:12px; padding:16px;">
            <p style="margin:0 0 10px; font-size:.8rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.04em;">Card <?= $i + 1 ?></p>
            <div style="display:grid; grid-template-columns:auto 1fr 1fr 1fr; gap:10px; align-items:center;">
                <label class="admin-img-upload__preview" title="Upload imagem">
                    <?php if ($siteImgModel->exists('course_img_' . $i)): ?>
                        <img src="/site-image?key=course_img_<?= $i ?>" alt="">
                    <?php else: ?>
                        <i class="bi bi-image"></i>
                    <?php endif; ?>
                    <input type="file" name="course_img[<?= $i ?>]" accept="image/jpeg,image/png,image/webp,image/gif">
                </label>
                <div class="admin-infield">
                    <label>Título</label>
                    <input type="text" name="course_items[<?= $i ?>][title]" value="<?= e($item['title']) ?>" placeholder="Ex: Graduação">
                </div>
                <div class="admin-infield">
                    <label>Tags</label>
                    <input type="text" name="course_items[<?= $i ?>][tags]" value="<?= e(is_array($item['tags'] ?? '') ? implode(', ', $item['tags']) : ($item['tags'] ?? '')) ?>" placeholder="Presencial, Ao Vivo, Digital">
                </div>
                <div class="admin-infield">
                    <label>URL</label>
                    <input type="text" name="course_items[<?= $i ?>][url]" value="<?= e($item['url'] ?? '') ?>" placeholder="https://...">
                </div>

            </div>
        </div>
        <?php endforeach; ?>
    </section>

    <!-- ── Formatos / Modalidades ───────────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed" id="formatos">
        <div class="admin-panel__header"><h2>Formatos</h2></div>

        <!-- Título da seção (salvo junto ao formulário principal de content) -->
        <div class="admin-infield" style="max-width:480px; margin-bottom:24px;">
            <label>Título da seção no site</label>
            <input type="text" name="modalities_title" value="<?= e($content['modalities']['title'] ?? 'FORMATOS') ?>" placeholder="FORMATOS">
        </div>

        <!-- Cabeçalho da lista -->
        <div style="display:flex; align-items:center; gap:12px; margin-bottom:16px; padding:12px 18px; background:#eef2ff; border-radius:12px; font-size:.88rem; color:#3730a3;">
            <span style="font-size:1.4rem;">🎓</span>
            <div>
                <strong><?= $modalityCount ?> formato<?= $modalityCount !== 1 ? 's' : '' ?> cadastrado<?= $modalityCount !== 1 ? 's' : '' ?>.</strong>
                Cada card pode ter imagem, descrição e botão com link.
            </div>
            <button type="button" class="admin-btn admin-btn--success" style="margin-left:auto; white-space:nowrap;"
                    onclick="toggleEl('fmt-form-new')">
                <i class="bi bi-plus-circle"></i>
            </button>
        </div>

        <!-- Cards existentes — inputs associados a forms externos via form="..." -->
        <?php foreach ($modalityList as $m): ?>
        <?php $isActive = (bool)($m['active'] ?? 1); $mid = (int)$m['id']; ?>
        <div class="admin-panel" style="margin-bottom:10px;">
            <div class="admin-panel__header">
                <div style="display:flex; align-items:center; gap:14px; cursor:pointer; flex:1;"
                     onclick="toggleEl('fmt-edit-<?= $mid ?>')">
                    <?php if ($modalityModel->hasImage($mid)): ?>
                        <img src="/modality-image?id=<?= $mid ?>"
                             style="width:72px; height:48px; object-fit:cover; border-radius:8px; flex-shrink:0; <?= !$isActive ? 'opacity:.4;' : '' ?>">
                    <?php else: ?>
                        <div style="width:72px; height:48px; background:#e0e4f0; border-radius:8px; display:grid; place-items:center; font-size:.7rem; color:#888;">sem img</div>
                    <?php endif; ?>
                    <div>
                        <h2 style="margin:0; <?= !$isActive ? 'opacity:.5;' : '' ?>"><?= e($m['title']) ?></h2>
                        <small style="opacity:.55;">
                            <?= !empty($m['cta_label']) ? 'Botão: ' . e($m['cta_label']) : 'Sem botão' ?>
                            &nbsp;·&nbsp; Ordem: <?= $mid ?>
                            &nbsp;·&nbsp;
                            <span class="admin-badge <?= $isActive ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                                <?= $isActive ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </small>
                    </div>
                </div>
                <div style="display:flex; align-items:center; gap:8px;">
                    <!-- toggle: chama form externo via JS -->
                    <button type="button"
                            class="admin-btn admin-btn--icon <?= $isActive ? 'admin-btn--warning' : 'admin-btn--success' ?>"
                            title="<?= $isActive ? 'Desativar' : 'Ativar' ?>"
                            onclick="fmtSimple('toggle',<?= $mid ?>)">
                        <?php if ($isActive): ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                        <?php else: ?>
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <?php endif; ?>
                    </button>
                </div>
            </div>

            <!-- Edição: inputs apontam para form externo fmt-edit-ext-{id} -->
            <div id="fmt-edit-<?= $mid ?>" style="display:<?= ($modalityEditId === $mid) ? 'block' : 'none' ?>; padding:20px 0 0;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                    <div class="admin-infield">
                        <label>Título</label>
                        <input type="text" name="title" form="fmt-edit-ext-<?= $mid ?>" value="<?= e($m['title']) ?>" required placeholder="Ex: Presencial">
                    </div>
                    <div class="admin-infield">
                        <label>Texto do botão</label>
                        <input type="text" name="cta_label" form="fmt-edit-ext-<?= $mid ?>" value="<?= e($m['cta_label']) ?>" placeholder="Ex: Saiba mais">
                    </div>
                    <div class="admin-infield" style="grid-column:1/-1;">
                        <label>Link do botão</label>
                        <input type="text" name="cta_url" form="fmt-edit-ext-<?= $mid ?>" value="<?= e($m['cta_url']) ?>" placeholder="https://...">
                    </div>
                    <div class="admin-field" style="grid-column:1/-1;">
                        <label>Descrição</label>
                        <textarea name="content" form="fmt-edit-ext-<?= $mid ?>" rows="3"><?= e($m['content']) ?></textarea>
                    </div>
                    <div style="grid-column:1/-1; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                        <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">
                            <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem</span>
                            <label class="admin-img-upload__preview" title="Upload imagem">
                                <?php if ($modalityModel->hasImage($mid)): ?>
                                    <img src="/modality-image?id=<?= $mid ?>" alt="">
                                <?php else: ?>
                                    <i class="bi bi-image"></i>
                                <?php endif; ?>
                                <input type="file" name="image" form="fmt-edit-ext-<?= $mid ?>" accept="image/jpeg,image/png,image/webp,image/gif">
                            </label>
                        </div>
                        <div class="admin-infield" style="width:150px;">
                            <label>Ordem</label>
                            <input type="number" name="sort_order" form="fmt-edit-ext-<?= $mid ?>" value="<?= (int)$m['sort_order'] ?>" min="0">
                        </div>
                        <div class="admin-infield" style="width:180px;">
                            <label>Status</label>
                            <select name="active" form="fmt-edit-ext-<?= $mid ?>">
                                <option value="1" <?= $isActive ? 'selected' : '' ?>>Ativo</option>
                                <option value="0" <?= !$isActive ? 'selected' : '' ?>>Inativo</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="admin-actions-row" style="margin-top:8px;">
                    <button type="submit" form="fmt-edit-ext-<?= $mid ?>" class="admin-btn admin-btn--primary">
                        <i class="bi bi-floppy"></i>
                    </button>
                    <button type="button" class="admin-btn admin-btn--danger"
                            onclick="fmtDelete(<?= $mid ?>,'<?= e(addslashes($m['title'])) ?>')">
                        <i class="bi bi-trash"></i>
                    </button>
                </div>
            </div>
        </div>
        <?php endforeach; ?>

        <?php if ($modalityCount === 0): ?>
            <div style="text-align:center; padding:32px; opacity:.5;">Nenhum formato cadastrado ainda.</div>
        <?php endif; ?>

        <!-- Novo formato — inputs apontam para form externo fmt-create-form -->
        <div class="admin-panel" id="fmt-form-new" style="display:none; margin-top:16px;">
            <div class="admin-panel__header"><h2>Novo formato</h2></div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div class="admin-infield">
                    <label>Título</label>
                    <input type="text" name="title" form="fmt-create-form" required placeholder="Ex: Presencial">
                </div>
                <div class="admin-infield">
                    <label>Texto do botão</label>
                    <input type="text" name="cta_label" form="fmt-create-form" placeholder="Ex: Saiba mais">
                </div>
                <div class="admin-infield" style="grid-column:1/-1;">
                    <label>Link do botão</label>
                    <input type="text" name="cta_url" form="fmt-create-form" placeholder="https://...">
                </div>
                <div class="admin-field" style="grid-column:1/-1;">
                    <label>Descrição</label>
                    <textarea name="content" form="fmt-create-form" rows="3" placeholder="Descreva este formato de ensino…"></textarea>
                </div>
                <div style="grid-column:1/-1; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                    <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">
                        <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem</span>
                        <label class="admin-img-upload__preview" title="Upload imagem">
                            <i class="bi bi-image"></i>
                            <input type="file" name="image" form="fmt-create-form" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                    </div>
                    <div class="admin-infield" style="width:150px;">
                        <label>Ordem</label>
                        <input type="number" name="sort_order" form="fmt-create-form" value="<?= $modalityCount ?>" min="0">
                    </div>
                    <div class="admin-infield" style="width:150px;">
                        <label>Status</label>
                        <select name="active" form="fmt-create-form">
                            <option value="1">Ativo</option>
                            <option value="0">Inativo</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="admin-actions-row" style="margin-top:8px;">
                <button type="submit" form="fmt-create-form" class="admin-btn admin-btn--success">Criar formato</button>
                <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('fmt-form-new')">Cancelar</button>
            </div>
        </div>
    </section>

    <!-- ── Área 2: Bolsas e Parcelamentos ──────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Bolsas e Parcelamentos</h2>
            <label class="admin-toggle">
                <input type="checkbox" name="scholarships_enabled" value="1" <?= !empty($content['scholarships']['enabled']) ? 'checked' : '' ?>>
                <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
                <span class="admin-toggle__label">Exibir no site</span>
            </label>
        </div>
        <?php $hasScholarshipsCover = (new \App\Models\SiteImageModel())->exists('scholarships_cover'); ?>
        <div style="display:flex; gap:20px; align-items:start;">
            <!-- Col 1: Imagem de capa grande -->
            <div style="flex-shrink:0; display:flex; flex-direction:column; gap:6px;">
                <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem de capa</span>
                <div class="admin-img-wrap" id="wrap-scholarships-cover">
                    <label class="admin-img-upload__preview" style="width:160px; height:214px;" title="Upload capa">
                        <?php if ($hasScholarshipsCover): ?>
                            <img src="/site-image?key=scholarships_cover" alt="capa">
                        <?php else: ?>
                            <i class="bi bi-image"></i>
                        <?php endif; ?>
                        <input type="file" name="scholarships_cover_image" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                    <?php if ($hasScholarshipsCover): ?>
                    <input type="checkbox" name="scholarships_cover_remove" value="1" id="scholarships-cover-remove" style="display:none;">
                    <button type="button" class="admin-img-trash" title="Remover" onclick="imgRemove('wrap-scholarships-cover','scholarships-cover-remove')">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                    <button type="button" class="admin-img-undo" onclick="imgUndo('wrap-scholarships-cover','scholarships-cover-remove')">
                        <i class="bi bi-arrow-counterclockwise"></i> Desfazer
                    </button>
                    <?php endif; ?>
                </div>
            </div>
            <!-- Cols 2-3: Links em grade 2 colunas -->
            <div style="flex:1; display:grid; grid-template-columns:1fr 1fr; gap:6px 16px; align-items:center;">
                <?php foreach (($content['scholarships']['items'] ?? []) as $si => $sItem): ?>
                <div class="admin-infield">
                    <label>Texto</label>
                    <input type="text" name="scholarships_items[<?= $si ?>][label]" value="<?= e($sItem['label'] ?? '') ?>" placeholder="Ex: FIES">
                </div>
                <div class="admin-infield">
                    <label>URL</label>
                    <input type="text" name="scholarships_items[<?= $si ?>][url]" value="<?= e($sItem['url'] ?? '') ?>" placeholder="https://...">
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ── Guia do AVA ───────────────────────────────────────── -->
    <?php $ag = $content['ava_guide'] ?? []; ?>
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Como Acessar o AVA</h2>
            <label class="admin-toggle">
                <input type="checkbox" name="ava_guide_enabled" value="1" <?= !empty($ag['enabled']) ? 'checked' : '' ?>>
                <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
                <span class="admin-toggle__label">Página ativa</span>
            </label>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:20px;">
            <div class="admin-infield">
                <label>Título da Página</label>
                <input type="text" name="ava_guide_title" value="<?= e($ag['title'] ?? 'Como Acessar o AVA') ?>" placeholder="Como Acessar o AVA">
            </div>
            <div class="admin-infield">
                <label>Subtítulo</label>
                <input type="text" name="ava_guide_subtitle" value="<?= e($ag['subtitle'] ?? '') ?>" placeholder="Siga os passos abaixo...">
            </div>
        </div>
        <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
            <h3 style="margin:0;">Passos</h3>
            <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addAvaStep()">
                <i class="bi bi-plus-circle" style="margin-right:6px;"></i> Adicionar Passo
            </button>
        </div>
        <?php
            $__avaImgModel = new \App\Models\SiteImageModel();
            $__avaSteps    = $ag['steps'] ?? [];
            $__avaKeys     = array_map(fn($s) => (int)($s['img_key'] ?? 0), $__avaSteps);
            $__avaNextKey  = empty($__avaKeys) ? 0 : (max($__avaKeys) + 1);
        ?>
        <div id="ava-step-list">
        <?php foreach ($__avaSteps as $si => $step):
            $__avaKey = $step['img_key'] ?? $si;
        ?>
        <div class="ava-step-item" style="display:grid; grid-template-columns:auto 1fr 1fr auto; gap:12px; align-items:start; padding:14px; background:#f8f9ff; border-radius:12px; margin-bottom:10px;">
            <div style="display:flex; flex-direction:column; align-items:center; gap:6px;">
                <span style="font-size:.7rem; font-weight:700; color:#6b7280;">Passo <?= $si + 1 ?></span>
                <label class="admin-img-upload__preview" style="width:100px; height:80px; border-radius:10px; overflow:hidden;" title="Upload imagem ou GIF">
                    <?php if ($__avaImgModel->exists('ava_step_img_' . $__avaKey)): ?>
                        <img src="/site-image?key=ava_step_img_<?= e($__avaKey) ?>&v=<?= time() ?>" alt="" style="width:100%;height:100%;object-fit:cover;">
                    <?php else: ?>
                        <i class="bi bi-image" style="font-size:1.6rem;opacity:.35;"></i>
                    <?php endif; ?>
                    <input type="file" name="ava_step_img[<?= $si ?>]" accept="image/jpeg,image/png,image/webp,image/gif">
                </label>
                <input type="hidden" name="ava_guide_steps[<?= $si ?>][img_key]" value="<?= e($__avaKey) ?>">
                <small style="font-size:.62rem; opacity:.45; text-align:center; line-height:1.3;">GIF, PNG<br>JPG, WebP</small>
            </div>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <div class="admin-infield">
                    <label>Título do Passo</label>
                    <input type="text" name="ava_guide_steps[<?= $si ?>][title]" value="<?= e($step['title'] ?? '') ?>" placeholder="Ex: Ative seu login">
                </div>
                <div class="admin-infield">
                    <label>Texto do Botão <small style="opacity:.5;">(opcional)</small></label>
                    <input type="text" name="ava_guide_steps[<?= $si ?>][cta_label]" value="<?= e($step['cta_label'] ?? '') ?>" placeholder="Ex: Acessar AVA">
                </div>
                <div class="admin-infield">
                    <label>URL do Botão</label>
                    <input type="text" name="ava_guide_steps[<?= $si ?>][cta_url]" value="<?= e($step['cta_url'] ?? '') ?>" placeholder="https://...">
                </div>
            </div>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <div class="admin-infield">
                    <label>Descrição</label>
                    <textarea name="ava_guide_steps[<?= $si ?>][description]" rows="4" style="width:100%; padding:8px 12px; border:1.5px solid #dbe3f0; border-radius:8px; font-size:.88rem; resize:vertical;"><?= e($step['description'] ?? '') ?></textarea>
                </div>
            </div>
            <button type="button" class="admin-btn admin-btn--icon admin-btn--danger" style="margin-top:22px;"
                    onclick="removeAvaStep(this)" title="Remover passo">
                <i class="bi bi-trash3-fill"></i>
            </button>
        </div>
        <?php endforeach; ?>
        </div>

        <template id="ava-step-tpl">
            <div class="ava-step-item" style="display:grid; grid-template-columns:auto 1fr 1fr auto; gap:12px; align-items:start; padding:14px; background:#f8f9ff; border-radius:12px; margin-bottom:10px;">
                <div style="display:flex; flex-direction:column; align-items:center; gap:6px;">
                    <span class="ava-step-num-label" style="font-size:.7rem; font-weight:700; color:#6b7280;">Passo</span>
                    <label class="admin-img-upload__preview" style="width:100px; height:80px; border-radius:10px; overflow:hidden;" title="Upload imagem ou GIF">
                        <i class="bi bi-image" style="font-size:1.6rem;opacity:.35;"></i>
                        <input type="file" name="ava_step_img[__I__]" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                    <input type="hidden" name="ava_guide_steps[__I__][img_key]" value="__I__">
                    <small style="font-size:.62rem; opacity:.45; text-align:center; line-height:1.3;">GIF, PNG<br>JPG, WebP</small>
                </div>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <div class="admin-infield">
                        <label>Título do Passo</label>
                        <input type="text" name="ava_guide_steps[__I__][title]" value="" placeholder="Ex: Ative seu login">
                    </div>
                    <div class="admin-infield">
                        <label>Texto do Botão <small style="opacity:.5;">(opcional)</small></label>
                        <input type="text" name="ava_guide_steps[__I__][cta_label]" value="" placeholder="Ex: Acessar AVA">
                    </div>
                    <div class="admin-infield">
                        <label>URL do Botão</label>
                        <input type="text" name="ava_guide_steps[__I__][cta_url]" value="" placeholder="https://...">
                    </div>
                </div>
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <div class="admin-infield">
                        <label>Descrição</label>
                        <textarea name="ava_guide_steps[__I__][description]" rows="4" style="width:100%; padding:8px 12px; border:1.5px solid #dbe3f0; border-radius:8px; font-size:.88rem; resize:vertical;"></textarea>
                    </div>
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger" style="margin-top:22px;"
                        onclick="removeAvaStep(this)" title="Remover passo">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>
        <script>
        var _avaStepIdx = <?= $__avaNextKey ?>;
        function addAvaStep() {
            var tpl  = document.getElementById('ava-step-tpl');
            var html = tpl.innerHTML.replaceAll('__I__', _avaStepIdx++);
            var div  = document.createElement('div');
            div.innerHTML = html;
            var list = document.getElementById('ava-step-list');
            list.appendChild(div.firstElementChild);
            renumberAvaSteps();
        }
        function removeAvaStep(btn) {
            btn.closest('.ava-step-item').remove();
            renumberAvaSteps();
        }
        function renumberAvaSteps() {
            document.querySelectorAll('#ava-step-list .ava-step-item').forEach(function(item, idx) {
                var lbl = item.querySelector('.ava-step-num-label');
                if (lbl) lbl.textContent = 'Passo ' + (idx + 1);
            });
        }
        </script>
    </section>

        <!-- ── Botão WhatsApp ───────────────────────────────────────── -->
    <?php $wa = $content['site']['whatsapp_button'] ?? []; ?>
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Botão WhatsApp</h2>
            <label class="admin-toggle">
                <input type="checkbox" name="wa_enabled" value="1" <?= !empty($wa['enabled']) ? 'checked' : '' ?>>
                <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
                <span class="admin-toggle__label">Exibir no site</span>
            </label>
        </div>
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr auto; gap:20px; align-items:end;">
            <!-- Número -->
            <div class="admin-infield">
                <label>Número WhatsApp <small style="opacity:.6;">(só dígitos, com DDI)</small></label>
                <input type="text" name="wa_phone" value="<?= e($wa['phone'] ?? '') ?>" placeholder="5565999999999">
            </div>
            <!-- Cor -->
            <div class="admin-infield">
                <label>Cor do botão</label>
                <div style="display:flex; gap:8px; align-items:center;">
                    <input type="color" name="wa_color" value="<?= e($wa['color'] ?? '#25D366') ?>"
                           style="width:48px; height:40px; padding:2px; border-radius:8px; cursor:pointer; border:1.5px solid #dbe3f0;"
                           oninput="document.getElementById('wa-preview').style.background=this.value">
                    <input type="text" name="wa_color_text" value="<?= e($wa['color'] ?? '#25D366') ?>"
                           style="width:100px;" placeholder="#25D366" maxlength="7"
                           oninput="this.previousElementSibling.value=this.value; document.getElementById('wa-preview').style.background=this.value"
                           readonly onclick="this.previousElementSibling.click()">
                </div>
            </div>
            <!-- Ícone -->
            <?php $waIconId = 'wa-icon-field'; $waIconVal = e($wa['icon'] ?? 'whatsapp'); ?>
            <div class="admin-infield">
                <label>Ícone</label>
                <div style="display:flex; align-items:center; gap:8px;">
                    <div class="admin-icon-preview" data-empty="<?= $waIconVal ? '' : '1' ?>"
                         style="cursor:pointer;" onclick="iconPickerOpen('<?= $waIconId ?>', 'prev-<?= $waIconId ?>')">
                        <i id="prev-<?= $waIconId ?>" class="<?= $waIconVal ? 'bi bi-'.$waIconVal.' admin-icon-preview__icon' : '' ?>"></i>
                    </div>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="iconPickerOpen('<?= $waIconId ?>', 'prev-<?= $waIconId ?>')">
                        <i class="bi bi-grid-3x3-gap-fill"></i>
                    </button>
                    <input type="text" name="wa_icon" id="<?= $waIconId ?>" value="<?= $waIconVal ?>"
                           style="display:none;">
                </div>
            </div>
            <!-- Preview -->
            <div style="display:flex; flex-direction:column; align-items:center; gap:6px;">
                <span style="font-size:.72rem; font-weight:600; color:#6b7280;">Preview</span>
                <div id="wa-preview"
                     style="width:52px; height:52px; border-radius:50%; background:<?= e($wa['color'] ?? '#25D366') ?>;
                            display:flex; align-items:center; justify-content:center; box-shadow:0 4px 14px rgba(0,0,0,.22);">
                    <i class="bi bi-<?= $waIconVal ?>" style="font-size:1.6rem; color:#fff;"></i>
                </div>
            </div>
        </div>
    </section>

    <!-- ── Aviso de Cookies ──────────────────────────────────────── -->
    <?php
        $cb       = $content['site']['cookie_banner'] ?? [];
        $cbOn     = !empty($cb['enabled']);
        $cbText   = $cb['text']        ?? 'Nós usamos cookies e outras tecnologias semelhantes para melhorar a sua experiência em nossos serviços. Ao utilizar nosso site, você concorda com tal monitoramento.';
        $cbBtn    = $cb['button_text'] ?? 'Prosseguir';
        $cbPlbl   = $cb['policy_text'] ?? 'Política de Privacidade';
        $cbPurl   = $cb['policy_url']  ?? '';
        $hasCbPdf = (new \App\Models\SiteImageModel())->exists('cookie_policy_pdf');
    ?>
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Aviso de Cookies</h2>
            <label class="admin-toggle">
                <input type="checkbox" name="cookie_banner_enabled" value="1" <?= $cbOn ? 'checked' : '' ?>>
                <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
                <span class="admin-toggle__label">Exibir no site</span>
            </label>
        </div>
        <div class="admin-form-grid" style="margin-bottom:14px;">
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Texto do aviso</label>
                <textarea name="cookie_banner_text" rows="3"
                          style="width:100%; padding:10px 14px; border:1.5px solid #dbe3f0; border-radius:10px; font-size:.9rem; resize:vertical;"><?= htmlspecialchars($cbText, ENT_QUOTES) ?></textarea>
            </div>
            <div class="admin-infield">
                <label>Texto do botão</label>
                <input type="text" name="cookie_banner_btn" value="<?= e($cbBtn) ?>" placeholder="Prosseguir">
            </div>
            <div class="admin-infield">
                <label>Texto do link de privacidade</label>
                <input type="text" name="cookie_banner_policy_text" value="<?= e($cbPlbl) ?>" placeholder="Política de Privacidade">
            </div>
            <div class="admin-infield">
                <label>URL de privacidade <small style="opacity:.55;">(sobrepõe PDF)</small></label>
                <input type="text" name="cookie_banner_policy_url" value="<?= e($cbPurl) ?>" placeholder="https://... ou deixe vazio para usar o PDF">
            </div>
            <div>
                <p style="margin:0 0 6px; font-size:.75rem; font-weight:600; color:#6b7280;">PDF Política de Privacidade</p>
                <div class="admin-img-wrap" id="wrap-cb-pdf">
                    <label class="admin-img-upload__preview" style="width:72px; height:56px;" title="Upload PDF">
                        <?php if ($hasCbPdf): ?>
                            <i class="bi bi-file-earmark-pdf-fill" style="font-size:1.8rem; color:#dc2626;"></i>
                        <?php else: ?>
                            <i class="bi bi-file-earmark-pdf" style="font-size:1.8rem; color:#bcc4d6;"></i>
                        <?php endif; ?>
                        <input type="file" name="cookie_policy_pdf" accept="application/pdf,.pdf">
                    </label>
                    <?php if ($hasCbPdf): ?>
                    <input type="checkbox" name="cookie_policy_pdf_remove" value="1" id="cb-pdf-remove" style="display:none;">
                    <button type="button" class="admin-img-trash" title="Remover" onclick="imgRemove('wrap-cb-pdf','cb-pdf-remove')">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                    <button type="button" class="admin-img-undo" onclick="imgUndo('wrap-cb-pdf','cb-pdf-remove')">
                        <i class="bi bi-arrow-counterclockwise"></i> Desfazer
                    </button>
                    <?php endif; ?>
                </div>
                <?php if ($hasCbPdf): ?>
                <small style="opacity:.5; font-size:.72rem; margin-top:4px; display:block;"><a href="/site-image?key=cookie_policy_pdf" target="_blank" style="color:#0199e2;">Ver PDF atual</a></small>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- ── Rodapé ────────────────────────────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header"><h2>Rodapé (FOOTER)</h2></div>

        <!-- Informações legais -->
        <div class="admin-form-grid" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Privacidade</label>
                <input type="text" name="privacy_text" value="<?= e($content['site']['privacy_text']) ?>" placeholder="Política de Privacidade">
            </div>
            <div class="admin-infield">
                <label>Link de Privacidade</label>
                <input type="text" name="privacy_url" value="<?= e($content['site']['privacy_url']) ?>" placeholder="https://...">
            </div>
            <div class="admin-infield">
                <label>Copyright</label>
                <input type="text" name="copyright" value="<?= e($content['site']['copyright'] ?? '') ?>" placeholder="Copyright© - 2026">
            </div>
        </div>

        <!-- QR Code e-MEC -->
        <?php $hasEmecQr = $siteImg->exists('emec_qr'); ?>
        <div class="admin-subpanel" style="margin-bottom:20px;">
            <h3 style="margin:0 0 12px;">QR Code e-MEC</h3>
            <div style="display:flex; align-items:flex-end; gap:20px; flex-wrap:wrap;">
                <div style="display:flex; flex-direction:column; gap:6px;">
                    <span style="font-size:.75rem; font-weight:600; color:#6b7280;">Imagem QR Code</span>
                    <div class="admin-img-wrap" id="wrap-emec-qr">
                        <label class="admin-img-upload__preview" style="width:100px; height:100px; border-radius:10px;" title="Upload QR Code e-MEC">
                            <?php if ($hasEmecQr): ?>
                                <img src="/site-image?key=emec_qr" alt="QR Code e-MEC" style="image-rendering:pixelated;">
                            <?php else: ?>
                                <i class="bi bi-qr-code" style="font-size:2rem; opacity:.4;"></i>
                            <?php endif; ?>
                            <input type="file" name="emec_qr" accept="image/png,image/jpeg,image/webp,image/gif">
                        </label>
                        <?php if ($hasEmecQr): ?>
                        <input type="checkbox" name="emec_qr_remove" value="1" id="emec-qr-remove" style="display:none;">
                        <button type="button" class="admin-img-trash" title="Remover" onclick="imgRemove('wrap-emec-qr','emec-qr-remove')">
                            <i class="bi bi-trash3-fill"></i>
                        </button>
                        <button type="button" class="admin-img-undo" onclick="imgUndo('wrap-emec-qr','emec-qr-remove')">
                            <i class="bi bi-arrow-counterclockwise"></i> Desfazer
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div style="display:flex; flex-direction:column; gap:10px;">
                    <div class="admin-infield" style="min-width:220px;">
                        <label>Texto / Legenda</label>
                        <input type="text" name="emec_qr_label" value="<?= e($content['site']['emec_qr_label'] ?? 'Consulta e-MEC') ?>" placeholder="Consulta e-MEC">
                    </div>
                    <div class="admin-infield" style="min-width:220px;">
                        <label>Link do e-MEC <small style="opacity:.6;">(opcional)</small></label>
                        <input type="text" name="emec_qr_url" value="<?= e($content['site']['emec_qr_url'] ?? '') ?>" placeholder="https://emec.mec.gov.br/...">
                    </div>
                </div>
            </div>
        </div>

        <!-- Chamadas do Footer -->
        <div class="admin-subpanel">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                <h3 style="margin:0;">Chamadas do Rodapé</h3>
                <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addFooterCta()">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div id="fc-cta-list">
                <?php foreach ($content['site']['footer_ctas'] as $index => $item): ?>
                <div class="fc-cta-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:center; margin-bottom:6px;">
                    <div class="admin-infield">
                        <label>Texto</label>
                        <input type="text" name="footer_ctas[<?= $index ?>][label]" value="<?= e($item['label']) ?>" placeholder="Texto do link">
                    </div>
                    <div class="admin-infield">
                        <label>URL</label>
                        <input type="text" name="footer_ctas[<?= $index ?>][url]" value="<?= e($item['url']) ?>" placeholder="https://...">
                    </div>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                            onclick="this.closest('.fc-cta-item').remove()" title="Remover">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Colunas do rodapé -->
        <div class="admin-subpanel" style="margin-top:16px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
                <h3 style="margin:0;">Colunas do Rodapé</h3>
                <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addFooterColumn()">
                    <i class="bi bi-plus-lg"></i>
                </button>
            </div>
            <div id="fc-cols-list" style="display:flex; flex-direction:column; gap:14px;">
                <?php foreach ($content['site']['footer_columns'] as $ci => $col): ?>
                <div class="fc-col" style="border:1px solid var(--line); border-radius:12px; padding:14px;">
                    <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                        <div class="admin-infield" style="flex:1;">
                            <label>Título da coluna</label>
                            <input type="text" name="footer_columns[<?= $ci ?>][title]" value="<?= e($col['title']) ?>" placeholder="Ex: Vestibulando">
                        </div>
                        <div style="display:flex; flex-direction:column; align-items:center; gap:2px; flex-shrink:0;">
                            <label style="font-size:.65rem; font-weight:700; color:#6b7280;">Cor</label>
                            <input type="color" name="footer_columns[<?= $ci ?>][title_color]"
                                   value="<?= e($col['title_color'] ?? '#fd429f') ?>"
                                   style="width:38px; height:38px; padding:2px; border-radius:8px; border:1.5px solid #dbe3f0; cursor:pointer;">
                        </div>
                        <div style="display:flex; gap:6px; flex-shrink:0; margin-top:18px;">
                            <button type="button" class="admin-btn admin-btn--success admin-btn--sm"
                                    onclick="addFooterLink(<?= $ci ?>)" title="Adicionar link">
                                <i class="bi bi-plus-lg"></i>
                            </button>
                            <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                                    onclick="this.closest('.fc-col').remove()" title="Remover coluna">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                    </div>
                    <div id="fc-links-<?= $ci ?>" style="display:flex; flex-direction:column; gap:6px;">
                        <?php foreach ($col['links'] as $li => $link): ?>
                        <div class="fc-link-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:8px; align-items:center;">
                            <div class="admin-infield">
                                <label>Texto</label>
                                <input type="text" name="footer_columns[<?= $ci ?>][links][<?= $li ?>][label]" value="<?= e($link['label']) ?>" placeholder="Link">
                            </div>
                            <div class="admin-infield">
                                <label>URL</label>
                                <input type="text" name="footer_columns[<?= $ci ?>][links][<?= $li ?>][url]" value="<?= e($link['url']) ?>" placeholder="https://...">
                            </div>
                            <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                                    onclick="this.closest('.fc-link-item').remove()" title="Remover link">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <template id="fc-cta-tpl">
            <div class="fc-cta-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:center; margin-bottom:6px;">
                <div class="admin-infield">
                    <label>Texto</label>
                    <input type="text" name="footer_ctas[__I__][label]" value="" placeholder="Texto do link">
                </div>
                <div class="admin-infield">
                    <label>URL</label>
                    <input type="text" name="footer_ctas[__I__][url]" value="" placeholder="https://...">
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                        onclick="this.closest('.fc-cta-item').remove()" title="Remover">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>

        <template id="fc-col-tpl">
            <div class="fc-col" style="border:1px solid var(--line); border-radius:12px; padding:14px;">
                <div style="display:flex; align-items:center; gap:10px; margin-bottom:10px;">
                    <div class="admin-infield" style="flex:1;">
                        <label>Título da coluna</label>
                        <input type="text" name="footer_columns[__CI__][title]" value="" placeholder="Ex: Vestibulando">
                    </div>
                    <div style="display:flex; flex-direction:column; align-items:center; gap:2px; flex-shrink:0;">
                        <label style="font-size:.65rem; font-weight:700; color:#6b7280;">Cor</label>
                        <input type="color" name="footer_columns[__CI__][title_color]"
                               value="#fd429f"
                               style="width:38px; height:38px; padding:2px; border-radius:8px; border:1.5px solid #dbe3f0; cursor:pointer;">
                    </div>
                    <div style="display:flex; gap:6px; flex-shrink:0; margin-top:18px;">
                        <button type="button" class="admin-btn admin-btn--success admin-btn--sm"
                                onclick="addFooterLink(__CI__)" title="Adicionar link">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                        <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                                onclick="this.closest('.fc-col').remove()" title="Remover coluna">
                            <i class="bi bi-trash3-fill"></i>
                        </button>
                    </div>
                </div>
                <div id="fc-links-__CI__" style="display:flex; flex-direction:column; gap:6px;"></div>
            </div>
        </template>

        <template id="fc-link-tpl">
            <div class="fc-link-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:8px; align-items:center;">
                <div class="admin-infield">
                    <label>Texto</label>
                    <input type="text" name="footer_columns[__CI__][links][__LI__][label]" value="" placeholder="Link">
                </div>
                <div class="admin-infield">
                    <label>URL</label>
                    <input type="text" name="footer_columns[__CI__][links][__LI__][url]" value="" placeholder="https://...">
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                        onclick="this.closest('.fc-link-item').remove()" title="Remover link">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>

        <script>
        var _fcCtaIdx = <?= count($content['site']['footer_ctas']) ?>;
        var _fcColIdx = <?= count($content['site']['footer_columns']) ?>;
        var _fcLinkIdx = <?php
            $__lc = [];
            foreach ($content['site']['footer_columns'] as $__ci => $__col) {
                $__lc[$__ci] = count($__col['links']);
            }
            echo json_encode($__lc);
        ?>;
        function addFooterCta() {
            var html = document.getElementById('fc-cta-tpl').innerHTML.replaceAll('__I__', _fcCtaIdx++);
            var div = document.createElement('div'); div.innerHTML = html;
            document.getElementById('fc-cta-list').appendChild(div.firstElementChild);
        }
        function addFooterColumn() {
            var ci = _fcColIdx++;
            var html = document.getElementById('fc-col-tpl').innerHTML.replaceAll('__CI__', ci);
            var div = document.createElement('div'); div.innerHTML = html;
            document.getElementById('fc-cols-list').appendChild(div.firstElementChild);
            _fcLinkIdx[ci] = 0;
        }
        function addFooterLink(ci) {
            if (_fcLinkIdx[ci] === undefined) _fcLinkIdx[ci] = 0;
            var li = _fcLinkIdx[ci]++;
            var html = document.getElementById('fc-link-tpl').innerHTML
                .replaceAll('__CI__', ci)
                .replaceAll('__LI__', li);
            var div = document.createElement('div'); div.innerHTML = html;
            document.getElementById('fc-links-' + ci).appendChild(div.firstElementChild);
        }
        </script>

        <!-- Campus / Endereços -->
        <div class="admin-subpanel" style="margin-top:16px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px; flex-wrap:wrap; gap:10px;">
                <h3 style="margin:0;">Campus / Endereços</h3>
                <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                    <div class="admin-infield" style="min-width:200px;">
                        <label>Texto "Como chegar"</label>
                        <input type="text" name="campus_cta_text"
                               value="<?= e($content['site']['campus_cta_text'] ?? 'Veja como chegar') ?>"
                               placeholder="Veja como chegar">
                    </div>
                    <div style="display:flex; flex-direction:column; align-items:center; gap:2px; flex-shrink:0;">
                        <label style="font-size:.65rem; font-weight:700; color:#6b7280;">Cor</label>
                        <input type="color" name="campus_cta_color"
                               value="<?= e($content['site']['campus_cta_color'] ?? '#ffffff') ?>"
                               style="width:38px; height:38px; padding:2px; border-radius:8px; border:1.5px solid #dbe3f0; cursor:pointer;">
                    </div>
                    <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addCampus()" style="margin-top:18px;">
                        <i class="bi bi-plus-circle" style="margin-right:6px;"></i> Adicionar Campus
                    </button>
                </div>
            </div>
            <div id="campus-list" style="display:flex; flex-direction:column; gap:10px;">
                <?php foreach ($content['site']['addresses'] as $ai => $addr): ?>
                <div class="campus-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:start; border:1px solid var(--line); border-radius:12px; padding:14px;">
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <div class="admin-infield">
                            <label>Nome do Campus</label>
                            <input type="text" name="addresses[<?= $ai ?>][title]" value="<?= e($addr['title']) ?>" placeholder="Ex: Campus - Várzea Grande">
                        </div>
                        <div class="admin-infield">
                            <label>Link</label>
                            <input type="text" name="addresses[<?= $ai ?>][url]" value="<?= e($addr['url']) ?>" placeholder="https://...">
                        </div>
                    </div>
                    <div class="admin-infield">
                        <label style="display: flex; flex-direction: column; gap: 4px; justify-content:center;">Endereço <small style="opacity:.55;">(uma linha por parágrafo)</small></label>
                        <textarea name="addresses[<?= $ai ?>][description]" rows="4"
                                  style="width:100%; height:100%; padding:10px 14px; border:1.5px solid #dbe3f0; border-radius:10px; font-size:.9rem; resize:vertical;"><?= htmlspecialchars($addr['description'], ENT_QUOTES) ?></textarea>
                    </div>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--danger" style="margin-top:22px;"
                            onclick="this.closest('.campus-item').remove()" title="Remover campus">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <template id="campus-tpl">
            <div class="campus-item" style="display:grid; grid-template-columns:1fr 1fr auto; gap:10px; align-items:start; border:1px solid var(--line); border-radius:12px; padding:14px;">
                <div style="display:flex; flex-direction:column; gap:8px;">
                    <div class="admin-infield">
                        <label>Nome do Campus</label>
                        <input type="text" name="addresses[__I__][title]" value="" placeholder="Ex: Campus - Cuiabá">
                    </div>
                    <div class="admin-infield">
                        <label>Link</label>
                        <input type="text" name="addresses[__I__][url]" value="" placeholder="https://...">
                    </div>
                </div>
                <div class="admin-infield">
                    <label>Endereço <small style="opacity:.55;">(uma linha por parágrafo)</small></label>
                    <textarea name="addresses[__I__][description]" rows="4"
                              style="width:100%; height:100%; padding:10px 14px; border:1.5px solid #dbe3f0; border-radius:10px; font-size:.9rem; resize:vertical;"></textarea>
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger" style="margin-top:22px;"
                        onclick="this.closest('.campus-item').remove()" title="Remover campus">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>
        <script>
        var _campusIdx = <?= count($content['site']['addresses']) ?>;
        function addCampus() {
            var tpl  = document.getElementById('campus-tpl');
            var html = tpl.innerHTML.replaceAll('__I__', _campusIdx++);
            var div  = document.createElement('div');
            div.innerHTML = html;
            document.getElementById('campus-list').appendChild(div.firstElementChild);
        }
        </script>

        <!-- Redes Sociais -->
        <div class="admin-subpanel" style="margin-top:16px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
                <h3 style="margin:0;">Redes Sociais</h3>
                <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addSocial()">
                    <i class="bi bi-plus-circle" style="margin-right:6px;"></i> Adicionar
                </button>
            </div>
            <p style="font-size:.82rem; opacity:.55; margin:0 0 12px;">Links com URL vazia não aparecem no site.</p>
            <div id="social-list" style="display:flex; flex-direction:column; gap:8px;">
                <?php
                $__socialOpts = [
                    'bi-instagram' => ['Instagram', '#E1306C'],
                    'bi-facebook'  => ['Facebook',  '#1877F2'],
                    'bi-youtube'   => ['YouTube',   '#FF0000'],
                    'bi-linkedin'  => ['LinkedIn',  '#0A66C2'],
                    'bi-twitter-x' => ['X (Twitter)', '#000000'],
                    'bi-tiktok'    => ['TikTok',    '#010101'],
                    'bi-whatsapp'  => ['WhatsApp',  '#25D366'],
                ];
                foreach (($content['site']['social_links'] ?? []) as $si => $soc): ?>
                <div class="social-item" style="display:flex; align-items:center; gap:10px; border:1px solid var(--line); border-radius:12px; padding:12px 14px;">
                    <i class="bi <?= e($soc['icon'] ?? 'bi-instagram') ?>" style="font-size:1.5rem; color:<?= e($soc['color'] ?? '#6b7280') ?>; flex-shrink:0; width:28px; text-align:center;"></i>
                    <div class="admin-infield" style="min-width:270px; flex-shrink:0;">
                        <label>Rede Social</label>
                        <select name="social_links[<?= $si ?>][icon]" onchange="socialUpdate(this)">
                            <?php foreach ($__socialOpts as $ikey => [$iLabel]): ?>
                            <option value="<?= e($ikey) ?>" <?= ($soc['icon'] ?? '') === $ikey ? 'selected' : '' ?>><?= e($iLabel) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="admin-infield" style="flex-shrink:0;">
                        <label>Cor</label>
                        <input type="color" name="social_links[<?= $si ?>][color]" value="<?= e($soc['color'] ?? '#6b7280') ?>"
                               style="height:38px;padding:2px 4px;width:52px;" onchange="socialUpdate(this)">
                    </div>
                    <input type="hidden" name="social_links[<?= $si ?>][label]" value="<?= e($soc['label'] ?? '') ?>">
                    <div class="admin-infield" style="flex:1;">
                        <label>URL</label>
                        <input type="text" name="social_links[<?= $si ?>][url]" value="<?= e($soc['url'] ?? '') ?>" placeholder="https://...">
                    </div>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--danger" style="margin-top:18px; flex-shrink:0;"
                            onclick="this.closest('.social-item').remove()" title="Remover">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <template id="social-tpl">
            <div class="social-item" style="display:flex; align-items:center; gap:10px; border:1px solid var(--line); border-radius:12px; padding:12px 14px;">
                <i class="bi bi-instagram" style="font-size:1.5rem; color:#E1306C; flex-shrink:0; width:28px; text-align:center;"></i>
                <div class="admin-infield" style="min-width:270px; flex-shrink:0;">
                    <label>Rede Social</label>
                    <select name="social_links[__I__][icon]" onchange="socialUpdate(this)">
                        <option value="bi-instagram">Instagram</option>
                        <option value="bi-facebook">Facebook</option>
                        <option value="bi-youtube">YouTube</option>
                        <option value="bi-linkedin">LinkedIn</option>
                        <option value="bi-twitter-x">X (Twitter)</option>
                        <option value="bi-tiktok">TikTok</option>
                        <option value="bi-whatsapp">WhatsApp</option>
                    </select>
                </div>
                <div class="admin-infield" style="flex-shrink:0;">
                    <label>Cor</label>
                    <input type="color" name="social_links[__I__][color]" value="#E1306C"
                           style="height:38px;padding:2px 4px;width:52px;" onchange="socialUpdate(this)">
                </div>
                <input type="hidden" name="social_links[__I__][label]" value="Instagram">
                <div class="admin-infield" style="flex:1;">
                    <label>URL</label>
                    <input type="text" name="social_links[__I__][url]" value="" placeholder="https://...">
                </div>
                <button type="button" class="admin-btn admin-btn--icon admin-btn--danger" style="margin-top:18px; flex-shrink:0;"
                        onclick="this.closest('.social-item').remove()" title="Remover">
                    <i class="bi bi-trash3-fill"></i>
                </button>
            </div>
        </template>
        <script>
        var _socialIdx = <?= count($content['site']['social_links'] ?? []) ?>;
        var _socialData = {
            'bi-instagram': ['Instagram', '#E1306C'],
            'bi-facebook':  ['Facebook',  '#1877F2'],
            'bi-youtube':   ['YouTube',   '#FF0000'],
            'bi-linkedin':  ['LinkedIn',  '#0A66C2'],
            'bi-twitter-x': ['X (Twitter)', '#000000'],
            'bi-tiktok':    ['TikTok',    '#010101'],
            'bi-whatsapp':  ['WhatsApp',  '#25D366'],
        };
        function addSocial() {
            var tpl  = document.getElementById('social-tpl');
            var html = tpl.innerHTML.replaceAll('__I__', _socialIdx++);
            var div  = document.createElement('div');
            div.innerHTML = html;
            document.getElementById('social-list').appendChild(div.firstElementChild);
        }
        function socialUpdate(el) {
            var item  = el.closest('.social-item');
            var sel   = item.querySelector('select');
            var color = item.querySelector('input[type="color"]');
            var label = item.querySelector('input[type="hidden"]');
            var icon  = item.querySelector('i.bi');
            var info  = _socialData[sel.value];
            if (el.tagName === 'SELECT' && info) {
                color.value = info[1];
                if (label) label.value = info[0];
            }
            if (icon) {
                icon.className = 'bi ' + sel.value;
                icon.style.color = color.value;
            }
        }
        </script>

    </section>

    <!-- ── Customizações Avançadas ───────────────────────────────── -->
    <section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
        <div class="admin-panel__header">
            <h2>Customizações Avançadas</h2>
            <p style="margin:4px 0 0; font-size:.88rem; opacity:.65;">CSS/SCSS customizado e HTML injetado no site público (plugins, analytics, acessibilidade).</p>
        </div>

        <!-- CSS / SCSS -->
        <div class="admin-field" style="margin-bottom:24px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                <label style="font-size:.8rem; font-weight:700; color:#374151;">CSS / SCSS Customizado</label>
                <small style="opacity:.5; font-size:.75rem;">Suporta variáveis, nesting, mixins, funções SCSS. Compilado automaticamente.</small>
            </div>
            <textarea name="custom_scss"
                      style="width:100%; min-height:260px; font-family:'Fira Code','Cascadia Code','Courier New',monospace; font-size:.85rem; line-height:1.6; padding:16px; border:1px solid #dbe3f0; border-radius:12px; background:#1e1e2e; color:#cdd6f4; resize:vertical; tab-size:2;"
                      placeholder="// Escreva seu SCSS aqui&#10;:root { --primary: #001263; }&#10;.header { background: var(--primary); }"
                      spellcheck="false"><?= htmlspecialchars($customScss ?? '', ENT_QUOTES) ?></textarea>
        </div>

        <!-- HTML no <head> -->
        <div class="admin-field" style="margin-bottom:24px;">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                <label style="font-size:.8rem; font-weight:700; color:#374151;">HTML no <code>&lt;head&gt;</code></label>
                <small style="opacity:.5; font-size:.75rem;">Google Analytics, GTM, Meta Pixel, fontes, meta tags — injetado dentro do <code>&lt;head&gt;</code> de todas as páginas.</small>
            </div>
            <textarea name="custom_head_html"
                      style="width:100%; min-height:160px; font-family:'Fira Code','Cascadia Code','Courier New',monospace; font-size:.85rem; line-height:1.6; padding:16px; border:1px solid #dbe3f0; border-radius:12px; background:#1e1e2e; color:#cdd6f4; resize:vertical; tab-size:2;"
                      placeholder="<!-- Google Analytics -->&#10;<script async src=&quot;https://www.googletagmanager.com/gtag/js?id=G-XXXXXX&quot;></script>"
                      spellcheck="false"><?= htmlspecialchars($customHeadHtml ?? '', ENT_QUOTES) ?></textarea>
        </div>

        <!-- HTML antes de </body> -->
        <div class="admin-field">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:6px;">
                <label style="font-size:.8rem; font-weight:700; color:#374151;">HTML antes de <code>&lt;/body&gt;</code></label>
                <small style="opacity:.5; font-size:.75rem;">VLibras, chatbots, widgets de acessibilidade — injetado antes de <code>&lt;/body&gt;</code> em todas as páginas.</small>
            </div>
            <textarea name="custom_body_html"
                      style="width:100%; min-height:160px; font-family:'Fira Code','Cascadia Code','Courier New',monospace; font-size:.85rem; line-height:1.6; padding:16px; border:1px solid #dbe3f0; border-radius:12px; background:#1e1e2e; color:#cdd6f4; resize:vertical; tab-size:2;"
                      placeholder="<!-- VLibras -->&#10;<div vw class=&quot;enabled&quot;>&#10;  <div vw-access-button class=&quot;active&quot;></div>&#10;  <div vw-plugin-wrapper>&#10;    <div class=&quot;vw-plugin-top-wrapper&quot;></div>&#10;  </div>&#10;</div>&#10;<script src=&quot;https://vlibras.gov.br/app/vlibras-plugin.js&quot;></script>&#10;<script>new window.VLibras.Widget('https://vlibras.gov.br/app');</script>"
                      spellcheck="false"><?= htmlspecialchars($customBodyHtml ?? '', ENT_QUOTES) ?></textarea>
        </div>
    </section>

</form>

<!-- ── Forms externos para CRUD de Formatos (fora do form principal) ── -->
<!-- Form compartilhado para toggle e delete (sem arquivo) -->
<form id="_mf-simple" method="post" action="modalities.php" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" id="_mf-action">
    <input type="hidden" name="id"     id="_mf-id">
</form>

<!-- Form de criação (com upload) -->
<form id="fmt-create-form" method="post" action="modalities.php" enctype="multipart/form-data" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="create">
</form>

<!-- Um form de edição por formato (com upload) -->
<?php foreach ($modalityList as $m): ?>
<form id="fmt-edit-ext-<?= (int)$m['id'] ?>" method="post" action="modalities.php" enctype="multipart/form-data" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="update">
    <input type="hidden" name="id"     value="<?= (int)$m['id'] ?>">
</form>
<?php endforeach; ?>

<script>
function toggleEl(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
function updateFilterColor(idx) {
    var elColor  = document.getElementById('why-color-'  + idx);
    var elR      = document.getElementById('why-r-'      + idx);
    var elG      = document.getElementById('why-g-'      + idx);
    var elB      = document.getElementById('why-b-'      + idx);
    var elA      = document.getElementById('why-a-'      + idx);
    var elHidden = document.getElementById('why-filter-' + idx);
    if (!elHidden) return;

    // If color picker changed, update RGB inputs from hex
    if (document.activeElement === elColor && elColor) {
        var h = elColor.value.replace('#','');
        if (elR) elR.value = parseInt(h.substring(0,2),16);
        if (elG) elG.value = parseInt(h.substring(2,4),16);
        if (elB) elB.value = parseInt(h.substring(4,6),16);
    }
    // If any RGB input changed, update color picker from RGB
    if (document.activeElement === elR || document.activeElement === elG || document.activeElement === elB) {
        var r = Math.min(255, Math.max(0, parseInt(elR ? elR.value : 10) || 0));
        var g = Math.min(255, Math.max(0, parseInt(elG ? elG.value : 20) || 0));
        var b = Math.min(255, Math.max(0, parseInt(elB ? elB.value : 90) || 0));
        if (elColor) elColor.value = '#' + r.toString(16).padStart(2,'0') + g.toString(16).padStart(2,'0') + b.toString(16).padStart(2,'0');
    }
    // Build rgba value
    var r2 = Math.min(255, Math.max(0, parseInt(elR ? elR.value : 10) || 0));
    var g2 = Math.min(255, Math.max(0, parseInt(elG ? elG.value : 20) || 0));
    var b2 = Math.min(255, Math.max(0, parseInt(elB ? elB.value : 90) || 0));
    var a2 = Math.min(100, Math.max(0, parseInt(elA ? elA.value : 62) || 0));
    elHidden.value = 'rgba(' + r2 + ',' + g2 + ',' + b2 + ',' + (a2/100).toFixed(2) + ')';
}
function fmtSimple(action, id) {
    document.getElementById('_mf-action').value = action;
    document.getElementById('_mf-id').value = id;
    document.getElementById('_mf-simple').submit();
}
function fmtDelete(id, title) {
    if (!confirm('Excluir "' + title + '"?')) return;
    fmtSimple('delete', id);
}
</script>

<button type="submit" form="content-form" class="fab-save" title="Salvar Conteúdo">
    <i class="bi bi-floppy2-fill"></i>
    <span class="fab-save__text">Salvar Conteúdo</span>
</button>

<script>
(function () {
    var STORAGE_KEY = 'cms_content_panels';
    var saved = {};
    try { saved = JSON.parse(localStorage.getItem(STORAGE_KEY) || '{}'); } catch(e) {}

    document.querySelectorAll('.admin-panel--collapsible').forEach(function (panel, idx) {
        var header = panel.querySelector(':scope > .admin-panel__header');
        if (!header) return;

        /* ── Adiciona ícone chevron ── */
        var chevron = document.createElement('i');
        chevron.className = 'bi bi-chevron-down panel-chevron';
        header.appendChild(chevron);

        function updateChevron() {
            var collapsed = panel.classList.contains('admin-panel--collapsed');
            chevron.className = 'bi ' + (collapsed ? 'bi-chevron-down' : 'bi-chevron-up') + ' panel-chevron';
        }
        updateChevron();

        /* ── Envolve o conteúdo abaixo do header num __body ── */
        var body = document.createElement('div');
        body.className = 'admin-panel__body';
        var children = Array.from(panel.children);
        var pastHeader = false;
        children.forEach(function (child) {
            if (pastHeader) body.appendChild(child);
            if (child === header) pastHeader = true;
        });
        panel.appendChild(body);

        /* ── Restaura estado salvo (padrão: collapsed) ── */
        var key = 'p' + idx;
        var isOpen = saved[key] === true;
        if (isOpen) panel.classList.remove('admin-panel--collapsed');

        /* ── Toggle ao clicar ── */
        header.addEventListener('click', function (e) {
            if (e.target.closest('input,select,textarea,button,label')) return;
            var collapsed = panel.classList.toggle('admin-panel--collapsed');
            updateChevron();
            saved[key] = !collapsed;
            try { localStorage.setItem(STORAGE_KEY, JSON.stringify(saved)); } catch(e) {}
        });
    });
})();
</script>
<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

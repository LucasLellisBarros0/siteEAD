<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<h1 class="admin-page-title">Atendimento</h1>

<!-- ── Configuração do formulário de e-mail ──────────────── -->
<?php
    $cf       = $content['site']['contact_form'] ?? [];
    $cfEmails = $content['site']['contact_emails'] ?? [];
?>
<section class="admin-panel" style="margin-bottom:24px;">
    <div class="admin-panel__header">
        <h2>Formulário de Contato</h2>
        <label class="admin-toggle">
            <input type="checkbox" name="form_enabled" form="cfg-form" value="1" <?= !empty($cf['enabled']) ? 'checked' : '' ?>>
            <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
            <span class="admin-toggle__label">Exibir formulário no site</span>
        </label>
    </div>
    <form method="post" id="cfg-form">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_config">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:20px;">
            <div class="admin-infield">
                <label>Título do formulário</label>
                <input type="text" name="form_title" value="<?= e($cf['title'] ?? 'Envie uma mensagem') ?>" placeholder="Envie uma mensagem">
            </div>
            <div class="admin-infield">
                <label>Subtítulo</label>
                <input type="text" name="form_subtitle" value="<?= e($cf['subtitle'] ?? '') ?>" placeholder="Texto descritivo abaixo do título">
            </div>
        </div>
        <div class="admin-subpanel">
            <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:12px;">
                <h3 style="margin:0;">E-mails destinatários</h3>
                <button type="button" class="admin-btn admin-btn--success admin-btn--sm" onclick="addEmailRow()">
                    <i class="bi bi-plus-circle"></i> Adicionar e-mail
                </button>
            </div>
            <div id="email-list" style="display:flex; flex-direction:column; gap:8px;">
                <?php foreach ($cfEmails as $emailVal): ?>
                <div class="email-row" style="display:flex; gap:8px; align-items:center;">
                    <div class="admin-infield" style="flex:1; margin:0;">
                        <input type="email" name="contact_emails[]" value="<?= e($emailVal) ?>" placeholder="destinatario@exemplo.com">
                    </div>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                            onclick="this.closest('.email-row').remove()" title="Remover">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endforeach; ?>
                <?php if (empty($cfEmails)): ?>
                <p style="opacity:.5; font-size:.85rem; margin:0;">Nenhum e-mail cadastrado.</p>
                <?php endif; ?>
            </div>
        </div>
    </form>
    <div class="admin-actions-row" style="margin-top:16px;">
        <button type="submit" form="cfg-form" class="admin-btn admin-btn--primary"><i class="bi bi-floppy"></i></button>
        <a href="/contact" target="_blank" class="admin-btn admin-btn--secondary"><i class="bi bi-box-arrow-up-right"></i></a>
    </div>
</section>

<!-- ── Cards ──────────────────────────────────────────────── -->
<?php $regularCards = array_values(array_filter($cardList, fn($c) => empty($c['show_tutors']))); ?>
<div style="display:flex; align-items:center; gap:12px; margin-bottom:20px; padding:12px 18px; background:#eef2ff; border-radius:12px; font-size:.88rem; color:#3730a3;">
    <i class="bi bi-telephone-fill"></i>
    <div>
        <strong><?= count($regularCards) ?> <?= count($regularCards) !== 1 ? 'canais' : 'canal' ?> de atendimento cadastrado<?= count($regularCards) !== 1 ? 's' : '' ?>.</strong>
        Cada card pode ter múltiplos telefones e WhatsApps. Ao clicar abre painel com detalhes.
    </div>
    <button class="admin-btn admin-btn--success" style="margin-left:auto; white-space:nowrap;" onclick="toggleEl('form-new')">
        + Novo card
    </button>
</div>

<?php foreach ($regularCards as $c): ?>
<?php
    $isActive  = (bool)($c['active'] ?? 1);
    $phones    = $c['phones']    ?? [];
    $whatsapps = $c['whatsapps'] ?? [];
    $emails    = $c['emails']    ?? [];
    $summary   = implode(' · ', array_filter([
        count($phones)    ? count($phones)    . ' tel.'    : '',
        count($whatsapps) ? count($whatsapps) . ' WhatsApp' : '',
        count($emails)    ? count($emails)    . ' e-mail'   : '',
    ]));
?>
<section class="admin-panel" style="margin-bottom:14px;">
    <div class="admin-panel__header">
        <div style="display:flex; align-items:center; gap:14px; cursor:pointer; flex:1;" onclick="toggleEdit(<?= (int)$c['id'] ?>)">
            <?php if ($contactModel->hasImage((int)$c['id'])): ?>
                <img src="/contact-image?id=<?= (int)$c['id'] ?>"
                     style="width:72px; height:72px; object-fit:cover; border-radius:10px; flex-shrink:0; <?= !$isActive ? 'opacity:.4;' : '' ?>">
            <?php else: ?>
                <div style="width:72px; height:72px; background:#e0e4f0; border-radius:10px; display:grid; place-items:center; font-size:.7rem; color:#888;">sem img</div>
            <?php endif; ?>
            <div>
                <h2 style="margin:0; <?= !$isActive ? 'opacity:.5;' : '' ?>"><?= e($c['title']) ?></h2>
                <small style="opacity:.55;">
                    <?= $summary ?: 'Sem contatos' ?>
                    &nbsp;·&nbsp; Ordem: <?= (int)$c['sort_order'] ?>
                    &nbsp;·&nbsp;
                    <span class="admin-badge <?= $isActive ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                        <?= $isActive ? '<i class="bi bi-check-circle"></i>' : '<i class="bi bi-x-circle"></i>' ?>
                    </span>
                </small>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button class="admin-btn admin-btn--icon <?= $isActive ? 'admin-btn--warning' : 'admin-btn--success' ?>"
                        type="submit" title="<?= $isActive ? 'Desativar' : 'Ativar' ?>">
                    <?php if ($isActive): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <?php endif; ?>
                </button>
            </form>
            <span style="font-size:.8rem; opacity:.5; cursor:pointer;" onclick="toggleEdit(<?= (int)$c['id'] ?>)">▼</span>
        </div>
    </div>

    <div id="edit-<?= (int)$c['id'] ?>" style="display:<?= ($editId === (int)$c['id']) ? 'block' : 'none' ?>; padding:20px 0 0;">
        <form method="post" enctype="multipart/form-data" id="form-edit-<?= (int)$c['id'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">

            <!-- Imagem + título + ordem + status -->
            <div style="display:flex; gap:16px; align-items:flex-end;">
                <div style="display:flex; flex-direction:column; gap:6px; align-items:center; flex-shrink:0;">
                    <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem do Card</span>
                    <label class="admin-img-upload__preview" style="width:120px; height:120px; border-radius:14px;" title="Upload imagem de fundo">
                        <?php if ($contactModel->hasImage((int)$c['id'])): ?>
                            <img src="/contact-image?id=<?= (int)$c['id'] ?>" alt="" style="object-fit:cover;">
                        <?php else: ?>
                            <i class="bi bi-image"></i>
                        <?php endif; ?>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
                <div style="flex:1; display:flex; flex-direction:column; gap:10px;">
                    <div class="admin-infield">
                        <label>Título do card</label>
                        <input type="text" name="title" value="<?= e($c['title']) ?>" required placeholder="Ex: CDEAD">
                    </div>
                    <div style="display:flex; gap:10px;">
                        <div class="admin-infield" style="width:210px;">
                            <label>Ordem</label>
                            <input type="number" name="sort_order" value="<?= (int)$c['sort_order'] ?>" min="0" style="text-align:center;">
                        </div>
                        <div class="admin-infield" style="flex:1;">
                            <label>Status</label>
                            <select name="active">
                                <option value="1" <?= $isActive ? 'selected' : '' ?>>Ativo</option>
                                <option value="0" <?= !$isActive ? 'selected' : '' ?>>Inativo</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Telefones, WhatsApps e E-mails -->
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:12px; margin-top:18px; padding-top:18px; border-top:1px solid #e5e7eb;">
                <!-- Telefones -->
                <div style="background:#f5f6ff; border:1px solid #dde0f5; border-radius:12px; padding:14px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                        <p style="font-size:.75rem; font-weight:700; color:#4f46e5; text-transform:uppercase; letter-spacing:.06em; margin:0;">
                            <i class="bi bi-telephone-fill" style="margin-right:5px;"></i>Telefones
                        </p>
                        <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                                onclick="addContactRow(this, 'phones', 'Ex: (65) 3688-6124')">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                    <div class="contact-number-list" style="display:flex; flex-direction:column; gap:6px;">
                        <?php foreach ($phones as $ph): ?>
                        <div style="display:flex; gap:6px;">
                            <input class="admin-infield__input" type="text" name="phones[]"
                                   value="<?= e($ph) ?>" placeholder="Ex: (65) 3688-6124" style="flex:1;">
                            <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                                    onclick="this.parentElement.remove()" title="Remover">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($phones)): ?>
                        <p class="contact-empty-hint" style="font-size:.8rem; opacity:.5; margin:0;">Nenhum telefone.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- WhatsApps -->
                <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:14px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                        <p style="font-size:.75rem; font-weight:700; color:#16a34a; text-transform:uppercase; letter-spacing:.06em; margin:0;">
                            <i class="bi bi-whatsapp" style="margin-right:5px;"></i>WhatsApp
                        </p>
                        <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                                onclick="addContactRow(this, 'whatsapps', 'Ex: (65) 99999-9999')">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                    <div class="contact-number-list" style="display:flex; flex-direction:column; gap:6px;">
                        <?php foreach ($whatsapps as $wa): ?>
                        <div style="display:flex; gap:6px;">
                            <input class="admin-infield__input" type="text" name="whatsapps[]"
                                   value="<?= e($wa) ?>" placeholder="Ex: (65) 99999-9999" style="flex:1;">
                            <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                                    onclick="this.parentElement.remove()" title="Remover">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($whatsapps)): ?>
                        <p class="contact-empty-hint" style="font-size:.8rem; opacity:.5; margin:0;">Nenhum WhatsApp.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- E-mails -->
                <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:12px; padding:14px;">
                    <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                        <p style="font-size:.75rem; font-weight:700; color:#0891b2; text-transform:uppercase; letter-spacing:.06em; margin:0;">
                            <i class="bi bi-envelope-fill" style="margin-right:5px;"></i>E-mails
                        </p>
                        <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                                onclick="addContactRow(this, 'emails', 'Ex: atendimento@univag.edu.br')">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                    <div class="contact-number-list" style="display:flex; flex-direction:column; gap:6px;">
                        <?php foreach ($emails as $em): ?>
                        <div style="display:flex; gap:6px;">
                            <input class="admin-infield__input" type="email" name="emails[]"
                                   value="<?= e($em) ?>" placeholder="Ex: atendimento@univag.edu.br" style="flex:1;">
                            <button type="button" class="admin-btn admin-btn--icon admin-btn--danger"
                                    onclick="this.parentElement.remove()" title="Remover">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                        <?php endforeach; ?>
                        <?php if (empty($emails)): ?>
                        <p class="contact-empty-hint" style="font-size:.8rem; opacity:.5; margin:0;">Nenhum e-mail.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Detalhes do painel -->
            <div style="margin-top:18px; padding-top:18px; border-top:1px solid #e5e7eb;">
                <p style="font-size:.75rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.06em; margin:0 0 14px;">
                    Painel de detalhes (exibido ao clicar no card)
                </p>
                <!-- Foto + Horário + Endereço na mesma linha -->
                <div style="display:grid; grid-template-columns:auto 1fr 1fr; gap:16px; align-items:start; margin-bottom:14px;">
                    <div style="display:flex; flex-direction:column; gap:6px; align-items:center;">
                        <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Foto do Local</span>
                        <label class="admin-img-upload__preview" style="width:130px; height:100px; border-radius:10px;" title="Upload foto do local">
                            <?php if ($contactModel->hasLocalImage((int)$c['id'])): ?>
                                <img src="/contact-image?type=local&id=<?= (int)$c['id'] ?>" alt="" style="object-fit:cover;">
                            <?php else: ?>
                                <i class="bi bi-image"></i>
                            <?php endif; ?>
                            <input type="file" name="local_image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <?php if ($contactModel->hasLocalImage((int)$c['id'])): ?>
                        <form method="post" onsubmit="return confirm('Remover a foto do local?')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="clear_local_image">
                            <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                            <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm" style="width:130px;">
                                <i class="bi bi-trash3-fill"></i> Remover foto
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                    <div class="admin-infield">
                        <label>Horário de Atendimento</label>
                        <textarea name="hours" rows="3" placeholder="Ex: Seg a Sex: 8h às 18h&#10;Sábado: 8h às 12h"><?= e($c['hours'] ?? '') ?></textarea>
                    </div>
                    <div class="admin-infield">
                        <label>Endereço / Localização</label>
                        <textarea name="address" rows="3" placeholder="Ex: Av. Dom Aquino, 2001&#10;Centro, Cuiabá/MT"><?= e($c['address'] ?? '') ?></textarea>
                    </div>
                </div>
                <!-- Maps URL largura total -->
                <div class="admin-infield">
                    <label>URL do Google Maps <span style="font-weight:400; opacity:.6;">(atributo src do iframe)</span></label>
                    <input type="text" name="maps_embed" value="<?= e($c['maps_embed'] ?? '') ?>"
                           placeholder="https://www.google.com/maps/embed?pb=...">
                    <small style="display:block; margin-top:5px; font-size:.75rem; color:#9ca3af;">
                        Google Maps → Compartilhar → Incorporar mapa → copie somente o valor do atributo <code>src=""</code>
                    </small>
                </div>

                <!-- ── Ícones e Cores ──────────────────────────────── -->
                <div style="margin-top:18px; padding-top:18px; border-top:1px solid #e5e7eb;">
                    <p style="font-size:.75rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.06em; margin:0 0 14px;">
                        <i class="bi bi-palette-fill" style="margin-right:5px;"></i>Ícones e Cores
                    </p>
                    <?php
                    $__icSecs = [
                        'hours'    => ['label' => 'Horário',  'defIcon' => 'bi-clock-fill',    'defColor' => '#6366f1'],
                        'phone'    => ['label' => 'Telefone', 'defIcon' => 'bi-telephone-fill', 'defColor' => '#1d23b8'],
                        'whatsapp' => ['label' => 'WhatsApp', 'defIcon' => 'bi-whatsapp',       'defColor' => '#25d366'],
                        'email'    => ['label' => 'E-mail',   'defIcon' => 'bi-envelope-fill',  'defColor' => '#fd429f'],
                        'address'  => ['label' => 'Endereço', 'defIcon' => 'bi-geo-alt-fill',   'defColor' => '#ef4444'],
                    ];
                    $__ic  = $c['icon_config'] ?? [];
                    $__sfx = (string)(int)$c['id'];
                    ?>
                    <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:10px;">
                        <?php foreach ($__icSecs as $__k => $__f):
                            $__curIcon  = $__ic[$__k]['icon']  ?? $__f['defIcon'];
                            $__curColor = $__ic[$__k]['color'] ?? $__f['defColor'];
                        ?>
                        <div style="display:flex;flex-direction:column;gap:7px;align-items:center;padding:12px 8px;background:#f8f9fa;border:1px solid #e5e7eb;border-radius:10px;">
                            <div id="icprev-<?= $__k ?>-<?= $__sfx ?>"
                                 style="width:38px;height:38px;border-radius:50%;background:<?= e($__curColor) ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.05rem;flex-shrink:0;">
                                <i class="bi <?= e($__curIcon) ?>"></i>
                            </div>
                            <span style="font-size:.68rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;"><?= $__f['label'] ?></span>
                            <input type="text" name="icon_<?= $__k ?>"
                                   value="<?= e($__curIcon) ?>"
                                   list="iclist"
                                   placeholder="bi-clock-fill"
                                   style="width:100%;font-size:.7rem;text-align:center;border:1px solid #d1d5db;border-radius:6px;padding:3px 6px;"
                                   oninput="icPrev('<?= $__k ?>','<?= $__sfx ?>')">
                            <input type="color" name="color_<?= $__k ?>"
                                   value="<?= e($__curColor) ?>"
                                   style="width:100%;height:26px;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;padding:1px;"
                                   oninput="icPrev('<?= $__k ?>','<?= $__sfx ?>')">
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        </form>
        <div class="admin-actions-row" style="margin-top:12px;">
            <button type="submit" form="form-edit-<?= (int)$c['id'] ?>" class="admin-btn admin-btn--primary"><i class="bi bi-floppy"></i></button>
            <form method="post" style="display:inline;"
                  onsubmit="return confirm('Excluir o card \'<?= e(addslashes($c['title'])) ?>\'?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$c['id'] ?>">
                <button type="submit" class="admin-btn admin-btn--danger"><i class="bi bi-trash"></i></button>
            </form>
        </div>
    </div>
</section>
<?php endforeach; ?>

<?php if (empty($regularCards)): ?>
<div style="text-align:center; padding:40px; opacity:.5;">Nenhum card cadastrado ainda.</div>
<?php endif; ?>

<!-- ── Novo card ──────────────────────────────────────────── -->
<section class="admin-panel" id="form-new" style="display:none; margin-top:24px;">
    <div class="admin-panel__header"><h2>Novo card</h2></div>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <!-- Imagem + configurações básicas -->
        <div style="display:grid; grid-template-columns:auto 1fr 100px 150px; gap:16px; align-items:end;">
            <div style="display:flex; flex-direction:column; gap:6px; align-items:center;">
                <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem do Card</span>
                <label class="admin-img-upload__preview" style="width:120px; height:120px; border-radius:14px;" title="Upload imagem de fundo">
                    <i class="bi bi-image"></i>
                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                </label>
            </div>
            <div class="admin-infield">
                <label>Título do card</label>
                <input type="text" name="title" required placeholder="Ex: CDEAD">
            </div>
            <div class="admin-infield">
                <label>Ordem</label>
                <input type="number" name="sort_order" value="<?= count($regularCards) ?>" min="0">
            </div>
            <div class="admin-infield">
                <label>Status</label>
                <select name="active">
                    <option value="1">Ativo</option>
                    <option value="0">Inativo</option>
                </select>
            </div>
        </div>

        <!-- Telefones, WhatsApps e E-mails -->
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:16px; margin-top:18px; padding-top:18px; border-top:1px solid #e5e7eb;">
            <!-- Telefones -->
            <div style="background:#f5f6ff; border:1px solid #dde0f5; border-radius:12px; padding:14px;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                    <p style="font-size:.75rem; font-weight:700; color:#4f46e5; text-transform:uppercase; letter-spacing:.06em; margin:0;">
                        <i class="bi bi-telephone-fill" style="margin-right:5px;"></i>Telefones
                    </p>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="addContactRow(this, 'phones', 'Ex: (65) 3688-6124')">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <div class="contact-number-list" style="display:flex; flex-direction:column; gap:6px;">
                    <p class="contact-empty-hint" style="font-size:.8rem; opacity:.5; margin:0;">Nenhum telefone.</p>
                </div>
            </div>

            <!-- WhatsApps -->
            <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:12px; padding:14px;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                    <p style="font-size:.75rem; font-weight:700; color:#16a34a; text-transform:uppercase; letter-spacing:.06em; margin:0;">
                        <i class="bi bi-whatsapp" style="margin-right:5px;"></i>WhatsApp
                    </p>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="addContactRow(this, 'whatsapps', 'Ex: (65) 99999-9999')">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <div class="contact-number-list" style="display:flex; flex-direction:column; gap:6px;">
                    <p class="contact-empty-hint" style="font-size:.8rem; opacity:.5; margin:0;">Nenhum WhatsApp.</p>
                </div>
            </div>

            <!-- E-mails -->
            <div style="background:#f0f9ff; border:1px solid #bae6fd; border-radius:12px; padding:14px;">
                <div style="display:flex; align-items:center; justify-content:space-between; margin-bottom:10px;">
                    <p style="font-size:.75rem; font-weight:700; color:#0891b2; text-transform:uppercase; letter-spacing:.06em; margin:0;">
                        <i class="bi bi-envelope-fill" style="margin-right:5px;"></i>E-mails
                    </p>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="addContactRow(this, 'emails', 'Ex: atendimento@univag.edu.br')">
                        <i class="bi bi-plus-lg"></i>
                    </button>
                </div>
                <div class="contact-number-list" style="display:flex; flex-direction:column; gap:6px;">
                    <p class="contact-empty-hint" style="font-size:.8rem; opacity:.5; margin:0;">Nenhum e-mail.</p>
                </div>
            </div>
        </div>

        <!-- Detalhes do painel -->
        <div style="margin-top:18px; padding-top:18px; border-top:1px solid #e5e7eb;">
            <p style="font-size:.75rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.06em; margin:0 0 14px;">
                Painel de detalhes (exibido ao clicar no card)
            </p>
            <!-- Foto + Horário + Endereço na mesma linha -->
            <div style="display:grid; grid-template-columns:auto 1fr 1fr; gap:16px; align-items:start; margin-bottom:14px;">
                <div style="display:flex; flex-direction:column; gap:6px; align-items:center;">
                    <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Foto do Local</span>
                    <label class="admin-img-upload__preview" style="width:130px; height:100px; border-radius:10px;">
                        <i class="bi bi-image"></i>
                        <input type="file" name="local_image" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
                <div class="admin-infield">
                    <label>Horário de Atendimento</label>
                    <textarea name="hours" rows="3" placeholder="Ex: Seg a Sex: 8h às 18h&#10;Sábado: 8h às 12h"></textarea>
                </div>
                <div class="admin-infield">
                    <label>Endereço / Localização</label>
                    <textarea name="address" rows="3" placeholder="Ex: Av. Dom Aquino, 2001&#10;Centro, Cuiabá/MT"></textarea>
                </div>
            </div>
            <!-- Maps URL largura total -->
            <div class="admin-infield">
                <label>URL do Google Maps <span style="font-weight:400; opacity:.6;">(atributo src do iframe)</span></label>
                <input type="text" name="maps_embed" placeholder="https://www.google.com/maps/embed?pb=...">
                <small style="display:block; margin-top:5px; font-size:.75rem; color:#9ca3af;">
                    Google Maps → Compartilhar → Incorporar mapa → copie somente o valor do atributo <code>src=""</code>
                </small>
            </div>

            <!-- ── Ícones e Cores ──────────────────────────────── -->
            <div style="margin-top:18px; padding-top:18px; border-top:1px solid #e5e7eb;">
                <p style="font-size:.75rem; font-weight:700; color:#6b7280; text-transform:uppercase; letter-spacing:.06em; margin:0 0 14px;">
                    <i class="bi bi-palette-fill" style="margin-right:5px;"></i>Ícones e Cores
                </p>
                <?php
                $__icSecsN = [
                    'hours'    => ['label' => 'Horário',  'defIcon' => 'bi-clock-fill',    'defColor' => '#6366f1'],
                    'phone'    => ['label' => 'Telefone', 'defIcon' => 'bi-telephone-fill', 'defColor' => '#1d23b8'],
                    'whatsapp' => ['label' => 'WhatsApp', 'defIcon' => 'bi-whatsapp',       'defColor' => '#25d366'],
                    'email'    => ['label' => 'E-mail',   'defIcon' => 'bi-envelope-fill',  'defColor' => '#fd429f'],
                    'address'  => ['label' => 'Endereço', 'defIcon' => 'bi-geo-alt-fill',   'defColor' => '#ef4444'],
                ];
                ?>
                <div style="display:grid; grid-template-columns:repeat(5,1fr); gap:10px;">
                    <?php foreach ($__icSecsN as $__k => $__f): ?>
                    <div style="display:flex;flex-direction:column;gap:7px;align-items:center;padding:12px 8px;background:#f8f9fa;border:1px solid #e5e7eb;border-radius:10px;">
                        <div id="icprev-<?= $__k ?>-new"
                             style="width:38px;height:38px;border-radius:50%;background:<?= e($__f['defColor']) ?>;display:flex;align-items:center;justify-content:center;color:#fff;font-size:1.05rem;flex-shrink:0;">
                            <i class="bi <?= e($__f['defIcon']) ?>"></i>
                        </div>
                        <span style="font-size:.68rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.04em;"><?= $__f['label'] ?></span>
                        <input type="text" name="icon_<?= $__k ?>"
                               value="<?= e($__f['defIcon']) ?>"
                               list="iclist"
                               placeholder="bi-clock-fill"
                               style="width:100%;font-size:.7rem;text-align:center;border:1px solid #d1d5db;border-radius:6px;padding:3px 6px;"
                               oninput="icPrev('<?= $__k ?>','new')">
                        <input type="color" name="color_<?= $__k ?>"
                               value="<?= e($__f['defColor']) ?>"
                               style="width:100%;height:26px;border:1px solid #d1d5db;border-radius:6px;cursor:pointer;padding:1px;"
                               oninput="icPrev('<?= $__k ?>','new')">
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="admin-actions-row" style="margin-top:16px;">
            <button type="submit" class="admin-btn admin-btn--success">Criar card</button>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('form-new')">Cancelar</button>
        </div>
    </form>
</section>

<script>
function addEmailRow() {
    var list  = document.getElementById('email-list');
    var empty = list.querySelector('p');
    if (empty) empty.remove();
    var row = document.createElement('div');
    row.className = 'email-row';
    row.style.cssText = 'display:flex;gap:8px;align-items:center;';
    row.innerHTML = '<div class="admin-infield" style="flex:1;margin:0;">'
        + '<input type="email" name="contact_emails[]" placeholder="destinatario@exemplo.com">'
        + '</div>'
        + '<button type="button" class="admin-btn admin-btn--icon admin-btn--danger" onclick="this.closest(\'.email-row\').remove()" title="Remover">'
        + '<i class="bi bi-trash3-fill"></i></button>';
    list.appendChild(row);
    row.querySelector('input').focus();
}

function addContactRow(btn, fieldName, placeholder) {
    var list  = btn.closest('div').nextElementSibling;
    var empty = list.querySelector('.contact-empty-hint');
    if (empty) empty.remove();
    var row = document.createElement('div');
    row.style.cssText = 'display:flex;gap:6px;';
    row.innerHTML = '<input class="admin-infield__input" type="text" name="' + fieldName + '[]" placeholder="' + placeholder + '" style="flex:1;">'
        + '<button type="button" class="admin-btn admin-btn--icon admin-btn--danger" onclick="this.parentElement.remove()" title="Remover">'
        + '<i class="bi bi-trash3-fill"></i></button>';
    list.appendChild(row);
    row.querySelector('input').focus();
}

function toggleEdit(id) {
    var el = document.getElementById('edit-' + id);
    document.querySelectorAll('[id^="edit-"]').forEach(function(e) { if (e !== el) e.style.display = 'none'; });
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
function toggleEl(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
function icPrev(key, sfx) {
    var wrap  = document.getElementById('icprev-' + key + '-' + sfx);
    if (!wrap) return;
    var form  = wrap.closest('form');
    var icon  = form.querySelector('[name="icon_' + key + '"]').value.trim();
    var color = form.querySelector('[name="color_' + key + '"]').value;
    wrap.style.background = color;
    wrap.innerHTML = '<i class="bi ' + icon + '"></i>';
}
</script>
<datalist id="iclist">
    <option value="bi-clock-fill"><option value="bi-alarm-fill"><option value="bi-telephone-fill">
    <option value="bi-phone-fill"><option value="bi-whatsapp"><option value="bi-envelope-fill">
    <option value="bi-envelope-at-fill"><option value="bi-geo-alt-fill"><option value="bi-map-fill">
    <option value="bi-building-fill"><option value="bi-house-fill"><option value="bi-headset">
    <option value="bi-chat-fill"><option value="bi-chat-dots-fill"><option value="bi-person-fill">
    <option value="bi-people-fill"><option value="bi-info-circle-fill"><option value="bi-star-fill">
    <option value="bi-briefcase-fill"><option value="bi-calendar-fill"><option value="bi-mortarboard-fill">
    <option value="bi-laptop-fill"><option value="bi-globe"><option value="bi-instagram">
    <option value="bi-facebook"><option value="bi-linkedin"><option value="bi-youtube">
</datalist>

<!-- ══════════════════════════════════════════════════════════════════ -->
<!-- ── Seção TUTORIA ─────────────────────────────────────────────── -->
<!-- ══════════════════════════════════════════════════════════════════ -->
<?php $tutorCards = array_values(array_filter($cardList, fn($c) => !empty($c['show_tutors']))); ?>
<section class="admin-panel" id="tutoria" style="margin-top:8px;margin-bottom:24px;">
    <div class="admin-panel__header">
        <h2><i class="bi bi-mortarboard-fill" style="margin-right:6px;color:#6366f1;"></i>Tutoria</h2>
        <button type="button" class="admin-btn admin-btn--primary admin-btn--sm"
                onclick="toggleEl('tutor-form-new')">+ Novo tutor</button>
    </div>

    <!-- ── Card na grade ─────────────────────────────────── -->
    <div style="padding-bottom:20px;border-bottom:1px solid #e5e7eb;margin-bottom:20px;">
        <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:10px;">
            <p style="font-size:.75rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;margin:0;">
                <i class="bi bi-grid-fill" style="margin-right:4px;"></i>Card na Grade de Atendimento
            </p>
            <button class="admin-btn admin-btn--success admin-btn--sm" onclick="toggleEl('tutor-card-form-new')">+ Novo card</button>
        </div>

        <?php if (empty($tutorCards)): ?>
            <p style="color:#9ca3af;font-size:.85rem;margin:0;">Nenhum card cadastrado. Clique em "+ Novo card" para criar.</p>
        <?php endif; ?>

        <?php foreach ($tutorCards as $tc):
            $tcActive = (bool)($tc['active'] ?? 1);
        ?>
        <div style="display:flex;align-items:center;gap:14px;padding:10px 0;border-top:1px solid #f1f3f9;cursor:pointer;" onclick="toggleEl('tutor-card-edit-<?= (int)$tc['id'] ?>')">
            <?php if ($contactModel->hasImage((int)$tc['id'])): ?>
                <img src="/contact-image?id=<?= (int)$tc['id'] ?>"
                     style="width:52px;height:52px;object-fit:cover;border-radius:8px;flex-shrink:0;<?= !$tcActive ? 'opacity:.4;' : '' ?>">
            <?php else: ?>
                <div style="width:52px;height:52px;background:#e0e4f0;border-radius:8px;display:grid;place-items:center;font-size:.65rem;color:#888;">sem img</div>
            <?php endif; ?>
            <div style="flex:1;">
                <strong style="<?= !$tcActive ? 'opacity:.5;' : '' ?>"><?= e($tc['title']) ?></strong>
                <small style="display:block;opacity:.55;">Ordem: <?= (int)$tc['sort_order'] ?> ·
                    <span class="admin-badge <?= $tcActive ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                        <?= $tcActive ? '<i class="bi bi-check-circle"></i>' : '<i class="bi bi-x-circle"></i>' ?>
                    </span>
                </small>
            </div>
            <form method="post" onclick="event.stopPropagation()">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$tc['id'] ?>">
                <button class="admin-btn admin-btn--icon <?= $tcActive ? 'admin-btn--warning' : 'admin-btn--success' ?>"
                        type="submit" title="<?= $tcActive ? 'Desativar' : 'Ativar' ?>">
                    <?php if ($tcActive): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/><path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/><path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                    <?php endif; ?>
                </button>
            </form>
            <span style="font-size:.8rem;opacity:.5;">▼</span>
        </div>
        <div id="tutor-card-edit-<?= (int)$tc['id'] ?>" style="display:none;padding:14px 0 4px;">
            <form method="post" enctype="multipart/form-data" id="form-tc-<?= (int)$tc['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int)$tc['id'] ?>">
                <input type="hidden" name="show_tutors" value="1">
                <div style="display:flex;gap:16px;align-items:flex-end;">
                    <div style="display:flex;flex-direction:column;gap:6px;align-items:center;flex-shrink:0;">
                        <span style="font-size:.72rem;font-weight:700;color:#6b7280;">Imagem do Card</span>
                        <label class="admin-img-upload__preview" style="width:110px;height:110px;border-radius:12px;" title="Upload imagem de fundo">
                            <?php if ($contactModel->hasImage((int)$tc['id'])): ?>
                                <img src="/contact-image?id=<?= (int)$tc['id'] ?>" alt="" style="object-fit:cover;">
                            <?php else: ?>
                                <i class="bi bi-image"></i>
                            <?php endif; ?>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                    </div>
                    <div style="flex:1;display:flex;flex-direction:column;gap:10px;">
                        <div class="admin-infield">
                            <label>Título do card</label>
                            <input type="text" name="title" value="<?= e($tc['title']) ?>" required placeholder="Ex: Tutor EAD">
                        </div>
                        <div style="display:flex;gap:10px;">
                            <div class="admin-infield" style="width:140px;">
                                <label>Ordem</label>
                                <input type="number" name="sort_order" value="<?= (int)$tc['sort_order'] ?>" min="0" style="text-align:center;">
                            </div>
                            <div class="admin-infield" style="flex:1;">
                                <label>Status</label>
                                <select name="active">
                                    <option value="1" <?= $tcActive ? 'selected' : '' ?>>Ativo</option>
                                    <option value="0" <?= !$tcActive ? 'selected' : '' ?>>Inativo</option>
                                </select>
                            </div>
                        </div>
                    </div>
                </div>
            </form>
            <div class="admin-actions-row" style="margin-top:10px;">
                <button type="submit" form="form-tc-<?= (int)$tc['id'] ?>" class="admin-btn admin-btn--primary"><i class="bi bi-floppy"></i> Salvar</button>
                <form method="post" style="display:inline;" onsubmit="return confirm('Excluir o card \'<?= e(addslashes($tc['title'])) ?>\'?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$tc['id'] ?>">
                    <button type="submit" class="admin-btn admin-btn--danger"><i class="bi bi-trash"></i></button>
                </form>
            </div>
        </div>
        <?php endforeach; ?>

        <div id="tutor-card-form-new" style="display:none;padding:14px 0 4px;border-top:1px solid #e5e7eb;margin-top:10px;">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create">
                <input type="hidden" name="show_tutors" value="1">
                <div style="display:flex;gap:16px;align-items:flex-end;">
                    <div style="display:flex;flex-direction:column;gap:6px;align-items:center;flex-shrink:0;">
                        <span style="font-size:.72rem;font-weight:700;color:#6b7280;">Imagem do Card</span>
                        <label class="admin-img-upload__preview" style="width:110px;height:110px;border-radius:12px;" title="Upload imagem de fundo">
                            <i class="bi bi-image"></i>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                    </div>
                    <div style="flex:1;display:flex;flex-direction:column;gap:10px;">
                        <div class="admin-infield">
                            <label>Título do card</label>
                            <input type="text" name="title" required placeholder="Ex: Tutor EAD">
                        </div>
                        <div style="display:flex;gap:10px;">
                            <div class="admin-infield" style="width:140px;">
                                <label>Ordem</label>
                                <input type="number" name="sort_order" value="<?= count($cardList) ?>" min="0" style="text-align:center;">
                            </div>
                            <div class="admin-infield" style="flex:1;">
                                <label>Status</label>
                                <select name="active"><option value="1">Ativo</option><option value="0">Inativo</option></select>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="admin-actions-row" style="margin-top:12px;">
                    <button type="submit" class="admin-btn admin-btn--success">Criar card</button>
                    <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('tutor-card-form-new')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- ── Configurações ─────────────────────────────────── -->
    <div style="padding-bottom:20px;border-bottom:1px solid #e5e7eb;margin-bottom:20px;">
        <p style="font-size:.75rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;margin:0 0 14px;">
            <i class="bi bi-gear-fill" style="margin-right:4px;"></i>Configurações
        </p>
        <form method="post" action="contact.php">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="save_tutoria_settings">
            <div style="display:flex;gap:20px;align-items:center;flex-wrap:wrap;">
                <div class="admin-infield" style="flex:1;min-width:200px;">
                    <label>Rótulo do Botão / Título da Seção</label>
                    <input type="text" name="tutoria_button_label"
                           value="<?= e($content['site']['tutoria_button_label'] ?? 'Tutoria') ?>"
                           placeholder="Tutoria">
                </div>
                <label style="display:flex;align-items:center;gap:10px;margin-top:22px;cursor:pointer;white-space:nowrap;">
                    <input type="checkbox" name="tutoria_enabled" value="1"
                           <?= ($content['site']['tutoria_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                    <span style="font-weight:700;">Exibir seção de Tutoria no site</span>
                </label>
                <div style="margin-top:22px;">
                    <button type="submit" class="admin-btn admin-btn--success">Salvar</button>
                </div>
            </div>
        </form>
    </div>

    <!-- ── Lista de tutores ───────────────────────────────── -->
    <div>
        <p style="font-size:.75rem;font-weight:700;color:#6b7280;text-transform:uppercase;letter-spacing:.06em;margin:0 0 14px;">
            <i class="bi bi-people-fill" style="margin-right:4px;"></i>Tutores <span style="font-weight:400;text-transform:none;letter-spacing:0;">(<?= count($tutors) ?>)</span>
        </p>
        <?php if (empty($tutors)): ?>
            <p style="color:#9ca3af;font-size:.85rem;margin:0;">Nenhum tutor cadastrado ainda.</p>
        <?php else: ?>
        <table class="admin-table">
            <thead><tr>
                <th style="width:60px;">Foto</th>
                <th>Nome</th>
                <th>E-mail</th>
                <th>Horário</th>
                <th>Tags</th>
                <th style="width:80px;">Status</th>
                <th style="width:120px;">Ações</th>
            </tr></thead>
            <tbody>
            <?php foreach ($tutors as $t): ?>
            <tr>
                <td>
                    <?php if ($tutorModel->hasPhoto((int)$t['id'])): ?>
                        <img src="/tutor-photo?id=<?= (int)$t['id'] ?>"
                             style="width:44px;height:44px;border-radius:50%;object-fit:cover;" alt="">
                    <?php else: ?>
                        <div style="width:44px;height:44px;border-radius:50%;background:#e0e7ff;display:grid;place-items:center;font-weight:800;color:#3730a3;">
                            <?= strtoupper(mb_substr((string)$t['name'], 0, 1)) ?>
                        </div>
                    <?php endif; ?>
                </td>
                <td><strong><?= e($t['name']) ?></strong></td>
                <td style="font-size:.82rem;"><?= e($t['email'] ?? '—') ?></td>
                <td style="font-size:.82rem;"><?= e($t['schedule'] ?? '—') ?></td>
                <td style="font-size:.78rem;">
                    <?php foreach (array_merge(json_decode($t['courses'] ?? '[]', true) ?: [], json_decode($t['modalities'] ?? '[]', true) ?: []) as $tag): ?>
                    <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#e0e7ff;color:#3730a3;font-size:.7rem;margin:2px;"><?= e($tag) ?></span>
                    <?php endforeach; ?>
                </td>
                <td>
                    <form method="post" action="contact.php" style="display:inline;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="toggle_tutor">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button type="submit" class="admin-btn admin-btn--sm <?= $t['active'] ? 'admin-btn--success' : 'admin-btn--secondary' ?>">
                            <?= $t['active'] ? 'Ativo' : 'Inativo' ?>
                        </button>
                    </form>
                </td>
                <td>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                            onclick="toggleTutor(<?= (int)$t['id'] ?>)">Editar</button>
                    <form method="post" action="contact.php" style="display:inline;"
                          onsubmit="return confirm('Excluir este tutor?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="delete_tutor">
                        <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">🗑</button>
                    </form>
                </td>
            </tr>
            <tr id="tutor-edit-<?= (int)$t['id'] ?>"
                style="display:<?= $tutorEditId === (int)$t['id'] ? 'table-row' : 'none' ?>">
                <td colspan="7" style="padding:0;background:#f8faff;">
                    <div style="padding:20px;">
                        <?php if ($tutorModel->hasPhoto((int)$t['id'])): ?>
                        <form id="del-tphoto-<?= (int)$t['id'] ?>" method="post" action="contact.php" style="display:none;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="delete_tutor_photo">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                        </form>
                        <?php endif; ?>
                        <form method="post" action="contact.php" enctype="multipart/form-data">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="update_tutor">
                            <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                            <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                                <div class="admin-infield"><label>Nome *</label><input type="text" name="name" value="<?= e($t['name']) ?>" required></div>
                                <div class="admin-infield"><label>E-mail</label><input type="email" name="email" value="<?= e($t['email'] ?? '') ?>"></div>
                            </div>
                            <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                                <div class="admin-infield"><label>Link do Chat AVA</label><input type="url" name="ava_chat_url" value="<?= e($t['ava_chat_url'] ?? '') ?>"></div>
                                <div class="admin-infield"><label>Horário de Atendimento</label><input type="text" name="schedule" value="<?= e($t['schedule'] ?? '') ?>" placeholder="Seg–Sex: 8h–18h"></div>
                            </div>
                            <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                                <div class="admin-infield">
                                    <label>Cursos <span style="font-weight:400;font-size:.75em;color:#6b7280;">(um por linha)</span></label>
                                    <textarea name="courses" rows="3"><?= e(implode("\n", json_decode($t['courses'] ?? '[]', true) ?: [])) ?></textarea>
                                </div>
                                <div class="admin-infield">
                                    <label>Modalidades <span style="font-weight:400;font-size:.75em;color:#6b7280;">(uma por linha)</span></label>
                                    <textarea name="modalities" rows="3"><?= e(implode("\n", json_decode($t['modalities'] ?? '[]', true) ?: [])) ?></textarea>
                                </div>
                            </div>
                            <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                                <div class="admin-infield">
                                    <label>Foto</label>
                                    <?php if ($tutorModel->hasPhoto((int)$t['id'])): ?>
                                    <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px;">
                                        <img src="/tutor-photo?id=<?= (int)$t['id'] ?>" style="width:56px;height:56px;border-radius:50%;object-fit:cover;" alt="">
                                        <button type="button" class="admin-btn admin-btn--danger admin-btn--sm"
                                                onclick="if(confirm('Remover foto?')) document.getElementById('del-tphoto-<?= (int)$t['id'] ?>').submit()">Remover foto</button>
                                    </div>
                                    <?php endif; ?>
                                    <input type="file" name="photo" accept="image/*">
                                </div>
                                <div style="display:flex;gap:20px;align-items:center;">
                                    <div class="admin-infield"><label>Ordem</label><input type="number" name="sort_order" value="<?= (int)$t['sort_order'] ?>" min="0" style="width:80px;"></div>
                                    <label style="display:flex;align-items:center;gap:8px;margin-top:22px;cursor:pointer;">
                                        <input type="checkbox" name="active" value="1" <?= $t['active'] ? 'checked' : '' ?>>
                                        <span style="font-weight:600;font-size:.85rem;">Ativo</span>
                                    </label>
                                </div>
                            </div>
                            <div class="admin-actions-row">
                                <button type="submit" class="admin-btn admin-btn--success">Salvar</button>
                                <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleTutor(<?= (int)$t['id'] ?>)">Cancelar</button>
                            </div>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <?php endif; ?>

        <!-- Formulário novo tutor -->
        <div id="tutor-form-new" style="display:none;padding-top:20px;border-top:1px solid #e5e7eb;margin-top:16px;">
            <p style="font-size:.8rem;font-weight:700;color:#374151;margin:0 0 16px;"><i class="bi bi-person-plus-fill" style="margin-right:5px;color:#6366f1;"></i>Novo Tutor</p>
            <form method="post" action="contact.php" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="create_tutor">
                <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                    <div class="admin-infield"><label>Nome *</label><input type="text" name="name" required placeholder="Prof.ª Nome Completo"></div>
                    <div class="admin-infield"><label>E-mail</label><input type="email" name="email" placeholder="tutor@univag.edu.br"></div>
                </div>
                <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                    <div class="admin-infield"><label>Link do Chat AVA</label><input type="url" name="ava_chat_url" placeholder="https://avaunivag..."></div>
                    <div class="admin-infield"><label>Horário de Atendimento</label><input type="text" name="schedule" placeholder="Seg–Sex: 8h–18h"></div>
                </div>
                <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                    <div class="admin-infield">
                        <label>Cursos <span style="font-weight:400;font-size:.75em;color:#6b7280;">(um por linha)</span></label>
                        <textarea name="courses" rows="3" placeholder="Graduação&#10;Pós-Graduação"></textarea>
                    </div>
                    <div class="admin-infield">
                        <label>Modalidades <span style="font-weight:400;font-size:.75em;color:#6b7280;">(uma por linha)</span></label>
                        <textarea name="modalities" rows="3" placeholder="EAD&#10;Presencial"></textarea>
                    </div>
                </div>
                <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
                    <div class="admin-infield"><label>Foto</label><input type="file" name="photo" accept="image/*"></div>
                    <div style="display:flex;gap:20px;align-items:center;">
                        <div class="admin-infield"><label>Ordem</label><input type="number" name="sort_order" value="0" min="0" style="width:80px;"></div>
                        <label style="display:flex;align-items:center;gap:8px;margin-top:22px;cursor:pointer;">
                            <input type="checkbox" name="active" value="1" checked>
                            <span style="font-weight:600;font-size:.85rem;">Ativo</span>
                        </label>
                    </div>
                </div>
                <div class="admin-actions-row">
                    <button type="submit" class="admin-btn admin-btn--success">Criar tutor</button>
                    <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('tutor-form-new')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>

</section>

<script>
function toggleTutor(id) {
    var row = document.getElementById('tutor-edit-' + id);
    if (!row) return;
    document.querySelectorAll('[id^="tutor-edit-"]').forEach(function(r) {
        if (r !== row) r.style.display = 'none';
    });
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

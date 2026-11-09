<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<h1 class="admin-page-title">Usuários do CMS</h1>

<!-- ── Lista ─────────────────────────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:28px;">
    <div class="admin-panel__header">
        <h2>Usuários cadastrados <small style="font-weight:400;opacity:.5;font-size:.8rem;"><?= count($users) ?> cadastrado<?= count($users) !== 1 ? 's' : '' ?></small></h2>
        <button class="admin-btn admin-btn--success" onclick="toggleEl('form-new-user')">+ Novo usuário</button>
    </div>

    <div class="admin-table-wrap">
        <table class="admin-table" style="min-width:780px;">
            <thead>
                <tr>
                    <th style="width:56px;">Foto</th>
                    <th>Usuário</th>
                    <th>E-mail</th>
                    <th style="width:90px;">Role</th>
                    <th style="width:80px;">Status</th>
                    <th style="width:110px;">Criado em</th>
                    <th class="admin-table-actions" style="width:120px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($users as $u): ?>
                    <?php $isMe = (string) $u['username'] === (string) ($_SESSION['admin_user'] ?? ''); ?>
                    <tr>
                        <td>
                            <div class="user-avatar-wrap">
                                <?php if (!empty($u['avatar_mime'])): ?>
                                    <img src="user-avatar.php?id=<?= (int) $u['id'] ?>" class="user-avatar-sm" alt="<?= e($u['username']) ?>">
                                <?php else: ?>
                                    <div class="user-avatar-placeholder"><?= strtoupper(mb_substr((string) $u['username'], 0, 1)) ?></div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <strong><?= e($u['username']) ?></strong>
                            <?php if ($isMe): ?><br><small style="color:#6366f1;font-size:.72rem;font-weight:700;">● Você</small><?php endif; ?>
                        </td>
                        <td><small style="opacity:.7;"><?= $u['email'] ? e($u['email']) : '<span style="opacity:.35;">—</span>' ?></small></td>
                        <td>
                            <span class="admin-badge <?= $u['role'] === 'admin' ? 'admin-badge--active' : '' ?>" style="text-transform:uppercase;font-size:.7rem;">
                                <?= e($u['role']) ?>
                            </span>
                        </td>
                        <td>
                            <span class="admin-badge <?= $u['active'] ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                                <?= $u['active'] ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td><small><?= e($u['created_at'] ?: '—') ?></small></td>
                        <td class="admin-table-actions">
                            <div class="admin-td-actions">
                                <button class="admin-btn admin-btn--icon admin-btn--primary"
                                        onclick="toggleUserEdit(<?= (int) $u['id'] ?>)" title="Editar">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                </button>
                            </div>
                        </td>
                    </tr>

                    <!-- ── Editar inline ── -->
                    <tr id="user-edit-<?= (int) $u['id'] ?>" style="display:none;">
                        <td colspan="7" style="padding:20px;background:#f9f9ff;">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <?php $uid2 = (int) $u['id']; ?>
                                <div style="display:grid;grid-template-columns:1fr auto 1fr;gap:24px;margin-bottom:14px;align-items:start;">

                                    <!-- ── Col 1: dados + role/status + senha ── -->
                                    <div style="display:flex;flex-direction:column;gap:12px;">
                                        <div class="admin-infield">
                                            <label>Usuário</label>
                                            <input type="text" name="username" value="<?= e($u['username']) ?>" required>
                                        </div>
                                        <div class="admin-infield">
                                            <label>E-mail</label>
                                            <input type="email" name="email" value="<?= e($u['email'] ?? '') ?>" placeholder="email@dominio.com">
                                        </div>
                                        <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;">
                                            <div class="admin-infield">
                                                <label>Role</label>
                                                <select name="role">
                                                    <option value="admin"  <?= $u['role'] === 'admin'  ? 'selected' : '' ?>>Admin</option>
                                                    <option value="editor" <?= $u['role'] === 'editor' ? 'selected' : '' ?>>Editor</option>
                                                </select>
                                            </div>
                                            <div class="admin-infield">
                                                <label>Status</label>
                                                <select name="active">
                                                    <option value="1" <?= $u['active'] ? 'selected' : '' ?>>Ativo</option>
                                                    <option value="0" <?= !$u['active'] ? 'selected' : '' ?>>Inativo</option>
                                                </select>
                                            </div>
                                        </div>
                                    </div>

                                    <!-- ── Col 2: preview grande da foto (upload clicável) ── -->
                                    <div style="display:flex;align-items:center;justify-content:center;padding:0 8px;">
                                        <div class="admin-img-wrap" id="avatar-wrap-<?= $uid2 ?>">
                                            <label class="admin-img-upload__preview"
                                                   style="width:180px;height:180px;border-radius:50%;cursor:pointer;border:4px solid #e0e7ff;"
                                                   title="Clique para alterar a foto">
                                                <?php if (!empty($u['avatar_mime'])): ?>
                                                    <img src="user-avatar.php?id=<?= $uid2 ?>" style="border-radius:50%;">
                                                <?php else: ?>
                                                    <i class="bi bi-person-fill" style="font-size:5rem;color:#bcc4d6;"></i>
                                                <?php endif; ?>
                                                <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif">
                                            </label>
                                            <?php if (!empty($u['avatar_mime'])): ?>
                                                <button type="button" class="admin-img-trash"
                                                        onclick="markAvatarRemove('avatar-wrap-<?= $uid2 ?>','remove-avatar-<?= $uid2 ?>')"
                                                        title="Remover foto">
                                                    <i class="bi bi-trash3-fill"></i>
                                                </button>
                                                <button type="button" class="admin-img-undo"
                                                        onclick="markAvatarRemove('avatar-wrap-<?= $uid2 ?>','remove-avatar-<?= $uid2 ?>')">
                                                    <i class="bi bi-arrow-counterclockwise"></i> desfazer
                                                </button>
                                            <?php endif; ?>
                                            <input type="hidden" name="remove_avatar" id="remove-avatar-<?= $uid2 ?>" value="0">
                                        </div>
                                    </div>

                                    <!-- ── Col 3: tema + botões ── -->
                                    <div style="display:flex;flex-direction:column;gap:14px;">
                                        <div>
                                            <?php
                                                $tc1   = $u['ui_color']           ?: '#001263';
                                                $tc2   = $u['ui_color_2']         ?: '#1a1a2e';
                                                $tdeg  = (int) ($u['ui_grad_deg'] ?? 135);
                                                $tfont = $u['ui_font']            ?? '';
                                                $tpid  = 'theme-prev-'.$uid2;
                                            ?>
                                            <p style="margin:0 0 10px;font-size:.75rem;font-weight:600;color:#6b7280;">Tema do painel</p>
                                            <div style="display:flex;align-items:flex-end;gap:10px;flex-wrap:wrap;">
                                                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                                                    <span style="font-size:.7rem;color:#9ca3af;">Cor 1</span>
                                                    <input type="color" name="ui_color" value="<?= e($tc1) ?>"
                                                           style="width:44px;height:36px;border:1.5px solid #dbe3f0;border-radius:8px;cursor:pointer;padding:2px;"
                                                           oninput="updateThemePrev('<?= $tpid ?>',this.value,document.getElementById('tc2-<?= $uid2 ?>').value,document.getElementById('tdeg-<?= $uid2 ?>').value)">
                                                </div>
                                                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                                                    <span style="font-size:.7rem;color:#9ca3af;">Cor 2</span>
                                                    <input type="color" name="ui_color_2" id="tc2-<?= $uid2 ?>" value="<?= e($tc2) ?>"
                                                           style="width:44px;height:36px;border:1.5px solid #dbe3f0;border-radius:8px;cursor:pointer;padding:2px;"
                                                           oninput="updateThemePrev('<?= $tpid ?>',document.querySelector('[name=ui_color]').value,this.value,document.getElementById('tdeg-<?= $uid2 ?>').value)">
                                                </div>
                                                <div style="display:flex;flex-direction:column;align-items:center;gap:3px;">
                                                    <span style="font-size:.7rem;color:#9ca3af;">Ângulo °</span>
                                                    <input type="number" name="ui_grad_deg" id="tdeg-<?= $uid2 ?>" value="<?= $tdeg ?>" min="0" max="360"
                                                           style="width:64px;height:36px;border:1.5px solid #dbe3f0;border-radius:8px;padding:0 8px;font-size:.85rem;text-align:center;"
                                                           oninput="updateThemePrev('<?= $tpid ?>',document.querySelector('[name=ui_color]').value,document.getElementById('tc2-<?= $uid2 ?>').value,this.value)">
                                                </div>
                                                <div id="<?= $tpid ?>" style="width:64px;height:36px;border-radius:8px;background:linear-gradient(<?= $tdeg ?>deg,<?= e($tc1) ?> 0%,<?= e($tc2) ?> 100%);border:1px solid rgba(0,0,0,.08);flex-shrink:0;" title="Preview"></div>
                                                <div style="display:flex;flex-direction:column;gap:3px;flex:1;min-width:140px;">
                                                    <span style="font-size:.7rem;color:#9ca3af;">Fonte</span>
                                                    <select name="ui_font" style="height:36px;border:1.5px solid #dbe3f0;border-radius:8px;padding:0 8px;font-size:.82rem;">
                                                        <option value="" <?= $tfont === '' ? 'selected' : '' ?>>Padrão do sistema</option>
                                                        <?php foreach (['Poppins','Montserrat','Inter','Roboto','Lato','Nunito','Open Sans','Raleway','DM Sans','Bebas Neue'] as $f): ?>
                                                        <option value="<?= e($f) ?>" <?= $tfont === $f ? 'selected' : '' ?> style="font-family:'<?= e($f) ?>';"><?= e($f) ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>
                                        <div style="display:flex;justify-content:flex-end;">
                                            <button type="submit" class="fab-save fab-save--inline" title="Salvar alterações">
                                                <i class="bi bi-floppy2-fill"></i>
                                                <span class="fab-save__text">Salvar alterações</span>
                                            </button>
                                        </div>
                                    </div>

                                </div>
                            </form>
                            <div style="display:flex;gap:8px;margin-top:12px;padding-top:12px;border-top:1px solid #e5e7eb;align-items:center;">
                                <button type="button" class="admin-btn admin-btn--warning"
                                        onclick="toggleUserReset(<?= (int) $u['id'] ?>)">
                                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>
                                    Alterar Senha
                                </button>
                                <?php if (!$isMe): ?>
                                <form method="post" onsubmit="return confirm('Excluir usuário \'<?= e(addslashes($u['username'])) ?>\'?')" style="display:contents;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                    <button type="submit" class="admin-btn admin-btn--danger">
                                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6"/><path d="M14 11v6"/><path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/></svg>
                                        Excluir Usuário
                                    </button>
                                </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>

                    <!-- ── Reset de senha inline ── -->
                    <tr id="user-reset-<?= (int) $u['id'] ?>" style="display:none;">
                        <td colspan="7" style="padding:20px;background:#fff8f0;">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="reset_password">
                                <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                                <div class="admin-form-grid admin-form-grid--2" style="margin-bottom:14px;">
                                    <div class="admin-infield">
                                        <label>Nova senha</label>
                                        <input type="password" name="new_password" required minlength="8" autocomplete="new-password" placeholder="mín. 8 caracteres">
                                        <button type="button" class="admin-pw-toggle" onclick="togglePw(this)" title="Mostrar/ocultar senha"><?= _pw_eye_svg() ?></button>
                                    </div>
                                    <div class="admin-infield">
                                        <label>Confirmar</label>
                                        <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="repita a senha">
                                        <button type="button" class="admin-pw-toggle" onclick="togglePw(this)" title="Mostrar/ocultar senha"><?= _pw_eye_svg() ?></button>
                                    </div>
                                </div>
                                <div style="display:inline-flex;align-items:center;gap:6px;background:#fef2db;border-radius:8px;padding:8px 12px;font-size:.8rem;margin-bottom:14px;">
                                    🔒 Argon2id · 64 MB · 4 iterações
                                </div>
                                <div class="admin-actions-row">
                                    <button type="submit" class="admin-btn admin-btn--warning">Redefinir senha</button>
                                    <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleUserReset(<?= (int) $u['id'] ?>)">Cancelar</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ── Criar novo usuário ──────────────────────────────────────────── -->
<section class="admin-panel" id="form-new-user" style="display:none;">
    <div class="admin-panel__header"><h2>Novo usuário</h2></div>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="admin-form-grid admin-form-grid--2" style="margin-bottom:16px;">
            <div class="admin-infield">
                <label>Nome completo <span style="color:#e03e5e;">*</span></label>
                <input type="text" name="username" required placeholder="Ex: Ana Souza" autocomplete="off">
            </div>
            <div class="admin-infield">
                <label>E-mail <span style="color:#e03e5e;">*</span></label>
                <input type="email" name="email" required placeholder="email@dominio.com" autocomplete="off">
            </div>
            <div class="admin-infield">
                <label>Role</label>
                <select name="role">
                    <option value="admin">Admin</option>
                    <option value="editor">Editor</option>
                </select>
            </div>
            <div style="display:flex; flex-direction:column; gap:6px;">
                <div id="new-avatar-preview" style="display:none;">
                    <img id="new-avatar-img" src="" style="width:52px;height:52px;border-radius:50%;object-fit:cover;border:3px solid #e0e7ff;display:block;margin-bottom:4px;" alt="">
                </div>
                <div class="admin-infield">
                    <label>Foto</label>
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif"
                           onchange="previewNewAvatar(this)">
                </div>
                <small style="opacity:.5;font-size:.75rem;">JPG, PNG, WebP — máx 2 MB (opcional)</small>
            </div>
            <div class="admin-infield">
                <label>Senha <span style="color:#e03e5e;">*</span></label>
                <input type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="mín. 8 caracteres">
                <button type="button" class="admin-pw-toggle" onclick="togglePw(this)" title="Mostrar/ocultar senha"><?= _pw_eye_svg() ?></button>
            </div>
            <div class="admin-infield">
                <label>Confirmar <span style="color:#e03e5e;">*</span></label>
                <input type="password" name="confirm_password" required minlength="8" autocomplete="new-password" placeholder="repita a senha">
                <button type="button" class="admin-pw-toggle" onclick="togglePw(this)" title="Mostrar/ocultar senha"><?= _pw_eye_svg() ?></button>
            </div>
        </div>
        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--success">Criar usuário</button>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('form-new-user')">Cancelar</button>
        </div>
    </form>
    <div style="margin-top:12px;padding:12px 16px;background:#eef2ff;border-radius:10px;font-size:.82rem;color:#3730a3;">
        🔒 Senhas armazenadas com <strong>Argon2id</strong> — 64 MB de memória, 4 iterações, 2 threads. Nunca reversível.
    </div>
</section>

<?php
function _pw_eye_svg(): string {
    return '<svg class="pw-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>'
         . '<svg class="pw-slash" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="display:none"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';
}
?>

<script>
function togglePw(btn) {
    const input = btn.parentElement.querySelector('input[type="password"], input[type="text"]');
    const open  = btn.querySelector('.pw-open');
    const slash = btn.querySelector('.pw-slash');
    if (input.type === 'password') {
        input.type = 'text';
        open.style.display  = 'none';
        slash.style.display = 'block';
    } else {
        input.type = 'password';
        open.style.display  = 'block';
        slash.style.display = 'none';
    }
}
function updateThemePrev(prevId, c1, c2, deg) {
    const el = document.getElementById(prevId);
    if (el) el.style.background = 'linear-gradient(' + deg + 'deg,' + c1 + ' 0%,' + c2 + ' 100%)';
}
function toggleUserEdit(id) {
    const row = document.getElementById('user-edit-' + id);
    document.querySelectorAll('[id^="user-edit-"],[id^="user-reset-"]').forEach(r => { if (r !== row) r.style.display = 'none'; });
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}
function toggleUserReset(id) {
    const row = document.getElementById('user-reset-' + id);
    document.querySelectorAll('[id^="user-edit-"],[id^="user-reset-"]').forEach(r => { if (r !== row) r.style.display = 'none'; });
    row.style.display = row.style.display === 'none' ? 'table-row' : 'none';
}
function toggleEl(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? '' : 'none';
}
function markAvatarRemove(wrapId, inputId) {
    const wrap = document.getElementById(wrapId);
    const inp  = document.getElementById(inputId);
    const removing = wrap.classList.toggle('admin-img-wrap--removing');
    inp.value = removing ? '1' : '0';
}
function previewNewAvatar(input) {
    const wrap = document.getElementById('new-avatar-preview');
    const img  = document.getElementById('new-avatar-img');
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = e => { img.src = e.target.result; wrap.style.display = 'block'; };
        reader.readAsDataURL(input.files[0]);
    } else {
        wrap.style.display = 'none';
    }
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

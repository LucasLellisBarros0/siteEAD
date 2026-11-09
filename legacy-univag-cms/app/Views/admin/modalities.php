<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<h1 class="admin-page-title">Formatos</h1>

<!-- ── Cabeçalho ────────────────────────────────────────────────── -->
<div style="display:flex; align-items:center; gap:12px; margin-bottom:20px; padding:12px 18px; background:#eef2ff; border-radius:12px; font-size:.88rem; color:#3730a3;">
    <span style="font-size:1.4rem;">🎓</span>
    <div>
        <strong><?= $count ?> modalidade<?= $count !== 1 ? 's' : '' ?> cadastrada<?= $count !== 1 ? 's' : '' ?>.</strong>
        Cada card pode ter imagem, descrição e botão com link.
    </div>
    <button class="admin-btn admin-btn--success" style="margin-left:auto; white-space:nowrap;"
            onclick="toggleEl('form-new')">
        <i class="bi bi-plus-circle"></i>
    </button>
</div>

<!-- ── Cards existentes ────────────────────────────────────────── -->
<?php foreach ($modalityList as $m): ?>
<?php $isActive = (bool)($m['active'] ?? 1); ?>
<section class="admin-panel" style="margin-bottom:14px;">
    <div class="admin-panel__header">
        <div style="display:flex; align-items:center; gap:14px; cursor:pointer; flex:1;"
             onclick="toggleEdit(<?= (int)$m['id'] ?>)">
            <?php if ($modalityModel->hasImage((int)$m['id'])): ?>
                <img src="/modality-image?id=<?= (int)$m['id'] ?>"
                     style="width:72px; height:48px; object-fit:cover; border-radius:8px; flex-shrink:0; <?= !$isActive ? 'opacity:.4;' : '' ?>">
            <?php else: ?>
                <div style="width:72px; height:48px; background:#e0e4f0; border-radius:8px; display:grid; place-items:center; font-size:.7rem; color:#888; <?= !$isActive ? 'opacity:.4;' : '' ?>">sem img</div>
            <?php endif; ?>
            <div>
                <h2 style="margin:0; <?= !$isActive ? 'opacity:.5;' : '' ?>"><?= e($m['title']) ?></h2>
                <small style="opacity:.55;">
                    <?= !empty($m['cta_label']) ? 'Botão: ' . e($m['cta_label']) : 'Sem botão' ?>
                    &nbsp;·&nbsp; Ordem: <?= (int)$m['sort_order'] ?>
                    &nbsp;·&nbsp;
                    <span class="admin-badge <?= $isActive ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                        <?= $isActive ? 'Ativo' : 'Inativo' ?>
                    </span>
                </small>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:8px;">
            <!-- Toggle ativo/inativo -->
            <form method="post">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <input type="hidden" name="_back" value="modalities">
                <button class="admin-btn admin-btn--icon <?= $isActive ? 'admin-btn--warning' : 'admin-btn--success' ?>"
                        type="submit" title="<?= $isActive ? 'Desativar' : 'Ativar' ?>">
                    <?php if ($isActive): ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                            <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                            <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                            <line x1="1" y1="1" x2="23" y2="23"/>
                        </svg>
                    <?php else: ?>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                            <circle cx="12" cy="12" r="3"/>
                        </svg>
                    <?php endif; ?>
                </button>
            </form>
            <span style="font-size:.8rem; opacity:.5; cursor:pointer;" onclick="toggleEdit(<?= (int)$m['id'] ?>)">▼</span>
        </div>
    </div>

    <div id="edit-<?= (int)$m['id'] ?>" style="display:<?= ($editId === (int)$m['id']) ? 'block' : 'none' ?>; padding:20px 0 0;">
        <form method="post" enctype="multipart/form-data" id="form-edit-<?= (int)$m['id'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
            <input type="hidden" name="_back" value="modalities">
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
                <div class="admin-infield">
                    <label>Título</label>
                    <input type="text" name="title" value="<?= e($m['title']) ?>" required placeholder="Ex: Presencial">
                </div>
                <div class="admin-infield">
                    <label>Texto do botão</label>
                    <input type="text" name="cta_label" value="<?= e($m['cta_label']) ?>" placeholder="Ex: Saiba mais (vazio = ocultar)">
                </div>
                <div class="admin-infield" style="grid-column:1/-1;">
                    <label>Link do botão</label>
                    <input type="text" name="cta_url" value="<?= e($m['cta_url']) ?>" placeholder="https://...">
                </div>
                <div class="admin-field" style="grid-column:1/-1;">
                    <label>Descrição</label>
                    <textarea name="content" rows="3"><?= e($m['content']) ?></textarea>
                </div>
                <!-- Imagem + Ordem + Status numa linha compacta -->
                <div style="grid-column:1/-1; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                    <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">
                        <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem</span>
                        <label class="admin-img-upload__preview" title="Upload imagem">
                            <?php if ($modalityModel->hasImage((int)$m['id'])): ?>
                                <img src="/modality-image?id=<?= (int)$m['id'] ?>" alt="">
                            <?php else: ?>
                                <i class="bi bi-image"></i>
                            <?php endif; ?>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <?php if ($modalityModel->hasImage((int)$m['id'])): ?>
                        <label style="font-size:.72rem;display:flex;align-items:center;gap:4px;color:#ef4444;cursor:pointer;margin-top:2px;">
                            <input type="checkbox" name="remove_image" value="1" style="accent-color:#ef4444;">
                            Remover
                        </label>
                        <?php endif; ?>
                    </div>
                    <div class="admin-infield" style="width:150px;">
                        <label>Ordem</label>
                        <input type="number" name="sort_order" value="<?= (int)$m['sort_order'] ?>" min="0" placeholder="0">
                    </div>
                    <div class="admin-infield" style="width:200px;">
                        <label>Status</label>
                        <select name="active">
                            <option value="1" <?= $isActive ? 'selected' : '' ?>>Ativo</option>
                            <option value="0" <?= !$isActive ? 'selected' : '' ?>>Inativo</option>
                        </select>
                    </div>
                </div>
            </div>
        </form>
        <div class="admin-actions-row" style="margin-top:8px;">
            <button type="submit" form="form-edit-<?= (int)$m['id'] ?>" class="admin-btn admin-btn--primary"><i class="bi bi-floppy"></i> Salvar</button>
            <form method="post" style="display:inline;" onsubmit="return confirm('Excluir o formato \'<?= e(addslashes($m['title'])) ?>\'? Esta ação não pode ser desfeita.')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$m['id'] ?>">
                <input type="hidden" name="_back" value="modalities">
                <button type="submit" class="admin-btn admin-btn--danger"><i class="bi bi-trash"></i> Excluir formato</button>
            </form>
        </div>
    </div>
</section>
<?php endforeach; ?>

<?php if ($count === 0): ?>
    <div style="text-align:center; padding:40px; opacity:.5;">Nenhuma modalidade cadastrada ainda.</div>
<?php endif; ?>

<!-- ── Nova modalidade ────────────────────────────────────────── -->
<section class="admin-panel" id="form-new" style="display:none; margin-top:24px;">
    <div class="admin-panel__header"><h2>Nova modalidade</h2></div>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <input type="hidden" name="_back" value="modalities">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
            <div class="admin-infield">
                <label>Título</label>
                <input type="text" name="title" required placeholder="Ex: Presencial">
            </div>
            <div class="admin-infield">
                <label>Texto do botão</label>
                <input type="text" name="cta_label" placeholder="Ex: Saiba mais (vazio = ocultar)">
            </div>
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Link do botão</label>
                <input type="text" name="cta_url" placeholder="https://...">
            </div>
            <div class="admin-field" style="grid-column:1/-1;">
                <label>Descrição</label>
                <textarea name="content" rows="3" placeholder="Descreva esta modalidade de ensino…"></textarea>
            </div>
            <!-- Imagem + Ordem + Status numa linha compacta -->
            <div style="grid-column:1/-1; display:flex; align-items:center; gap:16px; flex-wrap:wrap;">
                <div style="display:flex; flex-direction:column; gap:4px; align-items:center;">
                    <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Imagem</span>
                    <label class="admin-img-upload__preview" title="Upload imagem">
                        <i class="bi bi-image"></i>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
                <div class="admin-infield" style="width:150px;">
                    <label>Ordem</label>
                    <input type="number" name="sort_order" value="<?= $count ?>" min="0" placeholder="0">
                </div>
                <div class="admin-infield" style="width:150px;">
                    <label>Status</label>
                    <select name="active">
                        <option value="1">Ativo</option>
                        <option value="0">Inativo</option>
                    </select>
                </div>
            </div>
        </div>
        <div class="admin-actions-row" style="margin-top:8px;">
            <button type="submit" class="admin-btn admin-btn--success">Criar modalidade</button>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('form-new')">Cancelar</button>
        </div>
    </form>
</section>

<script>
function toggleEdit(id) {
    const el = document.getElementById('edit-' + id);
    document.querySelectorAll('[id^="edit-"]').forEach(e => { if (e !== el) e.style.display = 'none'; });
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
function toggleEl(id) {
    const el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

<?php
$values = $slide ?? ['image' => '', 'image_mobile' => '', 'cta_label' => '', 'cta_url' => '', 'secondary_cta_label' => '', 'secondary_cta_url' => '', 'active' => true, 'order' => 0];
$values['image_mobile'] = $values['image_mobile'] ?? '';
require BASE_PATH . '/app/Views/admin/partials/header.php';
?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title"><?= $isEdit ? 'Editar Banner' : 'Novo Banner' ?></h1>
<form method="post" enctype="multipart/form-data" id="banner-form">
    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2>Imagens do banner</h2>
            <p style="margin:4px 0 0; font-size:.88rem; opacity:.65;">
                Desktop exibido em telas &gt;768px · Mobile exibido em telas ≤768px (recomendado 1080×1350px).
                Se não enviar a imagem mobile, o banner desktop será exibido em todos os dispositivos.
            </p>
        </div>

        <div style="display:grid; grid-template-columns:1fr 280px; gap:24px; align-items:start;">

            <!-- ── Desktop ───────────────────────────────────────────── -->
            <div class="admin-field">
                <label style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                    <i class="bi bi-display" style="font-size:1rem; color:#4f46e5;"></i>
                    Desktop
                    <small style="font-weight:400; opacity:.6;">(recomendado 1920×600px)</small>
                </label>
                <label class="admin-img-upload__preview" id="banner-preview-label"
                       style="width:100%; height:360px; border-radius:14px; overflow:hidden;"
                       title="Clique para selecionar imagem">
                    <?php if (!empty($values['image'])): ?>
                        <img id="banner-preview-img" src="../<?= e($values['image']) ?>" alt="preview"
                             style="width:100%;height:100%;object-fit:cover;display:block;">
                    <?php else: ?>
                        <i class="bi bi-image" id="banner-preview-icon" style="font-size:3rem;opacity:.3;"></i>
                    <?php endif; ?>
                    <input type="file" name="image_file" accept="image/*" id="banner-file-input">
                </label>
                <input type="hidden" name="image" value="<?= e($values['image']) ?>">
                <?php if (!empty($values['image'])): ?>
                    <small style="display:block;margin-top:6px;opacity:.6;">
                        <i class="bi bi-check-circle-fill" style="color:#16a34a;"></i>
                        Imagem atual. Clique no preview para substituir.
                    </small>
                <?php endif; ?>
            </div>

            <!-- ── Mobile ────────────────────────────────────────────── -->
            <div class="admin-field">
                <label style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
                    <i class="bi bi-phone" style="font-size:1rem; color:#0891b2;"></i>
                    Mobile
                    <small style="font-weight:400; opacity:.6;">(1080×1350px)</small>
                </label>
                <label class="admin-img-upload__preview" id="banner-mobile-preview-label"
                       style="width:100%; height:360px; border-radius:14px; overflow:hidden;"
                       title="Clique para selecionar imagem mobile">
                    <?php if (!empty($values['image_mobile'])): ?>
                        <img id="banner-mobile-preview-img" src="../<?= e($values['image_mobile']) ?>" alt="preview mobile"
                             style="width:100%;height:100%;object-fit:cover;display:block;">
                    <?php else: ?>
                        <i class="bi bi-phone" id="banner-mobile-preview-icon" style="font-size:2.4rem;opacity:.2;"></i>
                        <small id="banner-mobile-preview-hint" style="font-size:.72rem;opacity:.4;margin-top:4px;">opcional</small>
                    <?php endif; ?>
                    <input type="file" name="image_mobile_file" accept="image/*" id="banner-mobile-file-input">
                </label>
                <input type="hidden" name="image_mobile" value="<?= e($values['image_mobile']) ?>">
                <?php if (!empty($values['image_mobile'])): ?>
                    <small style="display:block;margin-top:6px;opacity:.6;">
                        <i class="bi bi-check-circle-fill" style="color:#0891b2;"></i>
                        Imagem mobile atual. Clique para substituir.
                    </small>
                <?php endif; ?>
            </div>
        </div>

        <div style="display:flex; gap:16px; margin-top:20px;">
            <div class="admin-infield" style="width:120px;">
                <label>Ordem</label>
                <input type="number" name="order" value="<?= (int) $values['order'] ?>">
            </div>
            <div class="admin-infield" style="width:180px;">
                <label>Status</label>
                <select name="active">
                    <option value="1" <?= !empty($values['active']) ? 'selected' : '' ?>>Ativo</option>
                    <option value="0" <?= empty($values['active']) ? 'selected' : '' ?>>Inativo</option>
                </select>
            </div>
        </div>
    </section>

    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2>Botões <small style="font-weight:400; font-size:.85rem; opacity:.65;">— só aparecem se texto E link estiverem preenchidos</small></h2>
        </div>
        <div class="admin-form-grid admin-form-grid--4">
            <div class="admin-field"><label>Texto botão 1</label><input type="text" name="cta_label" value="<?= e($values['cta_label']) ?>" placeholder="Ex: Inscrições abertas"></div>
            <div class="admin-field"><label>Link botão 1</label><input type="text" name="cta_url" value="<?= e($values['cta_url']) ?>" placeholder="https://..."></div>
            <div class="admin-field"><label>Texto botão 2</label><input type="text" name="secondary_cta_label" value="<?= e($values['secondary_cta_label']) ?>" placeholder="Ex: Saiba mais"></div>
            <div class="admin-field"><label>Link botão 2</label><input type="text" name="secondary_cta_url" value="<?= e($values['secondary_cta_url']) ?>" placeholder="https://..."></div>
        </div>
    </section>

    <div class="admin-actions-row">
        <a class="admin-btn admin-btn--secondary" href="banners.php">Cancelar</a>
    </div>
</form>
<button type="submit" form="banner-form" class="fab-save" title="Salvar">
    <i class="bi bi-floppy2-fill"></i>
    <span class="fab-save__text"><?= $isEdit ? 'Salvar alterações' : 'Criar banner' ?></span>
</button>
<script>
(function () {
    function bindPreview(inputId, labelId, iconId, imgId, hintId) {
        var input = document.getElementById(inputId);
        if (!input) return;
        input.addEventListener('change', function () {
            var file = this.files[0];
            if (!file) return;
            var reader = new FileReader();
            reader.onload = function (ev) {
                var label = document.getElementById(labelId);
                var icon  = document.getElementById(iconId);
                var hint  = hintId ? document.getElementById(hintId) : null;
                var img   = document.getElementById(imgId);
                if (icon) icon.style.display = 'none';
                if (hint) hint.style.display = 'none';
                if (!img) {
                    img = document.createElement('img');
                    img.id = imgId;
                    img.style.cssText = 'width:100%;height:100%;object-fit:cover;display:block;';
                    label.insertBefore(img, input);
                }
                img.src = ev.target.result;
            };
            reader.readAsDataURL(file);
        });
    }
    bindPreview('banner-file-input',        'banner-preview-label',        'banner-preview-icon',        'banner-preview-img',        null);
    bindPreview('banner-mobile-file-input', 'banner-mobile-preview-label', 'banner-mobile-preview-icon', 'banner-mobile-preview-img', 'banner-mobile-preview-hint');
})();
</script>
<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

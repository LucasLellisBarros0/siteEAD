<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title">Página Sobre</h1>

<!-- ── Hero image ────────────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:20px;">
    <div class="admin-panel__header">
        <h2>Imagem de Fundo</h2>
        <p style="margin:4px 0 0;font-size:.85rem;opacity:.6;">Imagem exibida em tela cheia no topo da página. Recomendado: mínimo 1920×1080px, JPG ou WebP.</p>
    </div>

    <?php if ($hasHero): ?>
    <div style="margin-bottom:16px; border-radius:12px; overflow:hidden; max-height:260px;">
        <img src="/site-image?key=sobre_hero" alt="Hero atual"
             style="width:100%;height:260px;object-fit:cover;display:block;">
    </div>
    <?php else: ?>
    <div style="height:160px;border-radius:12px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;margin-bottom:16px;gap:12px;opacity:.5;">
        <i class="bi bi-image" style="font-size:2.5rem;"></i>
        <span style="font-size:.9rem;">Nenhuma imagem cadastrada</span>
    </div>
    <?php endif; ?>

    <div style="display:flex;gap:10px;align-items:center;">
        <form method="post" enctype="multipart/form-data" id="form-hero-upload" style="display:contents;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_hero">
            <input type="file" id="sobre-hero-input" name="sobre_hero" accept="image/jpeg,image/png,image/webp"
                   style="display:none;" onchange="this.form.submit()">
            <button type="button" class="admin-btn admin-btn--primary" onclick="document.getElementById('sobre-hero-input').click()">
                <i class="bi bi-upload"></i> <?= $hasHero ? 'Trocar imagem' : 'Enviar imagem' ?>
            </button>
        </form>
        <?php if ($hasHero): ?>
        <form method="post" onsubmit="return confirm('Remover a imagem de fundo?')" style="display:contents;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_hero">
            <input type="hidden" name="remove_hero" value="1">
            <button type="submit" class="admin-btn admin-btn--danger">
                <i class="bi bi-trash3"></i> Remover
            </button>
        </form>
        <a href="/sobre" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary">
            <i class="bi bi-eye"></i> Ver página
        </a>
        <?php endif; ?>
    </div>
</section>

<!-- ── Slides do painel lateral ──────────────────────────── -->
<section class="admin-panel" style="margin-bottom:20px;">
    <div class="admin-panel__header">
        <h2>Slides do Painel Lateral</h2>
        <p style="margin:4px 0 0;font-size:.85rem;opacity:.6;">Imagens que aparecem em slideshow na coluna esquerda da página. Recomendado: mínimo 1920×1080px. Máximo 10 slides.</p>
    </div>

    <?php if (!empty($slideKeys)): ?>
    <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(180px,1fr));gap:12px;margin-bottom:16px;">
        <?php foreach ($slideKeys as $key): ?>
        <div style="position:relative;border-radius:10px;overflow:hidden;aspect-ratio:16/9;background:#f3f4f6;">
            <img src="/site-image?key=<?= e($key) ?>" alt="<?= e($key) ?>"
                 style="width:100%;height:100%;object-fit:cover;display:block;">
            <form method="post" onsubmit="return confirm('Remover este slide?')"
                  style="position:absolute;top:6px;right:6px;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_slide">
                <input type="hidden" name="slide_key" value="<?= e($key) ?>">
                <button type="submit" style="background:rgba(0,0,0,.55);border:none;color:#fff;border-radius:6px;padding:4px 8px;cursor:pointer;font-size:.75rem;display:flex;align-items:center;gap:4px;">
                    <i class="bi bi-trash3"></i>
                </button>
            </form>
        </div>
        <?php endforeach; ?>
    </div>
    <?php else: ?>
    <div style="height:120px;border-radius:12px;background:#f3f4f6;display:flex;align-items:center;justify-content:center;margin-bottom:16px;gap:12px;opacity:.5;">
        <i class="bi bi-images" style="font-size:2rem;"></i>
        <span style="font-size:.9rem;">Nenhum slide cadastrado — a imagem hero será usada como fundo.</span>
    </div>
    <?php endif; ?>

    <?php if (count($slideKeys) < 10): ?>
    <form method="post" enctype="multipart/form-data" style="display:contents;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="upload_slide">
        <input type="file" id="slide-input" name="sobre_slide" accept="image/jpeg,image/png,image/webp"
               style="display:none;" onchange="this.form.submit()">
        <button type="button" class="admin-btn admin-btn--primary" onclick="document.getElementById('slide-input').click()">
            <i class="bi bi-plus-circle"></i> Adicionar slide
        </button>
    </form>
    <?php else: ?>
    <p style="font-size:.85rem;opacity:.5;margin:0;">Limite de 10 slides atingido. Remova um para adicionar outro.</p>
    <?php endif; ?>
</section>

<!-- ── Título, subtítulo e conteúdo ─────────────────────── -->
<section class="admin-panel">
    <div class="admin-panel__header">
        <h2>Textos da Página</h2>
    </div>
    <form method="post" id="form-sobre-text">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_text">

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:14px;">
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Título principal</label>
                <input type="text" name="title" value="<?= e($sobre['title'] ?? '') ?>" placeholder="Ex: Sobre o UNIVAG EAD" required>
            </div>
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Subtítulo <small style="opacity:.5;">(aparece abaixo do título no hero)</small></label>
                <input type="text" name="subtitle" value="<?= e($sobre['subtitle'] ?? '') ?>" placeholder="Ex: Educação de qualidade para todo o Brasil">
            </div>
        </div>

        <!-- TinyMCE -->
        <div style="margin-bottom:16px;">
            <label style="display:block;font-size:.78rem;font-weight:700;text-transform:uppercase;letter-spacing:.06em;color:#64748b;margin-bottom:8px;">
                Conteúdo da página
            </label>
            <textarea id="sobre-content" name="content_html" rows="18"><?= htmlspecialchars($sobre['content_html'] ?? '', ENT_NOQUOTES) ?></textarea>
        </div>

        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--primary">
                <i class="bi bi-floppy"></i> Salvar
            </button>
            <a href="/sobre" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary">
                <i class="bi bi-eye"></i> Ver página
            </a>
        </div>
    </form>
</section>

<!-- TinyMCE 7 (jsDelivr, sem API key) -->
<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
tinymce.init({
    selector: '#sobre-content',
    language: 'pt_BR',
    language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@23.10.9/langs7/pt_BR.js',
    height: 520,
    menubar: 'file edit view insert format tools',
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'wordcount', 'emoticons'
    ],
    toolbar:
        'undo redo | styles | bold italic underline strikethrough | ' +
        'forecolor backcolor | alignleft aligncenter alignright alignjustify | ' +
        'bullist numlist outdent indent | link image media | ' +
        'table | code fullscreen | removeformat',
    image_title: true,
    automatic_uploads: true,
    file_picker_types: 'image',
    images_upload_url: 'page-upload.php',
    images_upload_credentials: true,
    images_upload_handler: function (blobInfo, progress) {
        return new Promise(function (resolve, reject) {
            var fd = new FormData();
            fd.append('file', blobInfo.blob(), blobInfo.filename());
            fd.append('_csrf', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            fetch('page-upload.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.location) { resolve(data.location); }
                    else { reject({ message: data.error || 'Erro no upload', remove: true }); }
                })
                .catch(function () { reject({ message: 'Erro de rede', remove: true }); });
        });
    },
    file_picker_callback: function (callback, value, meta) {
        var input = document.createElement('input');
        input.type = 'file';
        input.accept = meta.filetype === 'image' ? 'image/*' : 'application/pdf,image/*';
        input.onchange = function () {
            var file = this.files[0];
            var fd   = new FormData();
            fd.append('file', file, file.name);
            fd.append('_csrf', document.querySelector('meta[name="csrf-token"]').getAttribute('content'));
            fetch('page-upload.php', { method: 'POST', body: fd, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (data) {
                    if (data.location) { callback(data.location, { title: file.name }); }
                    else { alert(data.error || 'Erro no upload'); }
                });
        };
        input.click();
    },
    content_style: 'body { font-family: "Segoe UI", sans-serif; font-size: 15px; line-height: 1.7; padding: 16px; color: #1e293b; }',
    promotion: false,
    branding: false,
});
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

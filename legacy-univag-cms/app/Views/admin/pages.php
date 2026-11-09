<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<style>
.cms-toggle {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    font-weight: 400;
    font-size: .92rem;
    user-select: none;
}
.cms-toggle input[type="checkbox"] {
    position: absolute;
    opacity: 0;
    width: 0;
    height: 0;
    pointer-events: none;
}
.cms-toggle__track {
    position: relative;
    width: 42px;
    height: 24px;
    background: #d1d5db;
    border-radius: 999px;
    transition: background .2s;
    flex-shrink: 0;
}
.cms-toggle__thumb {
    position: absolute;
    top: 3px;
    left: 3px;
    width: 18px;
    height: 18px;
    background: #fff;
    border-radius: 50%;
    transition: left .2s;
    box-shadow: 0 1px 3px rgba(0,0,0,.25);
}
.cms-toggle input:checked + .cms-toggle__track { background: var(--admin-topbar-bg-color); }
.cms-toggle input:checked + .cms-toggle__track .cms-toggle__thumb { left: 21px; }
</style>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<h1 class="admin-page-title">Páginas Web</h1>

<div style="display:flex;flex-direction:column;gap:24px;">

    <!-- ── Lista de páginas ───────────────────────────── -->
    <section class="admin-panel" style="margin:0;">
        <div class="admin-panel__header">
            <h2>Páginas Existentes</h2>
            <a class="admin-btn admin-btn--primary" href="pages.php"><i class="bi bi-plus-circle"> Nova Página</i></a>
        </div>
        <?php if (empty($pages)): ?>
            <p style="padding:16px;opacity:.6;">Nenhuma página criada ainda.</p>
        <?php else: ?>
            <table class="admin-table" style="width:100%;table-layout:fixed;">
                <colgroup>
                    <col style="width:30%">
                    <col style="width:38%">
                    <col style="width:7%">
                    <col style="width:7%">
                    <col style="width:18%">
                </colgroup>
                <thead>
                    <tr>
                        <th>Título</th>
                        <th>Slug / URL</th>
                        <th style="text-align:center;">Nav</th>
                        <th style="text-align:center;">Footer</th>
                        <th class="admin-table-actions"></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($pages as $slug => $pg): ?>
                    <tr <?= $editSlug === $slug ? 'style="background:rgba(0,168,232,.08)"' : '' ?>>
                        <td style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                            <strong><?= e($pg['title'] ?? $slug) ?></strong>
                        </td>
                        <td style="overflow:hidden;">
                            <code style="font-size:.76rem;word-break:break-all;"><?= e($slug) ?></code><br>
                            <a href="<?= e('/page?slug=' . urlencode($slug)) ?>" target="_blank" rel="noopener" style="font-size:.96rem;opacity:.6;"> <i class="bi-eye-fill"></i></a>
                        </td>
                        <td style="text-align:center;"><?= !empty($pg['show_nav'])    ? '<i class="bi-check-lg"></i>' : '<i class="bi-x-lg"></i>' ?></td>
                        <td style="text-align:center;"><?= !empty($pg['show_footer']) ? '<i class="bi-check-lg"></i>' : '<i class="bi-x-lg"></i>' ?></td>
                        <td class="admin-table-actions">
                            <div class="admin-td-actions">

                                <?php /* Editar */ ?>
                                <a class="admin-btn admin-btn--icon admin-btn--primary"
                                   href="pages.php?edit=<?= urlencode($slug) ?>"
                                   title="Editar">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                </a>

                                <?php /* Excluir */ ?>
                                <form method="post" onsubmit="return confirm('Excluir \'<?= e(addslashes($pg['title'] ?? $slug)) ?>\'?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="slug"   value="<?= e($slug) ?>">
                                    <button class="admin-btn admin-btn--icon admin-btn--danger"
                                            type="submit"
                                            title="Excluir">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <polyline points="3 6 5 6 21 6"/>
                                            <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                            <path d="M10 11v6"/><path d="M14 11v6"/>
                                            <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                        </svg>
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
    </section>

    <!-- ── Formulário criar / editar ──────────────────── -->
    <section class="admin-panel" style="margin:0;">
        <div class="admin-panel__header">
            <h2><?= $editSlug ? 'Editando: <em>' . e($editPage['title'] ?? $editSlug) . '</em>' : 'Nova Página Web' ?></h2>
        </div>

        <form method="post" id="page-form">
            <?= csrf_field() ?>
            <input type="hidden" name="action"   value="save">
            <input type="hidden" name="old_slug" value="<?= e($editSlug ?? '') ?>">

            <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;padding:20px 20px 0;">

                <div class="admin-field">
                    <label>Título da página</label>
                    <input type="text" name="title" id="page-title" required
                           value="<?= e($editPage['title'] ?? '') ?>"
                           placeholder="Ex: Sobre o UNIVAG">
                </div>

                <div class="admin-field">
                    <label>Slug (URL) <small style="font-weight:400;opacity:.6;">somente letras, números e -</small></label>
                    <input type="text" name="slug" id="page-slug" required
                           pattern="[a-z0-9\-]+"
                           value="<?= e($editSlug ?? '') ?>"
                           placeholder="sobre-o-univag">
                    <?php if ($editSlug): ?>
                        <small style="opacity:.55;">URL pública: <code>/page?slug=<?= e($editSlug) ?></code></small>
                    <?php endif; ?>
                </div>

                <div class="admin-field">
                    <label>Cor de fundo</label>
                    <div style="display:flex;gap:10px;align-items:center;">
                        <input type="color" name="bg_color" id="page-bg-color"
                               value="<?= e($editPage['bg_color'] ?? '#ffffff') ?>"
                               style="width:48px;height:36px;padding:2px;border-radius:8px;border:1px solid var(--line);cursor:pointer;">
                        <input type="text" id="page-bg-hex"
                               value="<?= e($editPage['bg_color'] ?? '#ffffff') ?>"
                               style="width:100px;"
                               placeholder="#ffffff"
                               oninput="document.getElementById('page-bg-color').value=this.value">
                    </div>
                </div>

                <div class="admin-field" style="display:flex;align-items:flex-end;gap:24px;padding-bottom:6px;">
                    <label class="cms-toggle">
                        <input type="checkbox" name="show_nav" value="1"
                               <?= !empty($editPage['show_nav']) || $editPage === null ? 'checked' : '' ?>>
                        <span class="cms-toggle__track"><span class="cms-toggle__thumb"></span></span>
                        <span>Mostrar navbar</span>
                    </label>
                    <label class="cms-toggle">
                        <input type="checkbox" name="show_footer" value="1"
                               <?= !empty($editPage['show_footer']) || $editPage === null ? 'checked' : '' ?>>
                        <span class="cms-toggle__track"><span class="cms-toggle__thumb"></span></span>
                        <span>Mostrar footer</span>
                    </label>
                </div>

            </div>

            <div style="padding:16px 20px 0;">
                <div class="admin-field">
                    <label>Conteúdo da página</label>
                    <textarea name="content_html" id="page-editor" style="min-height:420px;width:100%;"><?= htmlspecialchars($editPage['content_html'] ?? '', ENT_QUOTES) ?></textarea>
                </div>
            </div>

            <?php if ($editSlug): ?>
            <div style="padding:16px 20px 24px;display:flex;gap:12px;align-items:center;">
                <a href="<?= e('/page?slug=' . urlencode($editSlug)) ?>"
                   target="_blank" rel="noopener"
                   class="admin-btn admin-btn--secondary">
                    <i class="bi bi-eye-fill"> Ver Página</i>
                </a>
                <span style="font-size:.82rem;opacity:.55;margin-left:auto;">
                    URL: <code>/page?slug=<?= e($editSlug) ?></code>
                </span>
            </div>
            <?php endif; ?>
        </form>
    </section>

</div>
<button type="submit" form="page-form" class="fab-save" title="Salvar página">
    <i class="bi bi-floppy2-fill"></i>
    <span class="fab-save__text">Salvar Página</span>
</button>

<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
tinymce.init({
    selector: '#page-editor',
    language: 'pt_BR',
    language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@23.10.9/langs7/pt_BR.js',
    height: 500,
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
    content_style: 'body { font-family: "Segoe UI", sans-serif; font-size: 15px; line-height: 1.6; padding: 16px; }',
    promotion: false,
    branding: false,
});

// Auto-gerar slug a partir do título (apenas em páginas novas)
(function () {
    var titleEl = document.getElementById('page-title');
    var slugEl  = document.getElementById('page-slug');
    var isNew   = slugEl.value === '';

    function slugify(str) {
        return str.toLowerCase()
            .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
            .replace(/[^a-z0-9\s\-]/g, '')
            .trim().replace(/\s+/g, '-').replace(/-+/g, '-');
    }

    if (isNew) {
        titleEl.addEventListener('input', function () {
            slugEl.value = slugify(titleEl.value);
        });
    }

    // Sync color picker ↔ hex input
    document.getElementById('page-bg-color').addEventListener('input', function () {
        document.getElementById('page-bg-hex').value = this.value;
    });
})();
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

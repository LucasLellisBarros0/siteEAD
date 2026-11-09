<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<h1 class="admin-page-title">Notícias</h1>

<!-- ── Configurações da seção ────────────────────────────────────── -->
<section class="admin-panel admin-panel--collapsible admin-panel--collapsed" style="margin-bottom:20px;">
    <div class="admin-panel__header">
        <h2>Configurações da Seção</h2>
        <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                onclick="this.closest('.admin-panel').classList.toggle('admin-panel--collapsed')">
            <i class="bi bi-pencil-fill"></i> Editar
        </button>
    </div>
    <form method="post" action="news.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">
        <div class="admin-infield" style="max-width:480px; margin-bottom:16px;">
            <label>Título da seção no site</label>
            <input type="text" name="news_title" value="<?= e($newsTitle ?? 'Notícias') ?>" placeholder="Ex: ACONTECE NO UNIVAG">
        </div>
        <button type="submit" class="admin-btn admin-btn--primary">
            <i class="bi bi-check-circle-fill"></i> Salvar
        </button>
    </form>
</section>

<!-- ── Lista ───────────────────────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:28px;">
    <div class="admin-panel__header">
        <h2>Lista de notícias <small style="font-weight:400;opacity:.5;font-size:.8rem;"><?= $count ?> cadastrada<?= $count !== 1 ? 's' : '' ?></small></h2>
        <button class="admin-btn admin-btn--success"
                onclick="toggleEl('form-new')">
            + Nova notícia
        </button>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table" style="min-width:800px;">
            <thead>
                <tr>
                    <th style="width:96px;">Imagem</th>
                    <th>Título</th>
                    <th style="width:110px;">Data</th>
                    <th style="width:110px;">Tipo</th>
                    <th class="admin-table-order">Ordem</th>
                    <th class="admin-table-actions" style="width:140px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($newsList as $n): ?>
                    <?php $isActive = (bool)($n['active'] ?? 1); ?>
                    <tr style="<?= !$isActive ? 'opacity:.5;' : '' ?>">
                        <td>
                            <?php if ($newsModel->hasImage((int)$n['id'])): ?>
                                <img src="/news-image?id=<?= (int)$n['id'] ?>"
                                     style="width:80px;height:52px;object-fit:cover;border-radius:6px;">
                            <?php else: ?>
                                <span style="opacity:.4;font-size:.8rem;">sem imagem</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= e($n['title']) ?>
                            <?php if (!empty($n['excerpt'])): ?>
                                <br><small style="opacity:.6;"><?= e(mb_strimwidth($n['excerpt'], 0, 70, '…')) ?></small>
                            <?php endif; ?>
                            <?php if (!$isActive): ?>
                                <br><span style="font-size:.72rem;color:#dc2626;font-weight:700;">● Inativa</span>
                            <?php endif; ?>
                        </td>
                        <td><small><?= e($n['published_at']) ?></small></td>
                        <td>
                            <?php if ($n['featured']): ?>
                                <span class="admin-badge admin-badge--active" style="display:inline-flex;align-items:center;gap:5px;">
                                    <i class="bi bi-star-fill" style="color:#f59e0b;"></i>
                                </span>
                            <?php else: ?>
                                <span class="admin-badge" style="display:inline-flex;align-items:center;gap:5px;">
                                    <i class="bi bi-star" style="opacity:.5;"></i> 
                                </span>
                            <?php endif; ?>
                        </td>
                        <td class="admin-table-order">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <input type="hidden" name="title" value="<?= e($n['title']) ?>">
                                <input type="hidden" name="excerpt" value="<?= e($n['excerpt']) ?>">
                                <input type="hidden" name="url" value="<?= e($n['url']) ?>">
                                <input type="hidden" name="published_at" value="<?= e($n['published_at']) ?>">
                                <input type="hidden" name="featured" value="<?= (int)$n['featured'] ?>">
                                <input type="hidden" name="content_html" value="<?= htmlspecialchars($n['content_html'] ?? '', ENT_QUOTES) ?>">
                                <input type="hidden" name="author" value="<?= e($n['author'] ?? '') ?>">
                                <input class="admin-input-order" type="number" name="sort_order"
                                       value="<?= (int)$n['sort_order'] ?>" min="0"
                                       onchange="this.form.submit()">
                            </form>
                        </td>
                        <td class="admin-table-actions">
                            <div class="admin-td-actions">

                                <?php /* Ativar / Desativar */ ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                    <button class="admin-btn admin-btn--icon <?= $isActive ? 'admin-btn--warning' : 'admin-btn--success' ?>"
                                            type="submit"
                                            title="<?= $isActive ? 'Desativar' : 'Ativar' ?>">
                                        <?php if ($isActive): ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94"/>
                                                <path d="M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19"/>
                                                <path d="M14.12 14.12a3 3 0 1 1-4.24-4.24"/>
                                                <line x1="1" y1="1" x2="23" y2="23"/>
                                            </svg>
                                        <?php else: ?>
                                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                                <circle cx="12" cy="12" r="3"/>
                                            </svg>
                                        <?php endif; ?>
                                    </button>
                                </form>

                                <?php /* Editar */ ?>
                                <button class="admin-btn admin-btn--icon admin-btn--primary"
                                        onclick="toggleEdit(<?= (int)$n['id'] ?>)"
                                        title="Editar">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                </button>

                                <?php /* Destaque (só se não for destaque) */ ?>
                                <?php if (!$n['featured']): ?>
                                    <form method="post">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="action" value="feature">
                                        <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                        <button class="admin-btn admin-btn--icon admin-btn--warning"
                                                type="submit" title="Marcar como destaque">
                                            <i class="bi bi-star-fill"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>

                                <?php /* Excluir */ ?>
                                <form method="post" onsubmit="return confirm('Excluir esta notícia?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                    <button class="admin-btn admin-btn--icon admin-btn--danger"
                                            type="submit" title="Excluir">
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

                    <!-- Inline edit form -->
                    <tr id="edit-<?= (int)$n['id'] ?>"
                        style="display:<?= ($editNews && (int)$editNews['id'] === (int)$n['id']) ? 'table-row' : 'none' ?>;">
                        <td colspan="6" style="padding:20px;background:#f9f9ff;">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="update">
                                <input type="hidden" name="id" value="<?= (int)$n['id'] ?>">
                                <div class="admin-form-grid admin-form-grid--2" style="margin-bottom:14px;">
                                    <div class="admin-field">
                                        <label>Título</label>
                                        <input type="text" name="title" value="<?= e($n['title']) ?>" required>
                                    </div>
                                    <div class="admin-field">
                                        <label>Autor</label>
                                        <input type="text" name="author" value="<?= e($n['author'] ?? '') ?>" placeholder="Nome do autor">
                                    </div>
                                    <div class="admin-field">
                                        <label>Link externo <small style="opacity:.6;">(opcional — substitui a página interna)</small></label>
                                        <input type="text" name="url" value="<?= e($n['url']) ?>" placeholder="https://...">
                                    </div>
                                    <div class="admin-field">
                                        <label>Data de publicação</label>
                                        <input type="date" name="published_at" value="<?= e($n['published_at']) ?>" required>
                                    </div>
                                    <div class="admin-field" style="grid-column:1/-1;">
                                        <label>Resumo <small style="opacity:.6;">(exibido no card)</small></label>
                                        <textarea name="excerpt" rows="2"><?= e($n['excerpt']) ?></textarea>
                                    </div>
                                    <div class="admin-field" style="grid-column:1/-1;">
                                        <label>Conteúdo da notícia <small style="opacity:.6;">(página completa)</small></label>
                                        <textarea name="content_html" id="edit-content-<?= (int)$n['id'] ?>" style="width:100%;"><?= htmlspecialchars($n['content_html'] ?? '', ENT_QUOTES) ?></textarea>
                                    </div>
                                    <!-- Imagem + Tipo + Ordem numa linha compacta -->
                                    <div style="grid-column:1/-1; display:flex; align-items:flex-end; gap:20px; flex-wrap:wrap;">
                                        <div style="display:flex; flex-direction:column; gap:6px;">
                                            <span style="font-size:.78rem; font-weight:700; color:#374151;">Imagem de capa</span>
                                            <div class="admin-img-upload">
                                                <div class="admin-img-upload__preview" style="width:100px; height:68px;">
                                                    <?php if ($newsModel->hasImage((int)$n['id'])): ?>
                                                        <img src="/news-image?id=<?= (int)$n['id'] ?>" alt="">
                                                    <?php else: ?>
                                                        <i class="bi bi-image"></i>
                                                    <?php endif; ?>
                                                </div>
                                                <label class="admin-img-upload__btn" title="Upload imagem de capa">
                                                    <i class="bi bi-upload"></i>
                                                    <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                                                </label>
                                            </div>
                                        </div>
                                        <div style="display:flex; flex-direction:column; gap:6px; min-width:180px;">
                                            <span style="font-size:.78rem; font-weight:700; color:#374151;">Tipo</span>
                                            <select name="featured" style="padding:8px 12px; border:1px solid #dbe3f0; border-radius:10px; background:#fff; font-size:.9rem;">
                                                <option value="0" <?= !$n['featured'] ? 'selected' : '' ?>><i class="bi bi-star"></i> Regular</option>
                                                <option value="1" <?= $n['featured'] ? 'selected' : '' ?>><i class="bi bi-star-fill"></i>Destaque</option>
                                            </select>
                                        </div>
                                        <div style="display:flex; flex-direction:column; gap:6px;">
                                            <span style="font-size:.78rem; font-weight:700; color:#374151;">Ordem</span>
                                            <input type="number" name="sort_order" value="<?= (int)$n['sort_order'] ?>" min="0" style="width:80px; padding:8px 10px; border:1px solid #dbe3f0; border-radius:10px; background:#fff;">
                                        </div>
                                    </div>
                                </div>
                                <div class="admin-actions-row">
                                    <button type="submit" class="admin-btn admin-btn--primary">Salvar alterações</button>
                                    <button type="button" class="admin-btn admin-btn--secondary"
                                            onclick="toggleEdit(<?= (int)$n['id'] ?>)">Cancelar</button>
                                </div>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<!-- ── Nova notícia ────────────────────────────────────────────── -->
<section class="admin-panel" id="form-new" style="display:none;">
    <div class="admin-panel__header"><h2>Nova notícia</h2></div>
    <form method="post" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div class="admin-form-grid admin-form-grid--2">
            <div class="admin-field">
                <label>Título <span style="color:#e03e5e;">*</span></label>
                <input type="text" name="title" required placeholder="Ex: UNIVAG inaugura novo laboratório">
            </div>
            <div class="admin-field">
                <label>Autor</label>
                <input type="text" name="author" placeholder="Nome do autor">
            </div>
            <div class="admin-field">
                <label>Link externo <small style="opacity:.6;">(opcional — substitui a página interna)</small></label>
                <input type="text" name="url" placeholder="https://...">
            </div>
            <div class="admin-field">
                <label>Data de publicação <span style="color:#e03e5e;">*</span></label>
                <input type="date" name="published_at" value="<?= date('Y-m-d') ?>" required>
            </div>
            <div class="admin-field" style="grid-column:1/-1;">
                <label>Resumo <small style="opacity:.6;">(exibido no card)</small></label>
                <textarea name="excerpt" rows="2" placeholder="Breve descrição exibida no card"></textarea>
            </div>
            <div class="admin-field" style="grid-column:1/-1;">
                <label>Conteúdo da notícia <small style="opacity:.6;">(página completa)</small></label>
                <textarea name="content_html" id="new-news-content" style="min-height:300px;width:100%;"></textarea>
            </div>
            <div class="admin-field">
                <label>Imagem de capa</label>
                <div class="admin-img-upload">
                    <div class="admin-img-upload__preview" style="width:100px; height:68px;">
                        <i class="bi bi-image"></i>
                    </div>
                    <label class="admin-img-upload__btn" title="Upload imagem de capa">
                        <i class="bi bi-upload"></i>
                        <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                    </label>
                </div>
            </div>
            <div class="admin-field">
                <label>Tipo</label>
                <select name="featured">
                    <option value="0">Regular</option>
                    <option value="1"><i class="bi bi-star-fill"></i> Destaque (exibida maior na home)</option>
                </select>
            </div>
            <div class="admin-field">
                <label>Ordem de exibição</label>
                <input type="number" name="sort_order" value="<?= $count ?>" min="0">
            </div>
        </div>
        <div class="admin-actions-row" style="margin-top:16px;">
            <button type="submit" class="admin-btn admin-btn--success">Publicar notícia</button>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('form-new')">Cancelar</button>
        </div>
    </form>
</section>

<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
const tinyConfig = {
    language: 'pt_BR',
    language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@23.10.9/langs7/pt_BR.js',
    height: 360,
    menubar: 'edit insert format tools',
    plugins: [
        'advlist', 'autolink', 'lists', 'link', 'image', 'charmap', 'preview',
        'anchor', 'searchreplace', 'visualblocks', 'code', 'fullscreen',
        'insertdatetime', 'media', 'table', 'wordcount'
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
    images_upload_handler: function (blobInfo) {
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
    content_style: 'body { font-family: "Segoe UI", sans-serif; font-size: 15px; line-height: 1.6; padding: 16px; }',
    promotion: false,
    branding: false,
};

// Inicializar editor da nova notícia quando o painel abrir
const activeEditors = {};
function initEditorFor(id) {
    if (activeEditors[id]) return;
    activeEditors[id] = true;
    tinymce.init(Object.assign({}, tinyConfig, { selector: '#' + id }));
}

function toggleEdit(id) {
    const row = document.getElementById('edit-' + id);
    document.querySelectorAll('[id^="edit-"]').forEach(r => { if (r !== row) r.style.display = 'none'; });
    const isOpen = row.style.display !== 'none';
    row.style.display = isOpen ? 'none' : 'table-row';
    if (!isOpen) {
        initEditorFor('edit-content-' + id);
    }
}

function toggleEl(id) {
    const el = document.getElementById(id);
    if (el) {
        const opening = el.style.display === 'none';
        el.style.display = opening ? '' : 'none';
        if (opening && id === 'form-new') {
            initEditorFor('new-news-content');
        }
    }
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

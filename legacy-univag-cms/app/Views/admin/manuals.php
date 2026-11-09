<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?>
    <div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<h1 class="admin-page-title">Manuais e Tutoriais</h1>

<!-- ── GERENCIAMENTO DE CATEGORIAS ───────────────────────────────────── -->
<section class="admin-panel" style="margin-top:0;">
    <div class="admin-panel__header">
        <h2>Categorias</h2>
        <button type="button" class="admin-btn admin-btn--primary" onclick="toggleEl('add-cat-form')">+ Nova Categoria</button>
    </div>

    <!-- Formulário nova categoria -->
    <div id="add-cat-form" style="display:none;border-top:1px solid var(--line);padding:20px;">
        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_category">
            <h3 style="margin:0 0 16px;font-size:1rem;">Nova Categoria</h3>
            <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr auto;gap:12px;align-items:end;">
                <div class="admin-field" style="margin:0;">
                    <label>Chave única <small style="opacity:.5;">ex: aluno</small></label>
                    <input type="text" name="category_key" required pattern="[a-z0-9_\-]+" placeholder="aluno" style="font-family:monospace;">
                </div>
                <div class="admin-field" style="margin:0;">
                    <label>Título</label>
                    <input type="text" name="title" required placeholder="Ex: Manuais do Aluno">
                </div>
                <div class="admin-field" style="margin:0;">
                    <label>Subtítulo Manuais</label>
                    <input type="text" name="manuals_title" placeholder="Documentos e Manuais">
                </div>
                <div class="admin-field" style="margin:0;">
                    <label>Subtítulo Vídeos</label>
                    <input type="text" name="videos_title" placeholder="Vídeos Tutoriais">
                </div>
                <div style="display:flex;gap:6px;padding-bottom:1px;">
                    <button type="submit" class="admin-btn admin-btn--primary">Criar</button>
                    <button type="button" class="admin-btn" onclick="toggleEl('add-cat-form')">Cancelar</button>
                </div>
            </div>
        </form>
    </div>

    <!-- Lista de categorias -->
    <?php if (empty($categories)): ?>
        <p style="padding:16px;opacity:.6;">Nenhuma categoria ainda. Crie uma acima.</p>
    <?php else: ?>
        <table class="admin-table" style="width:100%;margin:0;">
            <colgroup>
                <col style="width:14%">
                <col style="width:24%">
                <col style="width:24%">
                <col style="width:24%">
                <col style="width:6%">
                <col style="width:8%">
            </colgroup>
            <thead>
                <tr>
                    <th>Chave</th>
                    <th>Título</th>
                    <th>Subtítulo Manuais</th>
                    <th>Subtítulo Vídeos</th>
                    <th style="text-align:center;">Ordem</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td><code style="font-size:.8rem;"><?= e($cat['category_key']) ?></code></td>
                    <td><?= e($cat['title']) ?></td>
                    <td style="opacity:.7;"><?= e($cat['manuals_title'] ?: '—') ?></td>
                    <td style="opacity:.7;"><?= e($cat['videos_title'] ?: '—') ?></td>
                    <td style="text-align:center;"><?= (int)$cat['sort_order'] ?></td>
                    <td class="admin-table-actions">
                        <div class="admin-td-actions">
                            <button class="admin-btn admin-btn--icon admin-btn--primary"
                                    onclick="toggleEl('cat-edit-<?= e($cat['category_key']) ?>')"
                                    title="Editar categoria">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </button>
                            <form method="post" onsubmit="return confirm('Excluir categoria \'<?= e(addslashes($cat['title'])) ?>\'?\n\nTodos os manuais desta categoria serão excluídos permanentemente!')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete_category">
                                <input type="hidden" name="category_key" value="<?= e($cat['category_key']) ?>">
                                <button type="submit" class="admin-btn admin-btn--icon admin-btn--danger" title="Excluir categoria">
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
                <tr id="cat-edit-<?= e($cat['category_key']) ?>" style="display:none;background:rgba(0,168,232,.04);">
                    <td colspan="6" style="padding:0;">
                        <form method="post" style="padding:14px 16px;">
                            <?= csrf_field() ?>
                            <input type="hidden" name="action" value="edit_category">
                            <input type="hidden" name="category_key" value="<?= e($cat['category_key']) ?>">
                            <div style="display:grid;grid-template-columns:1fr 1fr 1fr 1fr 80px auto;gap:10px;align-items:end;">
                                <div class="admin-field" style="margin:0;">
                                    <label>Título</label>
                                    <input type="text" name="title" value="<?= e($cat['title']) ?>" required>
                                </div>
                                <div class="admin-field" style="margin:0;">
                                    <label>Subtítulo Manuais</label>
                                    <input type="text" name="manuals_title" value="<?= e($cat['manuals_title']) ?>">
                                </div>
                                <div class="admin-field" style="margin:0;">
                                    <label>Subtítulo Vídeos</label>
                                    <input type="text" name="videos_title" value="<?= e($cat['videos_title']) ?>">
                                </div>
                                <div class="admin-field" style="margin:0;"><!-- spacer --></div>
                                <div class="admin-field" style="margin:0;">
                                    <label>Ordem</label>
                                    <input type="number" name="sort_order" value="<?= (int)$cat['sort_order'] ?>" min="0">
                                </div>
                                <div style="display:flex;gap:6px;padding-bottom:1px;">
                                    <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Salvar</button>
                                    <button type="button" class="admin-btn admin-btn--sm" onclick="toggleEl('cat-edit-<?= e($cat['category_key']) ?>')">Cancelar</button>
                                </div>
                            </div>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</section>

<!-- ── SEÇÕES POR CATEGORIA (dinâmicas) ──────────────────────────────── -->
<?php foreach ($categories as $cat): ?>
    <?php
        $catKey     = $cat['category_key'];
        $catManuals = $manualsByCategory[$catKey] ?? [];
        $isEditCat  = ($action === 'edit' && $editManual && ($editManual['category'] ?? '') === $catKey);
    ?>
    <section class="admin-panel" style="margin-top:28px;">
        <div class="admin-panel__header">
            <h2>
                <?= e($cat['title']) ?>
                <small style="font-weight:400;opacity:.45;font-size:.8rem;margin-left:6px;"><?= count($catManuals) ?> <?= count($catManuals) !== 1 ? 'Manuais' : 'Manual' ?></small>
            </h2>
            <button type="button" class="admin-btn admin-btn--primary" onclick="toggleEl('add-<?= e($catKey) ?>')">+ Novo Manual</button>
        </div>

        <!-- Formulário adicionar manual -->
        <div id="add-<?= e($catKey) ?>" style="display:none;border-top:1px solid var(--line);padding:20px 20px 4px;">
            <form method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="add">
                <input type="hidden" name="category" value="<?= e($catKey) ?>">
                <h3 style="margin:0 0 16px;font-size:.95rem;">Novo manual — <?= e($cat['title']) ?></h3>
                <div style="display:grid; grid-template-columns:auto 1fr; gap:16px; align-items:start;">
                    <!-- Capa grande + PDF abaixo -->
                    <div style="display:flex; flex-direction:column; gap:8px; align-items:center;">
                        <span style="font-size:.72rem; font-weight:700; color:#6b7280; align-self:flex-start;">Capa</span>
                        <label class="admin-img-upload__preview" style="width:160px; height:214px;" title="Upload capa">
                            <i class="bi bi-image"></i>
                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                        </label>
                        <div class="<?= e($catKey) ?>-add-pdf" style="display:flex; flex-direction:column; gap:4px; align-items:center; width:100%;">
                            <span style="font-size:.72rem; font-weight:700; color:#6b7280; align-self:flex-start;">Upload PDF</span>
                            <label class="admin-img-upload__preview" style="width:160px;" title="Upload PDF">
                                <i class="bi bi-file-earmark-pdf" style="font-size:1.8rem; color:#bcc4d6;"></i>
                                <input type="file" name="pdf" accept="application/pdf,.pdf">
                            </label>
                        </div>
                    </div>
                    <!-- Campos texto + descrição -->
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        <div class="admin-infield">
                            <label>Título <span style="color:#e03e5e;">*</span></label>
                            <input type="text" name="title" required placeholder="Ex: Manual do Aluno Digital">
                        </div>
                        <div class="admin-infield">
                            <label>Tipo</label>
                            <select name="media_type" onchange="toggleMedia(this,'<?= e($catKey) ?>-add')">
                                <option value="pdf">PDF / Link externo</option>
                                <option value="video">Vídeo Embutido</option>
                            </select>
                        </div>
                        <div class="admin-infield <?= e($catKey) ?>-add-pdf">
                            <label>URL PDF <small style="opacity:.55;">(opcional, sobrepõe upload)</small></label>
                            <input type="text" name="pdf_url" placeholder="https://...">
                        </div>
                        <div class="admin-infield <?= e($catKey) ?>-add-video" style="display:none;">
                            <label>Vídeo</label>
                            <input type="text" name="video_url" placeholder="https://youtube.com/watch?v=... ou Vimeo">
                        </div>
                        <div class="admin-infield-block">
                            <label>Descrição</label>
                            <textarea name="description" rows="3" placeholder="Breve descrição do manual"></textarea>
                        </div>
                    </div>
                </div>
                <div class="admin-actions-row" style="margin-top:16px;margin-bottom:20px;">
                    <button type="submit" class="admin-btn admin-btn--primary">Salvar manual</button>
                    <button type="button" class="admin-btn" onclick="toggleEl('add-<?= e($catKey) ?>')">Cancelar</button>
                </div>
            </form>
        </div>

        <!-- Lista de manuais desta categoria -->
        <?php if (empty($catManuals)): ?>
            <p style="opacity:.6;padding:14px 0 14px 0;">Nenhum manual nesta categoria ainda.</p>
        <?php else: ?>
            <div class="admin-manuals-list">
                <?php foreach ($catManuals as $manual): ?>
                    <?php $isEditing = ($action === 'edit' && ($editManual['id'] ?? 0) === (int)$manual['id']); ?>
                    <div class="admin-manual-item">
                        <div class="admin-manual-item__thumb">
                            <?php if ($manual['image_mime']): ?>
                                <img src="/image?id=<?= (int)$manual['id'] ?>&type=manual" alt="<?= e($manual['title']) ?>">
                            <?php else: ?>
                                <span class="no-img">📄</span>
                            <?php endif; ?>
                        </div>
                        <div class="admin-manual-item__info">
                            <strong><?= e($manual['title']) ?></strong>
                            <?php if (!empty($manual['description'])): ?>
                                <span><?= e($manual['description']) ?></span>
                            <?php endif; ?>
                            <small><?= $manual['media_type'] === 'video' ? 'Vídeo embutido' : 'PDF/Link' ?> • <?= e(date('d/m/Y', strtotime($manual['created_at']))) ?></small>
                        </div>
                        <div class="admin-manual-item__actions">
                            <a class="admin-btn admin-btn--icon admin-btn--primary"
                               href="manuals.php?action=edit&id=<?= (int)$manual['id'] ?>"
                               title="Editar manual">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                    <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                </svg>
                            </a>
                            <form method="post" onsubmit="return confirm('Remover este manual?')">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int)$manual['id'] ?>">
                                <button type="submit" class="admin-btn admin-btn--icon admin-btn--danger" title="Remover manual">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                                        <path d="M10 11v6"/><path d="M14 11v6"/>
                                        <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                                    </svg>
                                </button>
                            </form>
                        </div>
                    </div>

                    <?php if ($isEditing && $editManual): ?>
                        <div class="admin-subsection" style="margin:4px 0 12px;padding:20px;">
                            <form method="post" enctype="multipart/form-data">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="edit">
                                <input type="hidden" name="id" value="<?= (int)$editManual['id'] ?>">
                                <h3 style="margin:0 0 16px;font-size:.95rem;">Editando: <?= e($editManual['title']) ?></h3>
                                <div style="display:grid; grid-template-columns:auto 1fr; gap:16px; align-items:start;">
                                    <!-- Capa grande + PDF abaixo -->
                                    <div style="display:flex; flex-direction:column; gap:8px; align-items:center;">
                                        <span style="font-size:.72rem; font-weight:700; color:#6b7280; align-self:flex-start;">Capa</span>
                                        <label class="admin-img-upload__preview" style="width:160px; height:214px;" title="Upload capa">
                                            <?php if ($editManual['image_mime']): ?>
                                                <img src="/image?id=<?= (int)$editManual['id'] ?>&type=manual" alt="" style="object-fit:cover;">
                                            <?php else: ?>
                                                <i class="bi bi-image"></i>
                                            <?php endif; ?>
                                            <input type="file" name="image" accept="image/jpeg,image/png,image/webp,image/gif">
                                        </label>
                                        <div class="edit-<?= (int)$editManual['id'] ?>-pdf" style="display:flex; flex-direction:column; gap:4px; width:100%; <?= $editManual['media_type'] === 'video' ? 'display:none;' : '' ?>">
                                            <span style="font-size:.72rem; font-weight:700; color:#6b7280;">Upload PDF</span>
                                            <label class="admin-img-upload__preview" style="width:160px;" title="Upload PDF">
                                                <?php if ($manualModel->hasPdf((int)$editManual['id'])): ?>
                                                    <i class="bi bi-file-earmark-pdf-fill" style="font-size:1.8rem; color:#dc2626;"></i>
                                                <?php else: ?>
                                                    <i class="bi bi-file-earmark-pdf" style="font-size:1.8rem; color:#bcc4d6;"></i>
                                                <?php endif; ?>
                                                <input type="file" name="pdf" accept="application/pdf,.pdf">
                                            </label>
                                            <?php if ($manualModel->hasPdf((int)$editManual['id'])): ?>
                                                <small style="color:#185a2b; font-size:.72rem;">✔ <a href="/file?id=<?= (int)$editManual['id'] ?>" target="_blank">visualizar</a></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    <!-- Campos texto + descrição -->
                                    <div style="display:flex; flex-direction:column; gap:10px;">
                                        <div class="admin-infield">
                                            <label>Título <span style="color:#e03e5e;">*</span></label>
                                            <input type="text" name="title" value="<?= e($editManual['title']) ?>" required>
                                        </div>
                                        <div class="admin-infield">
                                            <label>Tipo</label>
                                            <select name="media_type" onchange="toggleMedia(this,'edit-<?= (int)$editManual['id'] ?>')">
                                                <option value="pdf" <?= $editManual['media_type'] === 'pdf' ? 'selected' : '' ?>>PDF / Link externo</option>
                                                <option value="video" <?= $editManual['media_type'] === 'video' ? 'selected' : '' ?>>Vídeo Embutido</option>
                                            </select>
                                        </div>
                                        <div class="admin-infield edit-<?= (int)$editManual['id'] ?>-pdf" <?= $editManual['media_type'] === 'video' ? 'style="display:none"' : '' ?>>
                                            <label>URL PDF <small style="opacity:.55;">(opcional, sobrepõe upload)</small></label>
                                            <input type="text" name="pdf_url" value="<?= e($editManual['pdf_url'] ?? '') ?>" placeholder="https://...">
                                        </div>
                                        <div class="admin-infield edit-<?= (int)$editManual['id'] ?>-video" <?= $editManual['media_type'] !== 'video' ? 'style="display:none"' : '' ?>>
                                            <label>Vídeo</label>
                                            <input type="text" name="video_url" value="<?= e($editManual['video_url'] ?? '') ?>" placeholder="https://youtube.com/watch?v=...">
                                        </div>
                                        <div class="admin-infield" style="max-width:140px;">
                                            <label>Ordem</label>
                                            <input type="number" name="sort_order" value="<?= (int)$editManual['sort_order'] ?>" min="0">
                                        </div>
                                        <div class="admin-infield-block">
                                            <label>Descrição</label>
                                            <textarea name="description" rows="3"><?= e($editManual['description']) ?></textarea>
                                        </div>
                                    </div>
                                </div>
                                <div class="admin-actions-row" style="margin-top:16px;">
                                    <button type="submit" class="admin-btn admin-btn--primary">Salvar alterações</button>
                                    <a href="manuals.php" class="admin-btn">Cancelar</a>
                                </div>
                            </form>
                        </div>
                    <?php endif; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php endforeach; ?>

<style>
.admin-manuals-list { display:flex; flex-direction:column; gap:8px; padding:8px 0; }
.admin-manual-item { display:grid; grid-template-columns:72px 1fr auto; gap:14px; align-items:center; background:#f9f9ff; border:1px solid var(--line); border-radius:14px; padding:12px; }
.admin-manual-item__thumb { width:72px; height:72px; border-radius:8px; overflow:hidden; background:#eee; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
.admin-manual-item__thumb img { width:100%; height:100%; object-fit:cover; }
.admin-manual-item__thumb .no-img { font-size:2rem; }
.admin-manual-item__info { display:flex; flex-direction:column; gap:3px; min-width:0; }
.admin-manual-item__info strong { font-size:.95rem; }
.admin-manual-item__info span { font-size:.85rem; opacity:.7; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
.admin-manual-item__info small { font-size:.78rem; opacity:.5; }
.admin-manual-item__actions { display:flex; gap:6px; flex-shrink:0; }
.admin-btn--sm { padding:6px 12px; font-size:.82rem; }
.admin-btn--danger { background:#c0392b; color:#fff; }
.admin-btn--danger:hover { background:#a93226; }
</style>

<script>
function toggleEl(id) {
    var el = document.getElementById(id);
    if (el) el.style.display = el.style.display === 'none' ? '' : 'none';
}

function toggleMedia(select, prefix) {
    var isPdf = select.value === 'pdf';
    // For "add" forms: class is like "catKey-add-pdf"
    // For "edit" forms: class is like "edit-123-pdf"
    document.querySelectorAll('.' + prefix + '-pdf').forEach(function(el) {
        el.style.display = isPdf ? '' : 'none';
    });
    document.querySelectorAll('.' + prefix + '-video').forEach(function(el) {
        el.style.display = isPdf ? 'none' : '';
    });
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

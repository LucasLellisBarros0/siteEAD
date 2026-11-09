<?php include __DIR__ . '/partials/header.php'; ?>

<?php if ($flash): ?>
<div class="admin-flash admin-flash--<?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if ($editCourse): ?>
<!-- ── Delete-file forms (outside main form, associated via form= attribute) ── -->
<?php foreach (['cover' => 'Remover imagem de capa?', 'certificate' => 'Remover imagem do certificado?', 'instructor' => 'Remover foto do instrutor?', 'edital' => 'Remover o edital?'] as $ftype => $fconfirm): ?>
<form id="del-<?= $ftype ?>-<?= $editCourse['id'] ?>" method="post" action="nivelamento.php" style="display:none;">
    <?= csrf_field() ?>
    <input type="hidden" name="action" value="delete_file">
    <input type="hidden" name="id" value="<?= $editCourse['id'] ?>">
    <input type="hidden" name="file_type" value="<?= $ftype ?>">
</form>
<?php endforeach; ?>

<!-- ── Edit form ────────────────────────────────────────────────────── -->
<section class="admin-panel">
    <div class="admin-panel__header">
        <h2>Editar: <?= e($editCourse['title']) ?></h2>
        <a href="nivelamento.php" class="admin-btn admin-btn--secondary admin-btn--sm">← Voltar à lista</a>
    </div>
    <form id="nivel-main-form" method="post" action="nivelamento.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= $editCourse['id'] ?>">

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Título do Curso <span style="color:red">*</span></label>
                <input type="text" name="title" value="<?= e($editCourse['title']) ?>" required placeholder="Ex: Nivelamento em Matemática">
            </div>
            <div class="admin-infield">
                <label>Carga Horária</label>
                <input type="text" name="carga_horaria" value="<?= e($editCourse['carga_horaria']) ?>" placeholder="Ex: 40 horas">
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <label style="display:block; font-size:.71rem; font-weight:700; color:#4b5563; text-transform:uppercase; letter-spacing:.05em; margin-bottom:8px;">Conteúdo Programático (Ementa)</label>
            <textarea id="ementa-edit" name="ementa"><?= e($editCourse['ementa']) ?></textarea>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Nome do Instrutor</label>
                <input type="text" name="instructor_name" value="<?= e($editCourse['instructor_name']) ?>" placeholder="Prof. Nome Completo">
            </div>
            <div class="admin-infield">
                <label>E-mail do Instrutor</label>
                <input type="email" name="instructor_email" value="<?= e($editCourse['instructor_email']) ?>" placeholder="professor@univag.edu.br">
            </div>
        </div>

        <p style="font-size:.82rem; font-weight:700; color:var(--admin-topbar-bg-color); margin-bottom:14px; letter-spacing:.04em; text-transform:uppercase;">Datas e Inscrição</p>
        <div class="admin-grid admin-grid--2" style="margin-bottom:16px; gap:16px;">
            <div class="admin-infield">
                <label>Início das Inscrições</label>
                <input type="date" name="registration_start" value="<?= e($editCourse['registration_start'] ?? '') ?>">
            </div>
            <div class="admin-infield">
                <label>Encerramento das Inscrições</label>
                <input type="date" name="registration_end" value="<?= e($editCourse['registration_end'] ?? '') ?>">
            </div>
            <div class="admin-infield">
                <label>Início das Aulas</label>
                <input type="date" name="classes_start" value="<?= e($editCourse['classes_start'] ?? '') ?>">
            </div>
        </div>
        <div class="admin-infield" style="margin-bottom:20px;">
            <label>Link para Fazer Inscrição</label>
            <input type="url" name="enrollment_url" value="<?= e($editCourse['enrollment_url'] ?? '') ?>" placeholder="https://...">
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:24px;">
            <div class="admin-infield">
                <label>Ordem de exibição</label>
                <input type="number" name="sort_order" value="<?= (int)$editCourse['sort_order'] ?>" min="0" style="width:100px;">
            </div>
            <div class="admin-infield" style="display:flex; align-items:center; gap:12px; padding-top:24px;">
                <label class="admin-toggle" style="margin:0;">
                    <input type="checkbox" name="active" value="1" <?= $editCourse['active'] ? 'checked' : '' ?>>
                    <span class="admin-toggle__track"><span class="admin-toggle__thumb"></span></span>
                    <span class="admin-toggle__label">Curso ativo</span>
                </label>
            </div>
        </div>

        <!-- File uploads — buttons use form= to point to external delete forms -->
        <div class="admin-grid admin-grid--2" style="gap:20px; margin-bottom:24px;">

            <!-- Cover image -->
            <div class="admin-panel" style="padding:18px; margin:0;">
                <h3 style="margin:0 0 14px; font-size:.9rem; font-weight:700;">Imagem de Capa</h3>
                <?php if ($editCourse['has_cover']): ?>
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <img src="/nivelamento-image?id=<?= $editCourse['id'] ?>&type=cover" alt="Capa"
                         style="width:80px; height:56px; object-fit:cover; border-radius:8px; border:1px solid var(--line);">
                    <button type="submit"
                            form="del-cover-<?= $editCourse['id'] ?>"
                            class="admin-btn admin-btn--danger admin-btn--sm"
                            onclick="return confirm('Remover imagem de capa?')">
                        <i class="bi bi-trash3-fill"></i> 
                    </button>
                </div>
                <?php endif; ?>
                <div class="admin-infield" style="margin:0;">
                    <label><?= $editCourse['has_cover'] ? 'Substituir imagem' : 'Upload de imagem' ?></label>
                    <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <!-- Certificate image -->
            <div class="admin-panel" style="padding:18px; margin:0;">
                <h3 style="margin:0 0 14px; font-size:.9rem; font-weight:700;">Imagem do Certificado</h3>
                <?php if ($editCourse['has_certificate']): ?>
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <img src="/nivelamento-image?id=<?= $editCourse['id'] ?>&type=certificate" alt="Certificado"
                         style="width:80px; height:56px; object-fit:cover; border-radius:8px; border:1px solid var(--line);">
                    <button type="submit"
                            form="del-certificate-<?= $editCourse['id'] ?>"
                            class="admin-btn admin-btn--danger admin-btn--sm"
                            onclick="return confirm('Remover imagem do certificado?')">
                        <i class="bi bi-trash3-fill"></i>
                    </button>
                </div>
                <?php endif; ?>
                <div class="admin-infield" style="margin:0;">
                    <label><?= $editCourse['has_certificate'] ? 'Substituir imagem' : 'Upload de imagem' ?></label>
                    <input type="file" name="certificate" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <!-- Instructor photo -->
            <div class="admin-panel" style="padding:18px; margin:0;">
                <h3 style="margin:0 0 14px; font-size:.9rem; font-weight:700;">Foto do Instrutor</h3>
                <?php if ($editCourse['has_instructor']): ?>
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <img src="/nivelamento-image?id=<?= $editCourse['id'] ?>&type=instructor" alt="Instrutor"
                         style="width:52px; height:52px; object-fit:cover; border-radius:50%; border:2px solid var(--line);">
                    <button type="submit"
                            form="del-instructor-<?= $editCourse['id'] ?>"
                            class="admin-btn admin-btn--danger admin-btn--sm"
                            onclick="return confirm('Remover foto do instrutor?')">
                        <i class="bi bi-trash3-fill"></i> 
                    </button>
                </div>
                <?php endif; ?>
                <div class="admin-infield" style="margin:0;">
                    <label><?= $editCourse['has_instructor'] ? 'Substituir foto' : 'Upload de foto' ?></label>
                    <input type="file" name="instructor_photo" accept="image/jpeg,image/png,image/webp">
                </div>
            </div>

            <!-- Edital PDF -->
            <div class="admin-panel" style="padding:18px; margin:0;">
                <h3 style="margin:0 0 14px; font-size:.9rem; font-weight:700;">Edital (PDF)</h3>
                <?php if ($editCourse['has_edital']): ?>
                <div style="display:flex; align-items:center; gap:12px; margin-bottom:12px;">
                    <a href="/nivelamento-image?id=<?= $editCourse['id'] ?>&type=edital" target="_blank"
                       class="admin-btn admin-btn--secondary admin-btn--sm" rel="noopener">
                        <i class="bi bi-file-earmark-pdf-fill"></i> Ver PDF atual
                    </a>
                    <button type="submit"
                            form="del-edital-<?= $editCourse['id'] ?>"
                            class="admin-btn admin-btn--danger admin-btn--sm"
                            onclick="return confirm('Remover o edital?')">
                        <i class="bi bi-trash3-fill"></i> 
                    </button>
                </div>
                <?php endif; ?>
                <div class="admin-infield" style="margin:0;">
                    <label><?= $editCourse['has_edital'] ? 'Substituir PDF' : 'Upload do Edital' ?></label>
                    <input type="file" name="edital" accept="application/pdf">
                </div>
            </div>
        </div>

        <div style="display:flex; gap:12px;">
            <button type="submit" class="admin-btn admin-btn--primary">
                <i class="bi bi-check2-circle"></i> Salvar alterações
            </button>
            <a href="nivelamento.php" class="admin-btn admin-btn--secondary">Cancelar</a>
        </div>
    </form>
</section>

<?php else: ?>

<!-- ── Hero settings panel ───────────────────────────────────────────── -->
<section class="admin-panel admin-panel--collapsible admin-panel--collapsed" style="margin-bottom:20px;">
    <div class="admin-panel__header">
        <h2>Textos do Hero</h2>
        <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                onclick="this.closest('.admin-panel').classList.toggle('admin-panel--collapsed')">
            <i class="bi bi-pencil-fill"></i>
        </button>
    </div>
    <form method="post" action="nivelamento.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_hero">
        <div class="admin-grid admin-grid--2" style="margin-bottom:16px;">
            <div class="admin-infield">
                <label>Título principal</label>
                <input type="text" name="hero_title" value="<?= e($nivelamento['hero_title'] ?? 'Cursos de Nivelamento') ?>" placeholder="Cursos de Nivelamento">
            </div>
        </div>
        <div class="admin-infield" style="margin-bottom:20px;">
            <label>Subtítulo</label>
            <input type="text" name="hero_subtitle" value="<?= e($nivelamento['hero_subtitle'] ?? '') ?>" placeholder="Subtítulo do Hero">
        </div>
        <button type="submit" class="admin-btn admin-btn--primary">
            <i class="bi bi-check-circle-fill"></i> 
        </button>
    </form>
</section>

<!-- ── Add new course panel ─────────────────────────────────────────── -->
<section class="admin-panel admin-panel--collapsible admin-panel--collapsed">
    <div class="admin-panel__header">
        <h2>Adicionar Curso de Nivelamento</h2>
        <button type="button" class="admin-btn admin-btn--primary admin-btn--sm"
                onclick="this.closest('.admin-panel').classList.toggle('admin-panel--collapsed')">
            <i class="bi bi-plus-lg"></i> Novo Curso
        </button>
    </div>
    <form method="post" action="nivelamento.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Título do Curso <span style="color:red">*</span></label>
                <input type="text" name="title" required placeholder="Ex: Nivelamento em Matemática">
            </div>
            <div class="admin-infield">
                <label>Carga Horária</label>
                <input type="text" name="carga_horaria" placeholder="Ex: 40 horas">
            </div>
        </div>

        <div style="margin-bottom:20px;">
            <label style="display:block; font-size:.71rem; font-weight:700; color:#4b5563; text-transform:uppercase; letter-spacing:.05em; margin-bottom:8px;">Conteúdo Programático (Ementa)</label>
            <textarea id="ementa-create" name="ementa" placeholder="Descreva os conteúdos abordados no curso..."></textarea>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Nome do Instrutor</label>
                <input type="text" name="instructor_name" placeholder="Prof. Nome Completo">
            </div>
            <div class="admin-infield">
                <label>E-mail do Instrutor</label>
                <input type="email" name="instructor_email" placeholder="professor@univag.edu.br">
            </div>
        </div>

        <p style="font-size:.82rem; font-weight:700; color:var(--admin-topbar-bg-color); margin-bottom:14px; letter-spacing:.04em; text-transform:uppercase;">Datas e Inscrição</p>
        <div class="admin-grid admin-grid--2" style="margin-bottom:16px; gap:16px;">
            <div class="admin-infield">
                <label>Início das Inscrições</label>
                <input type="date" name="registration_start">
            </div>
            <div class="admin-infield">
                <label>Encerramento das Inscrições</label>
                <input type="date" name="registration_end">
            </div>
            <div class="admin-infield">
                <label>Início das Aulas</label>
                <input type="date" name="classes_start">
            </div>
        </div>
        <div class="admin-infield" style="margin-bottom:20px;">
            <label>Link para Fazer Inscrição</label>
            <input type="url" name="enrollment_url" placeholder="https://...">
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Ordem de exibição</label>
                <input type="number" name="sort_order" value="0" min="0" style="width:100px;">
            </div>
        </div>

        <p style="font-size:.82rem; font-weight:700; color:var(--admin-topbar-bg-color); margin-bottom:14px; letter-spacing:.04em; text-transform:uppercase;">Arquivos</p>
        <div class="admin-grid admin-grid--2" style="gap:16px; margin-bottom:24px;">
            <div class="admin-infield">
                <label>Imagem de Capa</label>
                <input type="file" name="cover" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="admin-infield">
                <label>Imagem do Certificado</label>
                <input type="file" name="certificate" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="admin-infield">
                <label>Foto do Instrutor</label>
                <input type="file" name="instructor_photo" accept="image/jpeg,image/png,image/webp">
            </div>
            <div class="admin-infield">
                <label>Edital (PDF)</label>
                <input type="file" name="edital" accept="application/pdf">
            </div>
        </div>

        <button type="submit" class="admin-btn admin-btn--primary">
            <i class="bi bi-plus-circle-fill"></i> Criar Curso
        </button>
    </form>
</section>

<?php endif; ?>

<!-- ── Course list ───────────────────────────────────────────────────── -->
<section class="admin-panel" style="margin-top:24px;">
    <div class="admin-panel__header">
        <h2>Cursos Cadastrados <span class="admin-badge"><?= count($courses) ?></span></h2>
        <?php if (!$editCourse): ?>
        <a href="/nivelamento" target="_blank" rel="noopener" class="admin-btn admin-btn--secondary admin-btn--sm">
            <i class="bi bi-eye"></i> Ver página
        </a>
        <?php endif; ?>
    </div>

    <?php if (empty($courses)): ?>
    <p style="color:#9ca3af; text-align:center; padding:32px 0;">Nenhum curso cadastrado ainda. Clique em "Novo Curso" para adicionar.</p>
    <?php else: ?>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th style="width:40px;">Ord.</th>
                    <th style="width:56px;">Capa</th>
                    <th>Título</th>
                    <th>Carga H.</th>
                    <th>Instrutor</th>
                    <th style="width:72px; text-align:center;">Arquivos</th>
                    <th style="width:72px; text-align:center;">Status</th>
                    <th style="width:130px;">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($courses as $c): ?>
                <!-- External forms for toggle and delete in list -->
                <form id="nivel-toggle-<?= $c['id'] ?>" method="post" action="nivelamento.php" style="display:none;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                </form>
                <form id="nivel-delete-<?= $c['id'] ?>" method="post" action="nivelamento.php" style="display:none;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= $c['id'] ?>">
                </form>
                <tr>
                    <td style="color:#9ca3af; font-size:.82rem;"><?= (int)$c['sort_order'] ?></td>
                    <td>
                        <?php if ($c['has_cover']): ?>
                        <img src="/nivelamento-image?id=<?= $c['id'] ?>&type=cover" alt=""
                             style="width:48px; height:34px; object-fit:cover; border-radius:6px; border:1px solid var(--line);">
                        <?php else: ?>
                        <div style="width:48px; height:34px; background:#f3f4f6; border-radius:6px; border:1px solid var(--line); display:flex; align-items:center; justify-content:center;">
                            <i class="bi bi-image" style="color:#d1d5db; font-size:.9rem;"></i>
                        </div>
                        <?php endif; ?>
                    </td>
                    <td style="font-weight:700;"><?= e($c['title']) ?></td>
                    <td style="color:#6b7280; font-size:.85rem;"><?= e($c['carga_horaria'] ?: '—') ?></td>
                    <td style="font-size:.85rem;"><?= e($c['instructor_name'] ?: '—') ?></td>
                    <td style="text-align:center;">
                        <span title="Certificado" style="margin:0 2px; opacity:<?= $c['has_certificate'] ? '1' : '.25' ?>;">
                            <i class="bi bi-award-fill" style="color:var(--admin-topbar-bg-color);"></i>
                        </span>
                        <span title="Foto instrutor" style="margin:0 2px; opacity:<?= $c['has_instructor'] ? '1' : '.25' ?>;">
                            <i class="bi bi-person-circle" style="color:var(--admin-topbar-bg-color);"></i>
                        </span>
                        <span title="Edital PDF" style="margin:0 2px; opacity:<?= $c['has_edital'] ? '1' : '.25' ?>;">
                            <i class="bi bi-file-earmark-pdf-fill" style="color:var(--admin-topbar-bg-color);"></i>
                        </span>
                    </td>
                    <td style="text-align:center;">
                        <button type="submit"
                                form="nivel-toggle-<?= $c['id'] ?>"
                                class="admin-status-badge <?= $c['active'] ? 'admin-status-badge--active' : 'admin-status-badge--inactive' ?>"
                                style="background:none; border:none; cursor:pointer; padding:0;">
                            <?= $c['active'] ? 'Ativo' : 'Inativo' ?>
                        </button>
                    </td>
                    <td>
                        <div style="display:flex; gap:6px;">
                            <a href="nivelamento.php?action=edit&id=<?= $c['id'] ?>"
                               class="admin-btn admin-btn--secondary admin-btn--icon" title="Editar">
                                <i class="bi bi-pencil-fill"></i>
                            </a>
                            <button type="submit"
                                    form="nivel-delete-<?= $c['id'] ?>"
                                    class="admin-btn admin-btn--danger admin-btn--icon" title="Excluir"
                                    onclick="return confirm('Excluir o curso &quot;<?= e(addslashes($c['title'])) ?>&quot;?')">
                                <i class="bi bi-trash3-fill"></i>
                            </button>
                        </div>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>

<script src="https://cdn.jsdelivr.net/npm/tinymce@7/tinymce.min.js" referrerpolicy="origin"></script>
<script>
(function () {
    var tinyConfig = {
        language: 'pt_BR',
        language_url: 'https://cdn.jsdelivr.net/npm/tinymce-i18n@23.10.9/langs7/pt_BR.js',
        height: 500,
        menubar: false,
        plugins: 'lists link autolink',
        toolbar: 'bold italic underline | bullist numlist | link | removeformat',
        content_style: 'body{font-family:system-ui,sans-serif;font-size:15px;line-height:1.7;}',
        width: '100%',
    };
    <?php if ($editCourse): ?>
    if (document.getElementById('ementa-edit')) {
        tinymce.init(Object.assign({}, tinyConfig, { selector: '#ementa-edit' }));
    }
    <?php else: ?>
    if (document.getElementById('ementa-create')) {
        tinymce.init(Object.assign({}, tinyConfig, { selector: '#ementa-create' }));
    }
    <?php endif; ?>
})();
</script>

<?php include __DIR__ . '/partials/footer.php'; ?>

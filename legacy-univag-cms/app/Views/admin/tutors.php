<?php include __DIR__ . '/partials/header.php'; ?>

<?php if ($flash): ?>
<div class="admin-flash admin-flash--<?= e($flash['type'] ?? 'success') ?>"><?= e($flash['message']) ?></div>
<?php endif; ?>

<?php if ($editTutor): ?>
<!-- ── Edit form ──────────────────────────────────────────────────────── -->
<section class="admin-panel">
    <div class="admin-panel__header">
        <h2>Editar: <?= e($editTutor['name']) ?></h2>
        <a href="tutors.php" class="admin-btn admin-btn--secondary admin-btn--sm">← Voltar à lista</a>
    </div>

    <?php if ($model->hasPhoto((int)$editTutor['id'])): ?>
    <form id="del-photo-form" method="post" action="tutors.php" style="display:none;">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="delete_photo">
        <input type="hidden" name="id" value="<?= (int)$editTutor['id'] ?>">
    </form>
    <?php endif; ?>

    <form method="post" action="tutors.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update">
        <input type="hidden" name="id" value="<?= (int)$editTutor['id'] ?>">

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Nome <span style="color:red">*</span></label>
                <input type="text" name="name" value="<?= e($editTutor['name']) ?>" required>
            </div>
            <div class="admin-infield">
                <label>E-mail</label>
                <input type="email" name="email" value="<?= e($editTutor['email'] ?? '') ?>" placeholder="tutor@univag.edu.br">
            </div>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Link do Chat AVA</label>
                <input type="url" name="ava_chat_url" value="<?= e($editTutor['ava_chat_url'] ?? '') ?>" placeholder="https://avaunivag...">
            </div>
            <div class="admin-infield">
                <label>Horário de Atendimento</label>
                <input type="text" name="schedule" value="<?= e($editTutor['schedule'] ?? '') ?>" placeholder="Seg–Sex: 8h–18h">
            </div>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Cursos Atendidos <span style="font-size:.75em;font-weight:400;color:#6b7280;">(um por linha)</span></label>
                <textarea name="courses" rows="4" placeholder="Graduação&#10;Pós-Graduação"><?= e(implode("\n", json_decode($editTutor['courses'] ?? '[]', true) ?: [])) ?></textarea>
            </div>
            <div class="admin-infield">
                <label>Modalidades Atendidas <span style="font-size:.75em;font-weight:400;color:#6b7280;">(uma por linha)</span></label>
                <textarea name="modalities" rows="4" placeholder="EAD&#10;Presencial"><?= e(implode("\n", json_decode($editTutor['modalities'] ?? '[]', true) ?: [])) ?></textarea>
            </div>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Foto</label>
                <?php if ($model->hasPhoto((int)$editTutor['id'])): ?>
                    <div style="display:flex;align-items:center;gap:12px;margin-bottom:10px;">
                        <img src="/tutor-photo?id=<?= (int)$editTutor['id'] ?>"
                             style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb;" alt="">
                        <button type="button" class="admin-btn admin-btn--danger admin-btn--sm"
                                onclick="if(confirm('Remover foto?')) document.getElementById('del-photo-form').submit()">
                            Remover foto
                        </button>
                    </div>
                <?php endif; ?>
                <input type="file" name="photo" accept="image/*">
            </div>
            <div style="display:flex;align-items:center;gap:16px;">
                <div class="admin-infield" style="flex:1">
                    <label>Ordem</label>
                    <input type="number" name="sort_order" value="<?= (int)$editTutor['sort_order'] ?>" min="0" style="width:80px;">
                </div>
                <label style="display:flex;align-items:center;gap:8px;margin-top:22px;cursor:pointer;">
                    <input type="checkbox" name="active" value="1" <?= $editTutor['active'] ? 'checked' : '' ?>>
                    <span style="font-weight:600;font-size:.85rem;">Ativo</span>
                </label>
            </div>
        </div>

        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--success">Salvar alterações</button>
            <a href="tutors.php" class="admin-btn admin-btn--secondary">Cancelar</a>
        </div>
    </form>
</section>

<?php else: ?>
<!-- ── Settings panel ─────────────────────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:24px;">
    <div class="admin-panel__header"><h2>Configurações da Seção Tutoria</h2></div>
    <form method="post" action="tutors.php">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="save_settings">
        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;align-items:center;">
            <div class="admin-infield">
                <label>Rótulo do Botão / Título da Seção</label>
                <input type="text" name="tutoria_button_label"
                       value="<?= e($site['tutoria_button_label'] ?? 'Tutoria') ?>"
                       placeholder="Tutoria">
            </div>
            <label style="display:flex;align-items:center;gap:10px;margin-top:22px;cursor:pointer;">
                <input type="checkbox" name="tutoria_enabled" value="1"
                       <?= ($site['tutoria_enabled'] ?? '0') === '1' ? 'checked' : '' ?>>
                <span style="font-weight:700;">Exibir seção de Tutoria no site</span>
            </label>
        </div>
        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--success">Salvar configurações</button>
        </div>
    </form>
</section>

<!-- ── Tutor list ─────────────────────────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:24px;">
    <div class="admin-panel__header">
        <h2>Tutores <span style="font-size:.8rem;font-weight:400;color:#6b7280;">(<?= count($tutors) ?>)</span></h2>
        <button type="button" class="admin-btn admin-btn--primary admin-btn--sm" onclick="toggleEl('tutor-form-new')">+ Novo tutor</button>
    </div>

    <?php if (empty($tutors)): ?>
        <p style="color:#6b7280;padding:20px 0;">Nenhum tutor cadastrado ainda.</p>
    <?php else: ?>
    <table class="admin-table">
        <thead><tr>
            <th style="width:60px;">Foto</th>
            <th>Nome</th>
            <th>E-mail</th>
            <th>Horário</th>
            <th>Cursos / Modalidades</th>
            <th style="width:60px;">Ordem</th>
            <th style="width:80px;">Status</th>
            <th style="width:110px;">Ações</th>
        </tr></thead>
        <tbody>
        <?php foreach ($tutors as $t): ?>
        <tr>
            <td>
                <?php if ($model->hasPhoto((int)$t['id'])): ?>
                    <img src="/tutor-photo?id=<?= (int)$t['id'] ?>"
                         style="width:48px;height:48px;border-radius:50%;object-fit:cover;border:2px solid #e5e7eb;" alt="">
                <?php else: ?>
                    <div style="width:48px;height:48px;border-radius:50%;background:#e5e7eb;display:grid;place-items:center;font-size:1.2rem;font-weight:700;color:#9ca3af;">
                        <?= strtoupper(mb_substr((string)$t['name'], 0, 1)) ?>
                    </div>
                <?php endif; ?>
            </td>
            <td><strong><?= e($t['name']) ?></strong></td>
            <td style="font-size:.82rem;"><?= e($t['email'] ?? '—') ?></td>
            <td style="font-size:.82rem;"><?= e($t['schedule'] ?? '—') ?></td>
            <td style="font-size:.78rem;">
                <?php
                    $tags = array_merge(
                        json_decode($t['courses']    ?? '[]', true) ?: [],
                        json_decode($t['modalities'] ?? '[]', true) ?: []
                    );
                    foreach ($tags as $tag):
                ?>
                <span style="display:inline-block;padding:2px 8px;border-radius:999px;background:#e0e7ff;color:#3730a3;font-size:.72rem;margin:2px;">
                    <?= e($tag) ?>
                </span>
                <?php endforeach; ?>
            </td>
            <td style="text-align:center;"><?= (int)$t['sort_order'] ?></td>
            <td>
                <form method="post" action="tutors.php" style="display:inline;">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="toggle">
                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                    <button type="submit" class="admin-btn admin-btn--sm <?= $t['active'] ? 'admin-btn--success' : 'admin-btn--secondary' ?>">
                        <?= $t['active'] ? 'Ativo' : 'Inativo' ?>
                    </button>
                </form>
            </td>
            <td>
                <a href="tutors.php?action=edit&id=<?= (int)$t['id'] ?>" class="admin-btn admin-btn--secondary admin-btn--sm">Editar</a>
                <form method="post" action="tutors.php" style="display:inline;" onsubmit="return confirm('Excluir este tutor?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?= (int)$t['id'] ?>">
                    <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">🗑</button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</section>

<!-- ── New tutor form ─────────────────────────────────────────────────── -->
<section class="admin-panel" id="tutor-form-new" style="display:none;">
    <div class="admin-panel__header"><h2>Novo Tutor</h2></div>
    <form method="post" action="tutors.php" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Nome <span style="color:red">*</span></label>
                <input type="text" name="name" required placeholder="Prof.ª Nome Completo">
            </div>
            <div class="admin-infield">
                <label>E-mail</label>
                <input type="email" name="email" placeholder="tutor@univag.edu.br">
            </div>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Link do Chat AVA</label>
                <input type="url" name="ava_chat_url" placeholder="https://avaunivag...">
            </div>
            <div class="admin-infield">
                <label>Horário de Atendimento</label>
                <input type="text" name="schedule" placeholder="Seg–Sex: 8h–18h">
            </div>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Cursos Atendidos <span style="font-size:.75em;font-weight:400;color:#6b7280;">(um por linha)</span></label>
                <textarea name="courses" rows="4" placeholder="Graduação&#10;Pós-Graduação&#10;MBA"></textarea>
            </div>
            <div class="admin-infield">
                <label>Modalidades Atendidas <span style="font-size:.75em;font-weight:400;color:#6b7280;">(uma por linha)</span></label>
                <textarea name="modalities" rows="4" placeholder="EAD&#10;Presencial&#10;Semipresencial"></textarea>
            </div>
        </div>

        <div class="admin-grid admin-grid--2" style="margin-bottom:20px;">
            <div class="admin-infield">
                <label>Foto</label>
                <input type="file" name="photo" accept="image/*">
            </div>
            <div style="display:flex;align-items:center;gap:16px;">
                <div class="admin-infield" style="flex:1">
                    <label>Ordem</label>
                    <input type="number" name="sort_order" value="0" min="0" style="width:80px;">
                </div>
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
</section>
<?php endif; ?>

<?php include __DIR__ . '/partials/footer.php'; ?>

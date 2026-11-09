<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title">FAQ — Dúvidas Frequentes</h1>

<!-- ── Categorias ─────────────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:20px;">
    <div class="admin-panel__header" style="cursor:pointer;user-select:none;" onclick="toggleSection('faq-cats-body')">
        <h2>Categorias</h2>
        <div style="display:flex;gap:8px;align-items:center;">
            <button class="admin-btn admin-btn--success admin-btn--sm" type="button"
                    onclick="event.stopPropagation(); toggleEl('faq-cat-new'); if(document.getElementById('faq-cats-body').style.display==='none') toggleSection('faq-cats-body')">
                + Nova categoria
            </button>
            <i class="bi bi-chevron-down" id="faq-cats-chevron" style="opacity:.4;transition:transform .2s;"></i>
        </div>
    </div>
    <div id="faq-cats-body" style="display:none; padding-top:4px;">
        <?php if (empty($allCategories)): ?>
        <p style="opacity:.5; font-size:.85rem;">Nenhuma categoria cadastrada.</p>
        <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:4px;">
            <?php foreach ($allCategories as $cat): ?>
            <div style="border-radius:10px; background:#f8f9fc; padding:10px 14px;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="width:10px;height:10px;border-radius:50%;background:#6366f1;flex-shrink:0;"></span>
                    <span style="flex:1; font-weight:600;"><?= e($cat['name']) ?></span>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--secondary"
                            onclick="toggleEl('faq-cat-edit-<?= (int)$cat['id'] ?>')">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Excluir a categoria \'<?= e(addslashes($cat['name'])) ?>\'?\nPerguntas com esta categoria continuarão existindo.')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cat_delete">
                        <input type="hidden" name="cat_id" value="<?= (int)$cat['id'] ?>">
                        <button type="submit" class="admin-btn admin-btn--icon admin-btn--danger">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                </div>
                <div id="faq-cat-edit-<?= (int)$cat['id'] ?>" style="display:none; margin-top:10px;">
                    <form method="post" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cat_update">
                        <input type="hidden" name="cat_id" value="<?= (int)$cat['id'] ?>">
                        <div class="admin-infield" style="flex:1; min-width:180px;">
                            <label>Nome</label>
                            <input type="text" name="cat_name" value="<?= e($cat['name']) ?>" required>
                        </div>
                        <div style="display:flex;gap:6px;align-self:flex-end;padding-bottom:1px;">
                            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Salvar</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                                    onclick="toggleEl('faq-cat-edit-<?= (int)$cat['id'] ?>')">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- nova categoria -->
        <div id="faq-cat-new" style="display:none; margin-top:14px; border-top:1px solid #e5e7eb; padding-top:14px;">
            <form method="post" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cat_create">
                <div class="admin-infield" style="flex:1; min-width:200px;">
                    <label>Nome da categoria</label>
                    <input type="text" name="cat_name" required placeholder="Ex: Formação Continuada">
                </div>
                <div style="display:flex;gap:6px;align-self:flex-end;padding-bottom:1px;">
                    <button type="submit" class="admin-btn admin-btn--success admin-btn--sm">Criar</button>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" onclick="toggleEl('faq-cat-new')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</section>

<div style="display:flex; align-items:center; gap:12px; margin-bottom:20px; padding:12px 18px; background:#eef2ff; border-radius:12px; font-size:.88rem; color:#3730a3;">
    <span style="font-size:1.4rem;"><i class="bi bi-question-lg"></i></span>
    <div><strong><?= $count ?> pergunta<?= $count !== 1 ? 's' : '' ?> cadastrada<?= $count !== 1 ? 's' : '' ?>.</strong> Organize por categoria para facilitar a navegação do aluno.</div>
    <button class="admin-btn admin-btn--success" style="margin-left:auto;" onclick="toggleEl('form-new')">+ Nova pergunta</button>
</div>

<!-- ── Perguntas agrupadas por categoria ─────────────────── -->
<?php
$grouped = [];
foreach ($faqList as $faq) { $grouped[$faq['category']][] = $faq; }
foreach ($categories as $catKey => $catLabel):
    if (empty($grouped[$catKey])) continue;
?>
<div style="margin-bottom:24px;">
    <h3 style="margin:0 0 10px; font-size:.8rem; font-weight:800; text-transform:uppercase; letter-spacing:.06em; border-bottom:2px solid #eef2ff; padding-bottom:6px;">
        <?= e($catLabel) ?> <span style="opacity:.5;">(<?= count($grouped[$catKey]) ?>)</span>
    </h3>
    <?php foreach ($grouped[$catKey] as $faq): ?>
    <?php $isActive = (bool)$faq['active']; ?>
    <section class="admin-panel" style="margin-bottom:8px;">
        <div class="admin-panel__header">
            <div style="flex:1; cursor:pointer;" onclick="toggleEdit(<?= (int)$faq['id'] ?>)">
                <p style="margin:0; font-weight:700; <?= !$isActive ? 'opacity:.4;' : '' ?>"><?= e($faq['question']) ?></p>
                <small style="opacity:.45;"><?= e(mb_substr(strip_tags($faq['answer']), 0, 80)) ?>…</small>
            </div>
            <div style="display:flex;gap:8px;align-items:center;">
                <form method="post">
                    <?= csrf_field() ?><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?= (int)$faq['id'] ?>">
                    <button class="admin-btn admin-btn--icon <?= $isActive ? 'admin-btn--warning' : 'admin-btn--success' ?>" type="submit">
                        <i class="bi bi-<?= $isActive ? 'eye-slash' : 'eye' ?>"></i>
                    </button>
                </form>
                <span style="font-size:.8rem;opacity:.5;cursor:pointer;" onclick="toggleEdit(<?= (int)$faq['id'] ?>)">▼</span>
            </div>
        </div>
        <div id="edit-<?= (int)$faq['id'] ?>" style="display:<?= $editId===(int)$faq['id']?'block':'none' ?>; padding:16px 0 0;">
            <form method="post" id="form-faq-<?= (int)$faq['id'] ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?= (int)$faq['id'] ?>">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:10px;">
                    <div class="admin-infield" style="grid-column:1/-1;">
                        <label>Pergunta</label>
                        <input type="text" name="question" value="<?= e($faq['question']) ?>" required>
                    </div>
                    <div class="admin-infield" style="grid-column:1/-1;">
                        <label>Resposta</label>
                        <textarea name="answer" rows="4"><?= e($faq['answer']) ?></textarea>
                    </div>
                    <div class="admin-infield">
                        <label>Categoria</label>
                        <select name="category">
                            <?php foreach ($categories as $k => $l): ?>
                            <option value="<?= e($k) ?>" <?= $faq['category']===$k?'selected':'' ?>><?= e($l) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                        <div class="admin-infield"><label>Ordem</label><input type="number" name="sort_order" value="<?= (int)$faq['sort_order'] ?>" min="0"></div>
                        <div class="admin-infield"><label>Status</label>
                            <select name="active">
                                <option value="1" <?= $isActive?'selected':'' ?>>Ativo</option>
                                <option value="0" <?= !$isActive?'selected':'' ?>>Inativo</option>
                            </select>
                        </div>
                    </div>
                </div>
            </form>
            <div class="admin-actions-row">
                <button type="submit" form="form-faq-<?= (int)$faq['id'] ?>" class="admin-btn admin-btn--primary">Salvar</button>
                <form method="post" style="display:inline;" onsubmit="return confirm('Excluir esta pergunta?')">
                    <?= csrf_field() ?><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int)$faq['id'] ?>">
                    <button type="submit" class="admin-btn admin-btn--danger">Excluir</button>
                </form>
            </div>
        </div>
    </section>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>
<?php if ($count === 0): ?><div style="text-align:center;padding:40px;opacity:.5;">Nenhuma pergunta cadastrada ainda.</div><?php endif; ?>

<!-- ── Nova pergunta ─────────────────────────────────────── -->
<section class="admin-panel" id="form-new" style="display:none; margin-top:20px;">
    <div class="admin-panel__header"><h2>Nova pergunta</h2></div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px; margin-bottom:12px;">
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Pergunta</label>
                <input type="text" name="question" required placeholder="Ex: Como faço para recuperar minha senha do AVA?">
            </div>
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Resposta</label>
                <textarea name="answer" rows="4" placeholder="Digite a resposta completa para o aluno…"></textarea>
            </div>
            <div class="admin-infield">
                <label>Categoria</label>
                <select name="category">
                    <?php foreach ($categories as $k => $l): ?><option value="<?= e($k) ?>"><?= e($l) ?></option><?php endforeach; ?>
                </select>
            </div>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                <div class="admin-infield"><label>Ordem</label><input type="number" name="sort_order" value="<?= $count ?>" min="0"></div>
                <div class="admin-infield"><label>Status</label><select name="active"><option value="1">Ativo</option><option value="0">Inativo</option></select></div>
            </div>
        </div>
        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--success">Criar pergunta</button>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('form-new')">Cancelar</button>
        </div>
    </form>
</section>

<script>
function toggleEdit(id){var el=document.getElementById('edit-'+id);document.querySelectorAll('[id^="edit-"]').forEach(function(e){if(e!==el)e.style.display='none';});el.style.display=el.style.display==='none'?'block':'none';}
function toggleEl(id){var el=document.getElementById(id);if(el)el.style.display=el.style.display==='none'?'block':'none';}
function toggleSection(bodyId){var body=document.getElementById(bodyId);var chevron=document.getElementById('faq-cats-chevron');if(!body)return;var open=body.style.display!=='none';body.style.display=open?'none':'block';if(chevron)chevron.style.transform=open?'':'rotate(180deg)';}
</script>
<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

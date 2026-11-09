<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title">Calendário Acadêmico</h1>

<?php
$ptMonths = ['','Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
$ptShort  = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
$groupedList = [];
foreach ($eventList as $ev) {
    $key = date('Y-m', strtotime($ev['date_start']));
    $groupedList[$key][] = $ev;
}
?>

<!-- ── Categorias de eventos ─────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:20px;">
    <div class="admin-panel__header" style="cursor:pointer;user-select:none;" onclick="toggleSection('cal-cats-body')">
        <h2>Categorias de eventos</h2>
        <div style="display:flex;gap:8px;align-items:center;">
            <button class="admin-btn admin-btn--success admin-btn--sm" type="button"
                    onclick="event.stopPropagation(); toggleEl('cal-cat-new'); if(document.getElementById('cal-cats-body').style.display==='none') toggleSection('cal-cats-body')">
                + Nova categoria
            </button>
            <i class="bi bi-chevron-down" id="cal-cats-chevron" style="opacity:.4;transition:transform .2s;"></i>
        </div>
    </div>
    <div id="cal-cats-body" style="display:none; padding-top:4px;">
        <?php if (empty($allCategories)): ?>
        <p style="opacity:.5; font-size:.85rem;">Nenhuma categoria cadastrada.</p>
        <?php else: ?>
        <div style="display:flex; flex-direction:column; gap:4px;">
            <?php foreach ($allCategories as $cat): ?>
            <div style="border-radius:10px; background:#f8f9fc; padding:10px 14px;">
                <div style="display:flex; align-items:center; gap:10px;">
                    <span style="width:20px;height:20px;border-radius:50%;background:<?= e($cat['color_primary']) ?>;flex-shrink:0;border:2px solid #fff;box-shadow:0 0 0 1px rgba(0,0,0,.12);"></span>
                    <span style="flex:1; font-weight:600;"><?= e($cat['name']) ?></span>
                    <button type="button" class="admin-btn admin-btn--icon admin-btn--secondary"
                            onclick="toggleEl('cal-cat-edit-<?= (int)$cat['id'] ?>')">
                        <i class="bi bi-pencil"></i>
                    </button>
                    <form method="post" style="display:inline;"
                          onsubmit="return confirm('Excluir a categoria \'<?= e(addslashes($cat['name'])) ?>\'?\nEventos com esta categoria continuarão existindo.')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cat_delete">
                        <input type="hidden" name="cat_id" value="<?= (int)$cat['id'] ?>">
                        <button type="submit" class="admin-btn admin-btn--icon admin-btn--danger">
                            <i class="bi bi-trash3"></i>
                        </button>
                    </form>
                </div>
                <div id="cal-cat-edit-<?= (int)$cat['id'] ?>" style="display:none; margin-top:10px;">
                    <form method="post" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="cat_update">
                        <input type="hidden" name="cat_id" value="<?= (int)$cat['id'] ?>">
                        <div class="admin-infield" style="flex:1; min-width:140px;">
                            <label>Nome</label>
                            <input type="text" name="cat_name" value="<?= e($cat['name']) ?>" required>
                        </div>
                        <div class="admin-infield">
                            <label>Cor</label>
                            <input type="color" name="cat_color1" value="<?= e($cat['color_primary']) ?>" style="height:38px;padding:2px 4px;width:60px;">
                        </div>
                        <div style="display:flex;gap:6px;align-self:flex-end;padding-bottom:1px;">
                            <button type="submit" class="admin-btn admin-btn--primary admin-btn--sm">Salvar</button>
                            <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm"
                                    onclick="toggleEl('cal-cat-edit-<?= (int)$cat['id'] ?>')">Cancelar</button>
                        </div>
                    </form>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>

        <!-- nova categoria -->
        <div id="cal-cat-new" style="display:none; margin-top:14px; border-top:1px solid #e5e7eb; padding-top:14px;">
            <form method="post" style="display:flex; gap:8px; align-items:flex-end; flex-wrap:wrap;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="cat_create">
                <div class="admin-infield" style="flex:1; min-width:160px;">
                    <label>Nome da categoria</label>
                    <input type="text" name="cat_name" required placeholder="Ex: Formatura">
                </div>
                <div class="admin-infield">
                    <label>Cor</label>
                    <input type="color" name="cat_color1" value="#6366f1" style="height:38px;padding:2px 4px;width:60px;">
                </div>
                <div style="display:flex;gap:6px;align-self:flex-end;padding-bottom:1px;">
                    <button type="submit" class="admin-btn admin-btn--success admin-btn--sm">Criar</button>
                    <button type="button" class="admin-btn admin-btn--secondary admin-btn--sm" onclick="toggleEl('cal-cat-new')">Cancelar</button>
                </div>
            </form>
        </div>
    </div>
</section>

<!-- ── PDF do calendário ─────────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:20px;">
    <div class="admin-panel__header">
        <h2>Calendário em PDF</h2>
        <p style="margin:4px 0 0;font-size:.85rem;opacity:.6;">O PDF ficará disponível para download na página do calendário, junto com o calendário dinâmico.</p>
    </div>
    <div style="display:flex; align-items:center; gap:8px;">
        <!-- Ícone indicador -->
        <span class="admin-btn admin-btn--icon" style="pointer-events:none; background:#f3f4f6;">
            <?php if ($hasPdf): ?>
                <i class="bi bi-file-earmark-pdf-fill" style="color:#dc2626;"></i>
            <?php else: ?>
                <i class="bi bi-file-earmark-pdf" style="color:#bcc4d6;"></i>
            <?php endif; ?>
        </span>

        <!-- Visualizar -->
        <?php if ($hasPdf): ?>
        <a href="/site-image?key=calendar_pdf" target="_blank" rel="noopener"
           class="admin-btn admin-btn--icon admin-btn--secondary" title="Visualizar PDF">
            <i class="bi bi-eye"></i>
        </a>
        <?php endif; ?>

        <!-- Upload -->
        <form method="post" enctype="multipart/form-data" id="form-pdf-upload" style="display:contents;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_pdf">
            <input type="file" id="cal-pdf-input" name="calendar_pdf" accept="application/pdf,.pdf"
                   style="display:none;" onchange="this.form.submit()">
            <button type="button" class="admin-btn admin-btn--icon admin-btn--primary" title="Enviar PDF"
                    onclick="document.getElementById('cal-pdf-input').click()">
                <i class="bi bi-upload"></i>
            </button>
        </form>

        <!-- Excluir -->
        <?php if ($hasPdf): ?>
        <form method="post" onsubmit="return confirm('Remover o PDF do calendário?')" style="display:contents;">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="upload_pdf">
            <input type="hidden" name="remove_pdf" value="1">
            <button type="submit" class="admin-btn admin-btn--icon admin-btn--danger" title="Remover PDF">
                <i class="bi bi-trash3-fill"></i>
            </button>
        </form>
        <?php endif; ?>

        <?php if (!$hasPdf): ?>
        <span style="font-size:.82rem; opacity:.45; margin-left:4px;">Nenhum PDF cadastrado.</span>
        <?php endif; ?>
    </div>
</section>

<!-- ── Toolbar: legenda + novo evento ───────────────────── -->
<div style="display:flex; flex-wrap:wrap; gap:8px; margin-bottom:16px; align-items:center;">
    <?php foreach ($categories as $key => $cat): ?>
    <span style="display:inline-flex; align-items:center; gap:5px; padding:5px 12px; border-radius:999px; background:<?= e($cat['color']) ?>18; color:<?= e($cat['color']) ?>; font-size:.75rem; font-weight:700;">
        <span style="width:8px;height:8px;border-radius:50%;background:<?= e($cat['color']) ?>;display:inline-block;"></span>
        <?= e($cat['label']) ?>
    </span>
    <?php endforeach; ?>
    <div style="margin-left:auto; display:flex; gap:8px; align-items:center;">
        <?php if (!empty($eventList)): ?>
        <form method="post" id="form-delete-all" onsubmit="return confirmDeleteAll(event)">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_all">
            <button type="submit" class="admin-btn admin-btn--danger admin-btn--sm">
                <i class="bi bi-trash3"></i> Apagar todos os eventos
            </button>
        </form>
        <?php endif; ?>
        <button class="admin-btn admin-btn--success admin-btn--sm" onclick="toggleEl('form-new')">
            + Novo evento
        </button>
    </div>
</div>

<!-- ── Lista de eventos agrupada por mês ────────────────── -->
<?php if (empty($groupedList)): ?>
<div style="text-align:center;padding:40px;opacity:.5;">Nenhum evento cadastrado. Clique em "+ Novo evento".</div>
<?php endif; ?>

<?php foreach ($groupedList as $monthKey => $monthEvents): ?>
<?php [$yr, $mo] = explode('-', $monthKey); ?>
<div class="admin-panel" style="margin-bottom:16px; padding:0; overflow:hidden;">
    <div style="background:#f0f4ff; padding:8px 16px; font-size:.68rem; font-weight:900; text-transform:uppercase; letter-spacing:.12em; color:var(--admin-topbar-bg-color, #3730a3); border-bottom:1px solid #e5e7eb;">
        <?= ($ptMonths[(int)$mo] ?? '') . ' ' . $yr ?>
        <span style="font-weight:400; opacity:.5; margin-left:6px;"><?= count($monthEvents) ?> evento<?= count($monthEvents) !== 1 ? 's' : '' ?></span>
    </div>

    <?php foreach ($monthEvents as $ev):
        $cat = $categories[$ev['category']] ?? ['label' => 'Outros', 'color' => '#6b7280'];
        $isActive = (bool) $ev['active'];
    ?>
    <div style="border-left:4px solid <?= e($cat['color']) ?>; padding:10px 16px; border-bottom:1px solid #f1f3f7; display:flex; align-items:center; gap:14px;">
        <!-- Dia -->
        <div style="text-align:center; min-width:38px; flex-shrink:0;">
            <div style="font-size:1.3rem; font-weight:900; color:<?= e($cat['color']) ?>; line-height:1;"><?= date('d', strtotime($ev['date_start'])) ?></div>
            <div style="font-size:.6rem; font-weight:700; text-transform:uppercase; opacity:.55;"><?= $ptShort[(int)date('m', strtotime($ev['date_start']))] ?? '' ?></div>
        </div>
        <!-- Info -->
        <div style="flex:1; min-width:0;">
            <div style="font-weight:700; font-size:.9rem; <?= !$isActive ? 'opacity:.38;' : '' ?>"><?= e($ev['title']) ?></div>
            <div style="display:flex; align-items:center; gap:6px; margin-top:3px; flex-wrap:wrap;">
                <span style="background:<?= e($cat['color']) ?>22; color:<?= e($cat['color']) ?>; padding:1px 8px; border-radius:999px; font-size:.7rem; font-weight:700;"><?= e($cat['label']) ?></span>
                <?php if (!empty($ev['date_end']) && $ev['date_end'] !== $ev['date_start']): ?>
                <span style="font-size:.72rem; opacity:.5;">até <?= date('d/m/Y', strtotime($ev['date_end'])) ?></span>
                <?php endif; ?>
                <?php if (!empty($ev['description'])): ?>
                <span style="font-size:.72rem; opacity:.45;"><?= e(mb_substr($ev['description'], 0, 60)) ?><?= mb_strlen($ev['description']) > 60 ? '…' : '' ?></span>
                <?php endif; ?>
                <?php if (!$isActive): ?>
                <span style="font-size:.7rem; color:#f59e0b; font-weight:700;">Inativo</span>
                <?php endif; ?>
            </div>
        </div>
        <!-- Ações -->
        <div style="display:flex; gap:6px; align-items:center; flex-shrink:0;">
            <form method="post" style="display:inline;">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="toggle">
                <input type="hidden" name="id" value="<?= (int)$ev['id'] ?>">
                <button class="admin-btn admin-btn--icon <?= $isActive ? 'admin-btn--warning' : 'admin-btn--success' ?>" type="submit" title="<?= $isActive ? 'Desativar' : 'Ativar' ?>">
                    <i class="bi bi-<?= $isActive ? 'eye-slash' : 'eye' ?>"></i>
                </button>
            </form>
            <button type="button" class="admin-btn admin-btn--icon admin-btn--secondary" title="Editar"
                    onclick="toggleEdit(<?= (int)$ev['id'] ?>)">
                <i class="bi bi-pencil"></i>
            </button>
        </div>
    </div>

    <!-- Formulário de edição inline -->
    <div id="edit-<?= (int)$ev['id'] ?>" style="display:<?= $editId === (int)$ev['id'] ? 'block' : 'none' ?>; padding:16px; background:#f8f9fc; border-bottom:1px solid #e5e7eb;">
        <form method="post" id="form-ev-<?= (int)$ev['id'] ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="id" value="<?= (int)$ev['id'] ?>">
            <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:12px; margin-bottom:10px;">
                <div class="admin-infield" style="grid-column:1/-1;">
                    <label>Título do evento</label>
                    <input type="text" name="title" value="<?= e($ev['title']) ?>" required>
                </div>
                <div class="admin-infield">
                    <label>Data início</label>
                    <input type="date" name="date_start" value="<?= e($ev['date_start']) ?>" required>
                </div>
                <div class="admin-infield">
                    <label>Data fim <small style="opacity:.5;">(opcional)</small></label>
                    <input type="date" name="date_end" value="<?= e($ev['date_end'] ?? '') ?>">
                </div>
                <div class="admin-infield">
                    <label>Categoria</label>
                    <select name="category">
                        <?php foreach ($categories as $k => $c): ?>
                        <option value="<?= e($k) ?>" <?= $ev['category'] === $k ? 'selected' : '' ?>><?= e($c['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="admin-infield">
                    <label>Status</label>
                    <select name="active">
                        <option value="1" <?= $isActive ? 'selected' : '' ?>>Ativo</option>
                        <option value="0" <?= !$isActive ? 'selected' : '' ?>>Inativo</option>
                    </select>
                </div>
                <div class="admin-infield" style="grid-column:1/-1;">
                    <label>Descrição <small style="opacity:.5;">(opcional)</small></label>
                    <textarea name="description" rows="2"><?= e($ev['description'] ?? '') ?></textarea>
                </div>
            </div>
        </form>
        <div class="admin-actions-row">
            <button type="submit" form="form-ev-<?= (int)$ev['id'] ?>" class="admin-btn admin-btn--primary"><i class="bi bi-floppy"></i></button>
            <form method="post" style="display:inline;" onsubmit="return confirm('Excluir este evento?')">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete">
                <input type="hidden" name="id" value="<?= (int)$ev['id'] ?>">
                <button type="submit" class="admin-btn admin-btn--danger"><i class="bi bi-trash"></i></button>
            </form>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEdit(<?= (int)$ev['id'] ?>)">Cancelar</button>
        </div>
    </div>
    <?php endforeach; ?>
</div>
<?php endforeach; ?>

<!-- ── Novo evento ───────────────────────────────────────── -->
<section class="admin-panel" id="form-new" style="display:none; margin-top:20px;">
    <div class="admin-panel__header"><h2>Novo evento</h2></div>
    <form method="post">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="create">
        <div style="display:grid; grid-template-columns:1fr 1fr 1fr 1fr; gap:12px; margin-bottom:12px;">
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Título do evento</label>
                <input type="text" name="title" required placeholder="Ex: Período de matrículas 2026.1">
            </div>
            <div class="admin-infield">
                <label>Data início</label>
                <input type="date" name="date_start" required>
            </div>
            <div class="admin-infield">
                <label>Data fim <small style="opacity:.5;">(opcional)</small></label>
                <input type="date" name="date_end">
            </div>
            <div class="admin-infield">
                <label>Categoria</label>
                <select name="category">
                    <?php foreach ($categories as $k => $c): ?>
                    <option value="<?= e($k) ?>"><?= e($c['label']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="admin-infield">
                <label>Status</label>
                <select name="active"><option value="1">Ativo</option><option value="0">Inativo</option></select>
            </div>
            <div class="admin-infield" style="grid-column:1/-1;">
                <label>Descrição <small style="opacity:.5;">(opcional)</small></label>
                <textarea name="description" rows="2" placeholder="Detalhes adicionais sobre este evento…"></textarea>
            </div>
        </div>
        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--success">Criar evento</button>
            <button type="button" class="admin-btn admin-btn--secondary" onclick="toggleEl('form-new')">Cancelar</button>
        </div>
    </form>
</section>

<script>
function toggleEdit(id) {
    var el = document.getElementById('edit-' + id);
    document.querySelectorAll('[id^="edit-"]').forEach(function(e) { if (e !== el) e.style.display = 'none'; });
    el.style.display = el.style.display === 'none' ? 'block' : 'none';
}
function toggleEl(id) { var el = document.getElementById(id); if (el) el.style.display = el.style.display === 'none' ? 'block' : 'none'; }
function toggleSection(bodyId) {
    var body    = document.getElementById(bodyId);
    var chevron = document.getElementById('cal-cats-chevron');
    if (!body) return;
    var open = body.style.display !== 'none';
    body.style.display = open ? 'none' : 'block';
    if (chevron) chevron.style.transform = open ? '' : 'rotate(180deg)';
}
function confirmDeleteAll(e) {
    e.preventDefault();
    if (!confirm('Tem certeza que deseja apagar TODOS os eventos do calendário?\n\nEssa ação não pode ser desfeita.')) return false;
    if (!confirm('Confirmar exclusão em massa de todos os eventos?')) return false;
    document.getElementById('form-delete-all').submit();
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

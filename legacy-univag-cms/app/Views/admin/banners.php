<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title">Gerenciar Banners</h1>
<div class="admin-grid-cards">
    <section class="admin-stat-card"><h2>Total</h2><strong><?= count($slides) ?></strong></section>
    <section class="admin-stat-card"><h2>Ativos</h2><strong><?= count(array_filter($slides, static fn(array $slide): bool => !empty($slide['active']))) ?></strong></section>
    <section class="admin-stat-card"><h2>Com CTA secundário</h2><strong><?= count(array_filter($slides, static fn(array $slide): bool => !empty($slide['secondary_cta_label']))) ?></strong></section>
</div>
<section class="admin-panel">
    <div class="admin-panel__header">
        <h2>Lista de banners</h2>
        <a class="admin-btn admin-btn--success" href="upload.php">Adicionar banner</a>
    </div>
    <div class="admin-table-wrap">
        <table class="admin-table">
            <thead>
                <tr>
                    <th>Imagem</th>
                    <th>Botões</th>
                    <th>Status</th>
                    <th class="admin-table-order">Ordem</th>
                    <th class="admin-table-actions">Ações</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($slides as $slide): ?>
                    <tr>
                        <td>
                            <div style="display:flex; gap:12px; align-items:flex-end;">
                                <!-- Desktop -->
                                <?php if (!empty($slide['image'])): ?>
                                <?php $__thumbSrc = !preg_match('#^https?://#', $slide['image']) ? '../' . $slide['image'] : $slide['image']; ?>
                                <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0;">
                                    <img src="<?= e($__thumbSrc) ?>" alt="banner desktop"
                                         style="display:block;width:120px;height:72px;object-fit:cover;border-radius:8px;">
                                    <span style="font-size:.65rem;color:#6b7280;">Desktop</span>
                                </div>
                                <?php endif; ?>
                                <!-- Mobile -->
                                <?php if (!empty($slide['image_mobile'])): ?>
                                <?php $__thumbMobile = !preg_match('#^https?://#', $slide['image_mobile']) ? '../' . $slide['image_mobile'] : $slide['image_mobile']; ?>
                                <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0;">
                                    <img src="<?= e($__thumbMobile) ?>" alt="banner mobile"
                                         style="display:block;width:54px;height:72px;object-fit:cover;border-radius:8px;">
                                    <span style="font-size:.65rem;color:#6b7280;">Mobile</span>
                                </div>
                                <?php else: ?>
                                <div style="display:flex;flex-direction:column;align-items:center;gap:4px;flex-shrink:0;">
                                    <div style="width:54px;height:72px;border:1.5px dashed #d1d5db;border-radius:8px;display:flex;align-items:center;justify-content:center;opacity:.35;">
                                        <i class="bi bi-phone" style="font-size:1.2rem;color:#6b7280;"></i>
                                    </div>
                                    <span style="font-size:.65rem;color:#9ca3af;">Mobile</span>
                                </div>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td>
                            <small>
                                <?= !empty($slide['cta_label']) ? e($slide['cta_label']) : '<span style="opacity:.4">—</span>' ?>
                                <?= !empty($slide['secondary_cta_label']) ? ' / ' . e($slide['secondary_cta_label']) : '' ?>
                            </small>
                        </td>
                        <td>
                            <span class="admin-badge <?= !empty($slide['active']) ? 'admin-badge--active' : 'admin-badge--inactive' ?>">
                                <?= !empty($slide['active']) ? 'Ativo' : 'Inativo' ?>
                            </span>
                        </td>
                        <td class="admin-table-order">
                            <form method="post">
                                <?= csrf_field() ?>
                                <input type="hidden" name="action" value="order">
                                <input type="hidden" name="id" value="<?= e($slide['id']) ?>">
                                <input class="admin-input-order" type="number" name="order"
                                       value="<?= (int)($slide['order'] ?? 0) ?>"
                                       onchange="this.form.submit()">
                            </form>
                        </td>
                        <td class="admin-table-actions">
                            <div class="admin-td-actions">

                                <?php /* Toggle ativo/inativo */ ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="toggle">
                                    <input type="hidden" name="id" value="<?= e($slide['id']) ?>">
                                    <button class="admin-btn admin-btn--icon <?= !empty($slide['active']) ? 'admin-btn--warning' : 'admin-btn--success' ?>"
                                            type="submit"
                                            title="<?= !empty($slide['active']) ? 'Desativar' : 'Ativar' ?>">
                                        <?php if (!empty($slide['active'])): ?>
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
                                <a class="admin-btn admin-btn--icon admin-btn--primary"
                                   href="edit-banner.php?id=<?= e($slide['id']) ?>"
                                   title="Editar">
                                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/>
                                        <path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/>
                                    </svg>
                                </a>

                                <?php /* Excluir */ ?>
                                <form method="post" onsubmit="return confirm('Deseja excluir este banner?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= e($slide['id']) ?>">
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
    </div>
</section>
<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

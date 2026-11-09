<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>

<h1 class="admin-page-title">Dashboard</h1>

<!-- ── Stat cards ─────────────────────────────────────────────────────── -->
<div class="admin-grid-cards">

    <section class="admin-stat-card">
        <div class="admin-stat-card__icon" style="background:rgba(99,102,241,.12);color:#6366f1;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18"/><path d="M9 21V9"/></svg>
        </div>
        <div class="admin-stat-card__body">
            <h2>Total de banners</h2>
            <strong><?= count($slides) ?></strong>
        </div>
    </section>

    <section class="admin-stat-card">
        <div class="admin-stat-card__icon" style="background:rgba(34,197,94,.12);color:#16a34a;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
        </div>
        <div class="admin-stat-card__body">
            <h2>Banners ativos</h2>
            <strong><?= count($activeSlides) ?></strong>
        </div>
    </section>

    <section class="admin-stat-card">
        <div class="admin-stat-card__icon" style="background:rgba(245,158,11,.12);color:#d97706;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 22h16a2 2 0 0 0 2-2V4a2 2 0 0 0-2-2H8a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2z"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/></svg>
        </div>
        <div class="admin-stat-card__body">
            <h2>Notícias</h2>
            <strong><?= $newsCount ?></strong>
        </div>
    </section>

    <section class="admin-stat-card">
        <div class="admin-stat-card__icon" style="background:rgba(14,165,233,.12);color:#0284c7;">
            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
        </div>
        <div class="admin-stat-card__body">
            <h2>Páginas internas</h2>
            <strong><?= count($content['pages'] ?? []) ?></strong>
        </div>
    </section>

</div>


<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

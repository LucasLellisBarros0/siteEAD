<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?>
<div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= $flash['message'] ?></div>
<?php endif; ?>

<h1 class="admin-page-title">Backup / Restore</h1>

<div style="display:grid; grid-template-columns:1fr 1fr; gap:24px; align-items:start;">

    <!-- ── Exportar ──────────────────────────────────────────────────── -->
    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2 style="display:flex;align-items:center;gap:10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Exportar Backup
            </h2>
        </div>

        <p style="color:#6b7280; font-size:.88rem; margin-bottom:20px; line-height:1.6;">
            Gera um arquivo <strong>.zip</strong> com todo o conteúdo do CMS — textos, imagens, PDFs e arquivos cadastrados. Use para migrar dados entre ambientes (localhost → Azure Teste → Produção).
        </p>

        <div style="background:#f0fdf4; border:1px solid #bbf7d0; border-radius:10px; padding:14px 16px; margin-bottom:20px; font-size:.83rem; color:#166534;">
            <strong style="display:block; margin-bottom:6px;">O backup inclui 100% do conteúdo:</strong>
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:0 16px;">
            <ul style="margin:0; padding-left:18px; line-height:1.9;">
                <li>Favicon e Logos (nav + footer)</li>
                <li>Banners e slides da home</li>
                <li>Configurações de header e footer</li>
                <li>Páginas web (HTML + imagens)</li>
                <li>Conteúdo e configurações do site</li>
                <li>Notícias — textos + imagens</li>
                <li>Modalidades — textos + imagens</li>
            </ul>
            <ul style="margin:0; padding-left:18px; line-height:1.9;">
                <li>Manuais — PDFs + imagens</li>
                <li>Calendário acadêmico + categorias</li>
                <li>Atendimento — cards, telefones, WhatsApp, horário, endereço, foto do local, mapa</li>
                <li>FAQ — perguntas + categorias</li>
                <li>Nivelamento — PDFs, fotos e editais</li>
                <li>Imagens do site (hero, slides sobre…)</li>
                <li>Usuários administradores</li>
            </ul>
            </div>
        </div>

        <form method="post">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="download">
            <button type="submit" class="admin-btn admin-btn--primary" style="width:100%; justify-content:center; gap:8px; padding:12px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Baixar Backup (.zip)
            </button>
        </form>
    </section>

    <!-- ── Importar / Restore ────────────────────────────────────────── -->
    <section class="admin-panel">
        <div class="admin-panel__header">
            <h2 style="display:flex;align-items:center;gap:10px;">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                Importar / Restore
            </h2>
        </div>

        <p style="color:#6b7280; font-size:.88rem; margin-bottom:20px; line-height:1.6;">
            Envie um arquivo <strong>.zip</strong> gerado por este CMS para restaurar o conteúdo. Os dados atuais serão <strong>substituídos</strong> pelos do backup.
        </p>

        <div style="background:#fff7ed; border:1px solid #fed7aa; border-radius:10px; padding:14px 16px; margin-bottom:20px; font-size:.83rem; color:#9a3412;">
            <strong>Atenção:</strong> o restore substitui completamente as tabelas existentes.
            Faça um backup do ambiente atual antes de importar.
        </div>

        <form method="post" enctype="multipart/form-data" onsubmit="return confirmRestore()">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="restore">

            <div class="admin-infield" style="margin-bottom:14px;">
                <label>Arquivo de Backup (.zip)</label>
                <input type="file" name="backup_file" accept=".zip" required
                       style="padding:8px; font-size:.88rem;">
            </div>

            <label style="display:flex; align-items:center; gap:8px; font-size:.85rem; color:#374151; margin-bottom:20px; cursor:pointer;">
                <input type="checkbox" name="include_users" value="1" checked style="width:16px;height:16px;">
                Restaurar usuários administradores
                <span style="opacity:.55; font-size:.78rem;">(desmarque para manter os usuários do ambiente atual)</span>
            </label>

            <button type="submit" class="admin-btn admin-btn--danger" style="width:100%; justify-content:center; gap:8px; padding:12px;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="1 4 1 10 7 10"/><path d="M3.51 15a9 9 0 1 0 .49-3.85"/></svg>
                Restaurar Backup
            </button>
        </form>
    </section>

</div>

<!-- ── Sobre o fluxo ──────────────────────────────────────────────────── -->
<section class="admin-panel" style="margin-top:24px;">
    <div class="admin-panel__header"><h2>Fluxo recomendado entre ambientes</h2></div>
    <div style="display:grid; grid-template-columns:repeat(3,1fr); gap:0; text-align:center; font-size:.85rem;">
        <?php foreach ([
            ['Localhost', '#4f46e5', 'Desenvolvimento e edição de conteúdo'],
            ['Azure Teste', '#0891b2', 'Validação e aprovação'],
            ['Azure Produção', '#059669', 'Publicação final'],
        ] as $i => [$env, $color, $desc]): ?>
        <div style="padding:20px 16px; border-right:<?= $i < 2 ? '1px solid #e5e7eb' : 'none' ?>;">
            <div style="width:40px;height:40px;border-radius:50%;background:<?= $color ?>;color:#fff;display:grid;place-items:center;font-weight:900;font-size:.95rem;margin:0 auto 10px;">
                <?= $i + 1 ?>
            </div>
            <strong style="display:block; margin-bottom:4px; color:<?= $color ?>;"><?= $env ?></strong>
            <span style="color:#6b7280;"><?= $desc ?></span>
            <?php if ($i < 2): ?>
            <div style="margin-top:12px; font-size:.78rem; color:#9ca3af;">
                ↓ Exportar .zip → Importar no próximo
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
</section>

<script>
function confirmRestore() {
    const file = document.querySelector('[name="backup_file"]').value;
    if (!file) return false;
    return confirm(
        'Tem certeza?\n\nIsso irá SUBSTITUIR todo o conteúdo atual pelos dados do backup.\n\n' +
        'Faça um backup do ambiente atual antes de continuar.'
    );
}
</script>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

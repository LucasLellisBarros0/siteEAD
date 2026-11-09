<?php require BASE_PATH . '/app/Views/admin/partials/header.php'; ?>
<?php if ($flash): ?><div class="admin-alert admin-alert--<?= e($flash['type']) ?>"><?= e($flash['message']) ?></div><?php endif; ?>
<h1 class="admin-page-title">Configurações</h1>

<!-- ── Informações do servidor ────────────────────────────── -->
<section class="admin-panel" style="margin-bottom:20px;">
    <div class="admin-panel__header"><h2>Informações do servidor</h2></div>
    <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:12px;">
        <div class="admin-infield">
            <label>PHP</label>
            <input type="text" value="<?= e(phpversion()) ?>" readonly>
        </div>
        <div class="admin-infield">
            <label>MySQL</label>
            <input type="text" value="<?= e($mysqlVersion) ?>" readonly>
        </div>
        <div class="admin-infield">
            <label>Servidor Web</label>
            <input type="text" value="<?= e($_SERVER['SERVER_SOFTWARE'] ?? 'n/d') ?>" readonly>
        </div>
        <div class="admin-infield">
            <label>Sistema Operacional</label>
            <input type="text" value="<?= e(PHP_OS_FAMILY . ' ' . php_uname('r')) ?>" readonly>
        </div>
    </div>
    <div style="display:grid; grid-template-columns:repeat(4,1fr); gap:12px; margin-bottom:16px;">
        <div class="admin-infield">
            <label>Limite de memória</label>
            <input type="text" value="<?= e(ini_get('memory_limit')) ?>" readonly>
        </div>
        <div class="admin-infield">
            <label>Upload máximo</label>
            <input type="text" value="<?= e(ini_get('upload_max_filesize')) ?>" readonly>
        </div>
        <div class="admin-infield">
            <label>POST máximo</label>
            <input type="text" value="<?= e(ini_get('post_max_size')) ?>" readonly>
        </div>
        <div class="admin-infield">
            <label>Fuso horário</label>
            <input type="text" value="<?= e(date_default_timezone_get()) ?>" readonly>
        </div>
    </div>

    <!-- Extensões PHP relevantes -->
    <div style="margin-bottom:16px;">
        <p style="margin:0 0 8px; font-size:.78rem; font-weight:700; text-transform:uppercase; letter-spacing:.05em; color:#6b7280;">Extensões</p>
        <div style="display:flex; flex-wrap:wrap; gap:6px;">
            <?php foreach (['pdo_mysql','gd','mbstring','json','curl','zip','intl','opcache','fileinfo'] as $ext): ?>
            <span style="display:inline-flex; align-items:center; gap:4px; padding:3px 10px; border-radius:999px; font-size:.75rem; font-weight:700;
                         background:<?= extension_loaded($ext) ? '#d1fae5' : '#fee2e2' ?>;
                         color:<?= extension_loaded($ext) ? '#065f46' : '#991b1b' ?>;">
                <i class="bi bi-<?= extension_loaded($ext) ? 'check-circle-fill' : 'x-circle-fill' ?>"></i>
                <?= e($ext) ?>
            </span>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- phpinfo() como tabelas por seção -->
    <?php
    ob_start();
    phpinfo();
    $phpRaw = ob_get_clean();

    preg_match_all('/<h2[^>]*>(.*?)<\/h2>(.*?)(?=<h2[^>]*>|<\/body)/si', $phpRaw, $_phpSecs, PREG_SET_ORDER);

    $parsePhpRows = function(string $html): array {
        $rows = [];
        preg_match_all(
            '/<tr[^>]*>\s*<td[^>]*class="e"[^>]*>(.*?)<\/td>\s*<td[^>]*class="v"[^>]*>(.*?)<\/td>(?:\s*<td[^>]*class="v"[^>]*>(.*?)<\/td>)?\s*<\/tr>/si',
            $html, $m, PREG_SET_ORDER
        );
        foreach ($m as $r) {
            $rows[] = [
                'key'    => trim(strip_tags($r[1])),
                'local'  => trim(strip_tags($r[2])),
                'master' => !empty($r[3]) ? trim(strip_tags($r[3])) : null,
            ];
        }
        return $rows;
    };
    ?>
    <div style="margin-top:16px; display:flex; flex-direction:column; gap:8px;">
    <?php foreach ($_phpSecs as $_sec):
        $_secName = strip_tags($_sec[1]);
        $_secRows = $parsePhpRows($_sec[2]);
        if (!$_secRows) continue;
        $_hasMaster = (bool) array_filter($_secRows, fn($r) => $r['master'] !== null);
    ?>
        <details style="border:1px solid var(--line);border-radius:10px;overflow:hidden;">
            <summary style="cursor:pointer;padding:10px 14px;font-size:.82rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;background:#f8fafc;color:#374151;list-style:none;display:flex;justify-content:space-between;align-items:center;">
                <?= htmlspecialchars($_secName) ?>
                <i class="bi bi-chevron-down" style="font-size:.7rem;transition:transform .2s;"></i>
            </summary>
            <div style="overflow-x:auto;">
                <table style="width:100%;border-collapse:collapse;font-size:.78rem;">
                    <?php if ($_hasMaster): ?>
                    <thead><tr>
                        <th style="text-align:left;padding:6px 10px;background:#f1f5f9;border-bottom:1px solid var(--line);width:38%">Diretiva</th>
                        <th style="text-align:left;padding:6px 10px;background:#f1f5f9;border-bottom:1px solid var(--line)">Local</th>
                        <th style="text-align:left;padding:6px 10px;background:#f1f5f9;border-bottom:1px solid var(--line)">Master</th>
                    </tr></thead>
                    <?php endif; ?>
                    <tbody>
                    <?php foreach ($_secRows as $_i => $_r): ?>
                        <tr style="background:<?= $_i % 2 === 0 ? '#fff' : '#f8fafc' ?>">
                            <td style="padding:5px 10px;border-bottom:1px solid #f1f5f9;color:#374151;font-weight:600;width:38%"><?= htmlspecialchars($_r['key']) ?></td>
                            <td style="padding:5px 10px;border-bottom:1px solid #f1f5f9;color:#6b7280;"><?= htmlspecialchars($_r['local']) ?></td>
                            <?php if ($_hasMaster): ?>
                            <td style="padding:5px 10px;border-bottom:1px solid #f1f5f9;color:#6b7280;"><?= htmlspecialchars($_r['master'] ?? '') ?></td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </details>
    <?php endforeach; ?>
    </div>
</section>

<?php require BASE_PATH . '/app/Views/admin/partials/footer.php'; ?>

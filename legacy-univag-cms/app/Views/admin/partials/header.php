<?php
$user       = $_SESSION['admin_user'] ?? 'admin';
$userId     = (int) ($_SESSION['admin_user_id'] ?? 0);
$__userModel = new \App\Models\UserModel();
$hasAvatar  = $userId > 0 && $__userModel->hasAvatar($userId);
$initial    = strtoupper(mb_substr((string) $user, 0, 1));
$uiTheme    = $userId > 0 ? $__userModel->getUiTheme($userId) : ['color1'=>'','color2'=>'','deg'=>135];

$websitePages = ['banners', 'upload', 'content', 'pages', 'manuals', 'news', 'contact', 'tutores', 'calendar', 'faq', 'nivelamento', 'sobre', 'backup'];
$websiteOpen  = in_array($active ?? '', $websitePages, true);
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title) ?> - CMS UNIVAG EAD</title>
    <meta name="csrf-token" content="<?= e(csrf_token()) ?>">
    <link rel="icon" href="/favicon.ico">
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <?php if ($uiTheme['color1']): ?>
    <?php
        $c1  = e($uiTheme['color1']);
        $c2  = $uiTheme['color2'] ? e($uiTheme['color2']) : '#1a1a2e';
        $deg = (int) $uiTheme['deg'];
        $grad = "linear-gradient({$deg}deg,{$c1} 0%,{$c2} 100%)";
    ?>
    <style>:root{
        --admin-topbar-bg-color:<?= $c1 ?>;
        --sidebar-btn-hover-is-active:<?= $grad ?>;
    }
    .admin-topbar{background:<?= $grad ?> !important;}
    .admin-table thead tr{background:<?= $grad ?> !important;}
    .admin-table th{background:transparent !important;}
    </style>
    <?php endif; ?>
    <?php
        $uiFont = $uiTheme['font'] ?? '';
        if ($uiFont && in_array($uiFont, \App\Models\UserModel::ALLOWED_FONTS, true)):
            $fontParam = str_replace(' ', '+', $uiFont);
    ?>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=<?= e($fontParam) ?>:wght@400;600;700&amp;display=swap">
    <style>.admin-shell,.admin-shell *{font-family:'<?= e($uiFont) ?>',system-ui,sans-serif!important;}</style>
    <?php endif; ?>
</head>
<body class="admin-shell">
    <header class="admin-topbar">
        <div class="admin-topbar__title">
            <strong>CMS UNIVAG EAD</strong>
            <span><?= e($title) ?></span>
        </div>
        <div class="admin-topbar__user">
            <div class="admin-topbar__avatar" title="<?= e((string) $user) ?>">
                <?php if ($hasAvatar): ?>
                    <img src="user-avatar.php?id=<?= $userId ?>" alt="<?= e((string) $user) ?>">
                <?php else: ?>
                    <?= $initial ?>
                <?php endif; ?>
            </div>
            <span><?= e((string) $user) ?></span>
            <a class="admin-btn admin-btn--danger" href="logout.php">Sair</a>
        </div>
    </header>

    <aside class="admin-sidebar">
        <nav>
            <!-- Dashboard -->
            <a href="index.php" class="admin-nav-item <?= ($active ?? '') === 'dashboard' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                Dashboard
            </a>

            <!-- Website EAD (submenu) -->
            <div class="admin-nav-group <?= $websiteOpen ? 'is-open' : '' ?>" id="nav-group-website">
                <button type="button" class="admin-nav-item admin-nav-toggle <?= $websiteOpen ? 'is-active' : '' ?>"
                        onclick="document.getElementById('nav-group-website').classList.toggle('is-open')">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                    Website EAD
                    <svg class="admin-nav-arrow" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 12 15 18 9"/></svg>
                </button>
                <div class="admin-nav-submenu">
                    <a href="banners.php"    class="<?= ($active ?? '') === 'banners'    ? 'is-active' : '' ?>">Banners</a>
                    <a href="upload.php"     class="<?= ($active ?? '') === 'upload'     ? 'is-active' : '' ?>">Novo Banner</a>
                    <a href="content.php"    class="<?= ($active ?? '') === 'content'    ? 'is-active' : '' ?>">Conteúdo do Site</a>
                    <a href="pages.php"      class="<?= ($active ?? '') === 'pages'      ? 'is-active' : '' ?>">Páginas</a>
                    <a href="manuals.php"    class="<?= ($active ?? '') === 'manuals'    ? 'is-active' : '' ?>">Manuais</a>
                    <a href="news.php"       class="<?= ($active ?? '') === 'news'       ? 'is-active' : '' ?>">Notícias</a>
                    <a href="contact.php"    class="<?= ($active ?? '') === 'contact'    ? 'is-active' : '' ?>">Atendimento</a>
                    <a href="calendar.php"  class="<?= ($active ?? '') === 'calendar'   ? 'is-active' : '' ?>">Calendário</a>
                    <a href="faq.php"       class="<?= ($active ?? '') === 'faq'        ? 'is-active' : '' ?>">FAQ</a>
                    <a href="nivelamento.php" class="<?= ($active ?? '') === 'nivelamento' ? 'is-active' : '' ?>">Nivelamento</a>
                    <a href="sobre.php"      class="<?= ($active ?? '') === 'sobre'      ? 'is-active' : '' ?>">Sobre</a>
                    <a href="backup.php"    class="<?= ($active ?? '') === 'backup'     ? 'is-active' : '' ?>">Backup / Restore</a>
                    <a href="/" target="_blank" rel="noopener">Ver Site
                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-left:auto;opacity:.5"><path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/><polyline points="15 3 21 3 21 9"/><line x1="10" y1="14" x2="21" y2="3"/></svg>
                    </a>
                </div>
            </div>

            <!-- Usuários -->
            <a href="users.php" class="admin-nav-item <?= ($active ?? '') === 'users' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                Usuários
            </a>

            <!-- Configurações -->
            <a href="settings.php" class="admin-nav-item <?= ($active ?? '') === 'settings' ? 'is-active' : '' ?>">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                Configurações
            </a>

        </nav>
    </aside>

    <main class="admin-main">

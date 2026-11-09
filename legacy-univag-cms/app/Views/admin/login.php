<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - CMS UNIVAG EAD</title>
    <link rel="stylesheet" href="../assets/css/site.css">
    <link rel="stylesheet" href="css/admin.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
</head>
<body class="admin-login">
    <form method="post" class="admin-login__card">
        <?= csrf_field() ?>
        <h1>CMS UNIVAG EAD</h1>
        <?php if ($error !== ''): ?>
            <div class="admin-alert admin-alert--error"><?= e($error) ?></div>
        <?php endif; ?>
        <div class="admin-field">
            <label>E-mail ou usuário</label>
            <input type="text" name="username" required autocomplete="username" placeholder="email@dominio.com ou admin">
        </div>
        <div class="admin-field">
            <label>Senha</label>
            <div class="admin-login__pw-wrap">
                <input type="password" name="password" id="login-pw" required autocomplete="current-password" placeholder="••••••••">
                <button type="button" class="admin-login__pw-eye" onclick="var i=document.getElementById('login-pw');i.type=i.type==='password'?'text':'password';this.querySelector('i').className=i.type==='password'?'bi bi-eye':'bi bi-eye-slash';" title="Mostrar/ocultar senha">
                    <i class="bi bi-eye"></i>
                </button>
            </div>
        </div>
        <div class="admin-actions-row">
            <button type="submit" class="admin-btn admin-btn--primary">Entrar</button>
            <a href="/" class="admin-btn admin-btn--secondary">Voltar ao site</a>
        </div>
    </form>
</body>
</html>

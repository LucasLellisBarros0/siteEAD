<?php

declare(strict_types=1);

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function is_logged_in(): bool
{
    return isset($_SESSION['admin_user']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        header('Location: login.php');
        exit;
    }
}

// ── Argon2 + timing-safe login ───────────────────────────────────────────────

function admin_attempt_login(string $identifier, string $password): bool
{
    $ip = get_client_ip();

    if (!check_rate_limit($identifier, $ip)) {
        audit_log('login_blocked', 'warning', $identifier, 'Rate limit atingido');
        return false;
    }

    // Try MySQL first — supports e-mail or username
    try {
        $model = new \App\Models\UserModel();
        $user  = $model->findByEmailOrUsername($identifier);
        if ($user) {
            $hash  = (string) $user['password_hash'];
            $valid = password_verify($password, $hash);
            if (!$valid) {
                audit_log('login_failure', 'warning', $identifier, 'Credenciais inválidas', ['ip' => $ip]);
                return false;
            }
            if (password_needs_rehash($hash, PASSWORD_ARGON2ID, argon2_options())) {
                $model->updateHashById((int) $user['id'], hash_password($password));
            }
            session_regenerate_id(true);
            $_SESSION['admin_user']     = $user['username'];
            $_SESSION['admin_user_id']  = (int) $user['id'];
            $_SESSION['admin_login_at'] = time();
            $_SESSION['admin_ip']       = $ip;
            clear_rate_limit($identifier, $ip);
            audit_log('login_success', 'info', $user['username'], 'Login realizado', ['ip' => $ip]);
            return true;
        }
    } catch (\Throwable) {}

    // Fallback: file-based users (username only)
    $users      = users_data();
    $storedHash = $users[$identifier] ?? password_hash('__dummy__', PASSWORD_ARGON2ID);
    $valid      = isset($users[$identifier]) && password_verify($password, $storedHash);

    if (!$valid) {
        audit_log('login_failure', 'warning', $identifier, 'Credenciais inválidas', ['ip' => $ip]);
        return false;
    }

    if (password_needs_rehash($storedHash, PASSWORD_ARGON2ID, argon2_options())) {
        $users[$identifier] = password_hash($password, PASSWORD_ARGON2ID, argon2_options());
        save_users($users);
    }

    // Auto-migrate file user to DB so the user appears in the admin panel
    try {
        $model = new \App\Models\UserModel();
        if (!$model->findByEmailOrUsername($identifier)) {
            $model->create($identifier, $password, 'admin');
            $user = $model->findByEmailOrUsername($identifier);
            if ($user) {
                session_regenerate_id(true);
                $_SESSION['admin_user']     = $user['username'];
                $_SESSION['admin_user_id']  = (int) $user['id'];
                $_SESSION['admin_login_at'] = time();
                $_SESSION['admin_ip']       = $ip;
                clear_rate_limit($identifier, $ip);
                audit_log('login_success', 'info', $identifier, 'Login realizado (migrado para DB)', ['ip' => $ip]);
                return true;
            }
        }
    } catch (\Throwable) {}

    session_regenerate_id(true);
    $_SESSION['admin_user']     = $identifier;
    $_SESSION['admin_login_at'] = time();
    $_SESSION['admin_ip']       = $ip;
    clear_rate_limit($identifier, $ip);
    audit_log('login_success', 'info', $identifier, 'Login realizado (fallback)', ['ip' => $ip]);
    return true;
}

function admin_logout(): void
{
    $user = $_SESSION['admin_user'] ?? null;
    audit_log('logout', 'info', $user, 'Logout realizado');

    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']
        );
    }
    session_destroy();
}

// Argon2id options — secure defaults
function argon2_options(): array
{
    return [
        'memory_cost' => 65536,   // 64 MB
        'time_cost'   => 4,
        'threads'     => 2,
    ];
}

// ── User management with Argon2id ────────────────────────────────────────────

function hash_password(string $password): string
{
    return password_hash($password, PASSWORD_ARGON2ID, argon2_options());
}

function save_users(array $users): void
{
    ensure_storage();
    $php = "<?php\n\nreturn " . var_export($users, true) . ";\n";
    file_put_contents(USERS_FILE, $php);

    // Also persist to MySQL audit
    audit_log('users_updated', 'info', null, 'Tabela de usuários atualizada');
}

// ── List helpers ─────────────────────────────────────────────────────────────

function post_list(string $prefix, array $fields): array
{
    $items = $_POST[$prefix] ?? [];
    if (!is_array($items)) {
        return [];
    }

    $result = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $normalized = [];
        foreach ($fields as $field) {
            $normalized[$field] = trim((string) ($item[$field] ?? ''));
        }

        if (implode('', $normalized) !== '') {
            $result[] = $normalized;
        }
    }

    return $result;
}

function post_tags_list(string $prefix): array
{
    $items = $_POST[$prefix] ?? [];
    if (!is_array($items)) {
        return [];
    }

    $result = [];
    foreach ($items as $item) {
        if (!is_array($item)) {
            continue;
        }

        $title = trim((string) ($item['title'] ?? ''));
        if ($title === '') {
            continue;
        }

        $result[] = [
            'title' => $title,
            'image' => trim((string) ($item['image'] ?? '')),
            'url'   => trim((string) ($item['url'] ?? '')),
            'tags'  => array_values(array_filter(array_map('trim', explode(',', (string) ($item['tags'] ?? ''))))),
        ];
    }

    return $result;
}

function nl2html(string $value): string
{
    return nl2br(e($value));
}

function format_date_br(?string $date): string
{
    if (!$date) {
        return '';
    }
    $timestamp = strtotime($date);
    return $timestamp ? date('d/m/Y', $timestamp) : $date;
}

// ── Bolsas label splitter ────────────────────────────────────────────────────
// Splits "Orgulho de Ser UNIVAG" → ["Orgulho de Ser", "UNIVAG"]
// Single-word labels → ["", "NBB"]
function bolsas_split_label(string $label): array
{
    $label = trim($label);
    // Find last ALL-CAPS word(s) at the end to use as bold part
    if (preg_match('/^(.*?)\s*([A-ZÁÉÍÓÚÃÕÂÊÔÇ+0-9][A-ZÁÉÍÓÚÃÕÂÊÔÇ\s+0-9]*)$/u', $label, $m)) {
        $small = trim($m[1]);
        $bold  = trim($m[2]);
        if ($small !== '' && $bold !== '') {
            return [$small, $bold];
        }
    }
    return ['', $label];
}

// ── YouTube/Vimeo sanitized embed URL ────────────────────────────────────────

function youtube_embed_url(string $url): string
{
    $trimmed = trim($url);
    if ($trimmed === '') {
        return '';
    }

    // YouTube watch or short URL — extract and validate ID
    if (preg_match('~(?:youtube\.com/watch\?(?:.*&)?v=|youtu\.be/)([A-Za-z0-9_-]{5,20})~', $trimmed, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }

    // YouTube embed URL already — validate it
    if (preg_match('~youtube\.com/embed/([A-Za-z0-9_-]{5,20})~', $trimmed, $m)) {
        return 'https://www.youtube.com/embed/' . $m[1];
    }

    // Vimeo — only numeric IDs
    if (preg_match('~vimeo\.com/(?:video/)?(\d{5,12})~', $trimmed, $m)) {
        return 'https://player.vimeo.com/video/' . $m[1];
    }

    // Unknown URL — reject (do not pass through)
    return '';
}

function strftime_compat(string $date, string $format): string
{
    static $ptShort = ['','Jan','Fev','Mar','Abr','Mai','Jun','Jul','Ago','Set','Out','Nov','Dez'];
    static $ptFull  = ['','Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
    $ts = strtotime($date);
    if ($ts === false) return '';
    return match ($format) {
        'M'  => $ptShort[(int)date('n', $ts)] ?? '',
        'B'  => $ptFull[(int)date('n', $ts)]  ?? '',
        'd'  => date('d', $ts),
        'Y'  => date('Y', $ts),
        default => date($format, $ts),
    };
}

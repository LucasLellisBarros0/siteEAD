<?php

declare(strict_types=1);

namespace App\Models;

final class UserModel
{
    private static bool $schemaReady = false;

    private function ensureSchema(): void
    {
        if (self::$schemaReady) return;
        self::$schemaReady = true;
        try {
            $pdo = get_pdo();
            $db  = $pdo->query("SELECT DATABASE()")->fetchColumn();
            foreach ([
                'email'       => "ALTER TABLE cms_users ADD COLUMN email VARCHAR(255) DEFAULT NULL",
                'avatar_data' => "ALTER TABLE cms_users ADD COLUMN avatar_data LONGBLOB DEFAULT NULL",
                'avatar_mime' => "ALTER TABLE cms_users ADD COLUMN avatar_mime VARCHAR(50) DEFAULT NULL",
                'ui_color'    => "ALTER TABLE cms_users ADD COLUMN ui_color VARCHAR(7) DEFAULT NULL",
                'ui_color_2'  => "ALTER TABLE cms_users ADD COLUMN ui_color_2 VARCHAR(7) DEFAULT NULL",
                'ui_grad_deg' => "ALTER TABLE cms_users ADD COLUMN ui_grad_deg SMALLINT DEFAULT 135",
                'ui_font'     => "ALTER TABLE cms_users ADD COLUMN ui_font VARCHAR(50) DEFAULT NULL",
            ] as $col => $sql) {
                $exists = (int) $pdo->query(
                    "SELECT COUNT(*) FROM information_schema.COLUMNS
                     WHERE TABLE_SCHEMA = '{$db}' AND TABLE_NAME = 'cms_users' AND COLUMN_NAME = '{$col}'"
                )->fetchColumn();
                if (!$exists) $pdo->exec($sql);
            }
        } catch (\Throwable) {}
    }

    // ── Read ────────────────────────────────────────────────────────────

    public function all(): array
    {
        $this->ensureSchema();
        try {
            $stmt = get_pdo()->query(
                "SELECT id, username, email, role, active, avatar_mime, ui_color, ui_color_2, ui_grad_deg, ui_font, created_at, updated_at
                 FROM cms_users ORDER BY id ASC"
            );
            return $stmt->fetchAll() ?: [];
        } catch (\Throwable) {
            $rows = [];
            foreach (array_keys(users_data()) as $username) {
                $rows[] = ['id' => 0, 'username' => $username, 'email' => '', 'role' => 'admin',
                           'active' => 1, 'avatar_mime' => null, 'created_at' => '', 'updated_at' => ''];
            }
            return $rows;
        }
    }

    public function find(int $id): ?array
    {
        $this->ensureSchema();
        try {
            $stmt = get_pdo()->prepare(
                "SELECT id, username, email, role, active, avatar_mime, ui_color, ui_color_2, ui_grad_deg, ui_font, created_at, updated_at
                 FROM cms_users WHERE id = ?"
            );
            $stmt->execute([$id]);
            return $stmt->fetch() ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function findByEmailOrUsername(string $identifier): ?array
    {
        $this->ensureSchema();
        try {
            $stmt = get_pdo()->prepare(
                "SELECT id, username, email, password_hash, role, active
                 FROM cms_users WHERE (username = ? OR email = ?) AND active = 1 LIMIT 1"
            );
            $stmt->execute([$identifier, $identifier]);
            return $stmt->fetch() ?: null;
        } catch (\Throwable) {
            return null;
        }
    }

    public function existsByUsername(string $username, int $excludeId = 0): bool
    {
        try {
            $stmt = get_pdo()->prepare("SELECT COUNT(*) FROM cms_users WHERE username = ? AND id != ?");
            $stmt->execute([$username, $excludeId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function existsByEmail(string $email, int $excludeId = 0): bool
    {
        if ($email === '') return false;
        try {
            $stmt = get_pdo()->prepare("SELECT COUNT(*) FROM cms_users WHERE email = ? AND id != ?");
            $stmt->execute([$email, $excludeId]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function hasAvatar(int $id): bool
    {
        try {
            $stmt = get_pdo()->prepare("SELECT COUNT(*) FROM cms_users WHERE id = ? AND avatar_data IS NOT NULL");
            $stmt->execute([$id]);
            return (int) $stmt->fetchColumn() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    public function getAvatar(int $id): ?array
    {
        try {
            $stmt = get_pdo()->prepare("SELECT avatar_data, avatar_mime FROM cms_users WHERE id = ? AND avatar_data IS NOT NULL");
            $stmt->execute([$id]);
            $row = $stmt->fetch();
            if (!$row) return null;
            return ['bytes' => $row['avatar_data'], 'mime' => $row['avatar_mime']];
        } catch (\Throwable) {
            return null;
        }
    }

    public function count(): int
    {
        try {
            return (int) get_pdo()->query("SELECT COUNT(*) FROM cms_users")->fetchColumn();
        } catch (\Throwable) {
            return count(users_data());
        }
    }

    // ── Auth ────────────────────────────────────────────────────────────

    public function verifyByUsername(string $username, string $password): bool
    {
        try {
            $stmt = get_pdo()->prepare("SELECT password_hash FROM cms_users WHERE username = ? AND active = 1");
            $stmt->execute([$username]);
            $hash = $stmt->fetchColumn();
            if (!$hash) return false;
            if (!password_verify($password, (string) $hash)) return false;
            if (password_needs_rehash((string) $hash, PASSWORD_ARGON2ID, argon2_options())) {
                $this->updateHash($username, hash_password($password));
            }
            return true;
        } catch (\Throwable) {
            return $this->verifyFileFallback($username, $password);
        }
    }

    // ── Write ───────────────────────────────────────────────────────────

    public function create(string $username, string $password, string $role = 'admin', string $email = ''): void
    {
        $this->ensureSchema();
        if ($username === '') throw new \RuntimeException('Nome de usuário obrigatório.');
        if (strlen($password) < 8) throw new \RuntimeException('Senha precisa ter no mínimo 8 caracteres.');
        if (!in_array($role, ['admin', 'editor'], true)) throw new \RuntimeException('Role inválida.');
        if ($this->existsByUsername($username)) throw new \RuntimeException("Usuário '{$username}' já existe.");
        if ($email !== '' && $this->existsByEmail($email)) throw new \RuntimeException("E-mail '{$email}' já está em uso.");

        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO cms_users (username, email, password_hash, role) VALUES (?, ?, ?, ?)"
        );
        $stmt->execute([$username, $email ?: null, hash_password($password), $role]);

        audit_log('user_created', 'info', $_SESSION['admin_user'] ?? null,
            "Usuário '{$username}' criado com role '{$role}'");
    }

    public function update(int $id, string $username, string $role, bool $active, string $email = ''): void
    {
        $this->ensureSchema();
        if ($username === '') throw new \RuntimeException('Nome de usuário obrigatório.');
        if (!in_array($role, ['admin', 'editor'], true)) throw new \RuntimeException('Role inválida.');
        if ($this->existsByUsername($username, $id)) throw new \RuntimeException("Usuário '{$username}' já existe.");
        if ($email !== '' && $this->existsByEmail($email, $id)) throw new \RuntimeException("E-mail '{$email}' já está em uso.");

        $stmt = get_pdo()->prepare(
            "UPDATE cms_users SET username = ?, email = ?, role = ?, active = ? WHERE id = ?"
        );
        $stmt->execute([$username, $email ?: null, $role, $active ? 1 : 0, $id]);

        audit_log('user_updated', 'info', $_SESSION['admin_user'] ?? null,
            "Usuário ID {$id} atualizado para '{$username}'");
    }

    public function getUiTheme(int $id): array
    {
    $this->ensureSchema();
         try {
        $stmt = get_pdo()->prepare("SELECT ui_color, ui_color_2, ui_grad_deg, ui_font FROM cms_users WHERE id = ?");
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['color1' => '', 'color2' => '', 'deg' => 135, 'font' => ''];
        }
        return [
            'color1' => $row['ui_color']    ?: '',
            'color2' => $row['ui_color_2']  ?: '',
            'deg'    => (int) ($row['ui_grad_deg'] ?? 135),
            'font'   => $row['ui_font']     ?: '',
        ];
        } catch (\Throwable) { return ['color1' => '', 'color2' => '', 'deg' => 135, 'font' => '']; }
    }

    public function saveUiColor(int $id, string $color): void
    {
        $this->saveUiTheme($id, $color, '', 135);
    }

    public const ALLOWED_FONTS = [
        '', 'Poppins', 'Montserrat', 'Inter', 'Roboto', 'Lato',
        'Nunito', 'Open Sans', 'Raleway', 'DM Sans', 'Bebas Neue',
    ];

    public function saveUiTheme(int $id, string $color1, string $color2, int $deg, string $font = ''): void
    {
        $this->ensureSchema();
        $c1   = preg_match('/^#[0-9a-fA-F]{6}$/', $color1) ? $color1 : null;
        $c2   = preg_match('/^#[0-9a-fA-F]{6}$/', $color2) ? $color2 : null;
        $deg  = max(0, min(360, $deg));
        $font = in_array($font, self::ALLOWED_FONTS, true) ? ($font ?: null) : null;
        try {
            get_pdo()->prepare("UPDATE cms_users SET ui_color = ?, ui_color_2 = ?, ui_grad_deg = ?, ui_font = ? WHERE id = ?")
                ->execute([$c1, $c2, $deg, $font, $id]);
        } catch (\Throwable) {}
    }

    public function saveAvatar(int $id, string $data, string $mime): void
    {
        $this->ensureSchema();
        get_pdo()->prepare("UPDATE cms_users SET avatar_data = ?, avatar_mime = ? WHERE id = ?")
            ->execute([$data, $mime, $id]);
    }

    public function deleteAvatar(int $id): void
    {
        $this->ensureSchema();
        get_pdo()->prepare("UPDATE cms_users SET avatar_data = NULL, avatar_mime = NULL WHERE id = ?")
            ->execute([$id]);
    }

    public function savePassword(string $username, string $password): void
    {
        if (strlen($password) < 8) throw new \RuntimeException('Senha precisa ter no mínimo 8 caracteres.');
        try {
            $pdo  = get_pdo();
            $stmt = $pdo->prepare("UPDATE cms_users SET password_hash = ? WHERE username = ?");
            $stmt->execute([hash_password($password), $username]);
            $users = users_data();
            if (isset($users[$username])) {
                $users[$username] = hash_password($password);
                save_users($users);
            }
        } catch (\Throwable) {
            $users = users_data();
            $users[$username] = hash_password($password);
            save_users($users);
        }
        audit_log('password_changed', 'info', $username, 'Senha alterada');
    }

    public function resetPassword(int $id, string $newPassword): void
    {
        if (strlen($newPassword) < 8) throw new \RuntimeException('Senha precisa ter no mínimo 8 caracteres.');
        get_pdo()->prepare("UPDATE cms_users SET password_hash = ? WHERE id = ?")
            ->execute([hash_password($newPassword), $id]);
        audit_log('password_reset', 'warning', $_SESSION['admin_user'] ?? null,
            "Senha resetada para usuário ID {$id}");
    }

    public function updateHashById(int $id, string $hash): void
    {
        try {
            get_pdo()->prepare("UPDATE cms_users SET password_hash = ? WHERE id = ?")->execute([$hash, $id]);
        } catch (\Throwable) {}
    }

    public function delete(int $id): void
    {
        $pdo   = get_pdo();
        $count = (int) $pdo->query("SELECT COUNT(*) FROM cms_users WHERE active = 1 AND role = 'admin'")->fetchColumn();
        $row   = $this->find($id);
        if ($count <= 1 && $row && $row['role'] === 'admin' && $row['active']) {
            throw new \RuntimeException('Não é possível excluir o único administrador ativo.');
        }
        $pdo->prepare("DELETE FROM cms_users WHERE id = ?")->execute([$id]);
        audit_log('user_deleted', 'warning', $_SESSION['admin_user'] ?? null, "Usuário ID {$id} excluído");
    }

    // ── Private ─────────────────────────────────────────────────────────

    private function updateHash(string $username, string $hash): void
    {
        try {
            get_pdo()->prepare("UPDATE cms_users SET password_hash = ? WHERE username = ?")->execute([$hash, $username]);
        } catch (\Throwable) {}
    }

    private function verifyFileFallback(string $username, string $password): bool
    {
        $users = users_data();
        if (!isset($users[$username])) return false;
        return password_verify($password, $users[$username]);
    }
}

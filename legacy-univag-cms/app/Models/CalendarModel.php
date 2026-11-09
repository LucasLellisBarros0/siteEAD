<?php
declare(strict_types=1);
namespace App\Models;

final class CalendarModel
{
    public const CATEGORIES = [
        'enrollment' => ['label' => 'Matrícula',    'color' => '#6366f1'],
        'exam'       => ['label' => 'Provas',        'color' => '#ef4444'],
        'enade'      => ['label' => 'ENADE',         'color' => '#a855f7'],
        'recess'     => ['label' => 'Recesso',       'color' => '#22c55e'],
        'financial'  => ['label' => 'Financeiro',    'color' => '#f59e0b'],
        'event'      => ['label' => 'Eventos',       'color' => '#06b6d4'],
        'other'      => ['label' => 'Outros',        'color' => '#6b7280'],
    ];

    public function __construct()
    {
        $pdo = get_pdo();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS academic_calendar (
                id          INT AUTO_INCREMENT PRIMARY KEY,
                title       VARCHAR(255) NOT NULL,
                description TEXT,
                date_start  DATE NOT NULL,
                date_end    DATE NULL,
                category    VARCHAR(50) NOT NULL DEFAULT 'other',
                active      TINYINT(1)  NOT NULL DEFAULT 1,
                created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS calendar_categories (
                id              INT AUTO_INCREMENT PRIMARY KEY,
                slug            VARCHAR(50)  NOT NULL DEFAULT '',
                name            VARCHAR(100) NOT NULL,
                color_primary   VARCHAR(20)  NOT NULL DEFAULT '#6b7280',
                color_secondary VARCHAR(20)  NOT NULL DEFAULT '#6b7280',
                sort_order      INT          NOT NULL DEFAULT 0
            )"
        );
        if ((int)$pdo->query("SELECT COUNT(*) FROM calendar_categories")->fetchColumn() === 0) {
            $i = 0;
            foreach (self::CATEGORIES as $slug => $cat) {
                $pdo->prepare(
                    "INSERT INTO calendar_categories (slug, name, color_primary, color_secondary, sort_order) VALUES (?, ?, ?, ?, ?)"
                )->execute([$slug, $cat['label'], $cat['color'], $cat['color'], $i++]);
            }
        }
    }

    public function getCategories(): array
    {
        $rows = get_pdo()->query(
            "SELECT * FROM calendar_categories ORDER BY sort_order ASC, id ASC"
        )->fetchAll() ?: [];
        $result = [];
        foreach ($rows as $row) {
            $result[$row['slug']] = [
                'label'  => $row['name'],
                'color'  => $row['color_primary'],
                'color2' => $row['color_secondary'],
                'id'     => (int) $row['id'],
            ];
        }
        return $result;
    }

    public function allCategories(): array
    {
        return get_pdo()->query(
            "SELECT * FROM calendar_categories ORDER BY sort_order ASC, id ASC"
        )->fetchAll() ?: [];
    }

    public function createCategory(string $name, string $colorPrimary): int
    {
        if (trim($name) === '') throw new \RuntimeException('Nome da categoria é obrigatório.');
        $pdo   = get_pdo();
        $color = $colorPrimary ?: '#6b7280';
        $sort  = (int) $pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM calendar_categories")->fetchColumn();
        $pdo->prepare(
            "INSERT INTO calendar_categories (slug, name, color_primary, color_secondary, sort_order) VALUES ('', ?, ?, ?, ?)"
        )->execute([$name, $color, $color, $sort]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE calendar_categories SET slug = ? WHERE id = ?")->execute(["cat_{$id}", $id]);
        return $id;
    }

    public function updateCategory(int $id, string $name, string $colorPrimary): void
    {
        if (trim($name) === '') throw new \RuntimeException('Nome da categoria é obrigatório.');
        $color = $colorPrimary ?: '#6b7280';
        get_pdo()->prepare(
            "UPDATE calendar_categories SET name=?, color_primary=?, color_secondary=? WHERE id=?"
        )->execute([$name, $color, $color, $id]);
    }

    public function deleteCategory(int $id): void
    {
        get_pdo()->prepare("DELETE FROM calendar_categories WHERE id = ?")->execute([$id]);
    }

    public function all(): array
    {
        return get_pdo()->query(
            "SELECT * FROM academic_calendar ORDER BY date_start ASC, id ASC"
        )->fetchAll() ?: [];
    }

    public function active(): array
    {
        return get_pdo()->query(
            "SELECT * FROM academic_calendar WHERE active = 1 ORDER BY date_start ASC, id ASC"
        )->fetchAll() ?: [];
    }

    public function upcoming(int $days = 60): array
    {
        $stmt = get_pdo()->prepare(
            "SELECT * FROM academic_calendar
             WHERE active = 1 AND date_start BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL ? DAY)
             ORDER BY date_start ASC LIMIT 5"
        );
        $stmt->execute([$days]);
        return $stmt->fetchAll() ?: [];
    }

    public function count(): int
    {
        return (int) get_pdo()->query("SELECT COUNT(*) FROM academic_calendar")->fetchColumn();
    }

    public function create(array $data): int
    {
        $this->validate($data);
        $pdo  = get_pdo();
        $stmt = $pdo->prepare(
            "INSERT INTO academic_calendar (title, description, date_start, date_end, category, active)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $stmt->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['date_start'],
            $data['date_end'] ?: null,
            $data['category'] ?? 'other',
            isset($data['active']) ? (int)$data['active'] : 1,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->validate($data);
        get_pdo()->prepare(
            "UPDATE academic_calendar SET title=?, description=?, date_start=?, date_end=?, category=?, active=? WHERE id=?"
        )->execute([
            $data['title'],
            $data['description'] ?? '',
            $data['date_start'],
            $data['date_end'] ?: null,
            $data['category'] ?? 'other',
            isset($data['active']) ? (int)$data['active'] : 1,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        get_pdo()->prepare("DELETE FROM academic_calendar WHERE id = ?")->execute([$id]);
    }

    public function toggle(int $id): void
    {
        get_pdo()->prepare("UPDATE academic_calendar SET active = 1 - active WHERE id = ?")->execute([$id]);
    }

    public function deleteAll(): int
    {
        $stmt = get_pdo()->query("DELETE FROM academic_calendar");
        return (int) $stmt->rowCount();
    }

    public function groupedByMonth(array $events): array
    {
        $grouped = [];
        foreach ($events as $event) {
            $key = date('Y-m', strtotime($event['date_start']));
            $grouped[$key][] = $event;
        }
        return $grouped;
    }

    private function validate(array $data): void
    {
        if (trim($data['title'] ?? '') === '') throw new \RuntimeException('Título é obrigatório.');
        if (empty($data['date_start']))          throw new \RuntimeException('Data inicial é obrigatória.');
    }
}

<?php
declare(strict_types=1);
namespace App\Models;

final class FaqModel
{
    public const CATEGORIES = [
        'matricula'   => 'Matrícula',
        'ava'         => 'AVA / Plataforma',
        'financeiro'  => 'Financeiro',
        'documentos'  => 'Documentos',
        'estagio'     => 'Estágio / TCC',
        'other'       => 'Outros',
    ];

    public function __construct()
    {
        $pdo = get_pdo();
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS faqs (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                question   VARCHAR(500) NOT NULL,
                answer     TEXT NOT NULL,
                category   VARCHAR(50)  NOT NULL DEFAULT 'other',
                sort_order INT          NOT NULL DEFAULT 0,
                active     TINYINT(1)   NOT NULL DEFAULT 1,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $pdo->exec(
            "CREATE TABLE IF NOT EXISTS faq_categories (
                id         INT AUTO_INCREMENT PRIMARY KEY,
                slug       VARCHAR(50)  NOT NULL DEFAULT '',
                name       VARCHAR(100) NOT NULL,
                sort_order INT          NOT NULL DEFAULT 0
            )"
        );
        if ((int)$pdo->query("SELECT COUNT(*) FROM faq_categories")->fetchColumn() === 0) {
            $i = 0;
            foreach (self::CATEGORIES as $slug => $label) {
                $pdo->prepare(
                    "INSERT INTO faq_categories (slug, name, sort_order) VALUES (?, ?, ?)"
                )->execute([$slug, $label, $i++]);
            }
        }
    }

    public function getCategories(): array
    {
        $rows = get_pdo()->query(
            "SELECT * FROM faq_categories ORDER BY sort_order ASC, id ASC"
        )->fetchAll() ?: [];
        $result = [];
        foreach ($rows as $row) {
            $result[$row['slug']] = $row['name'];
        }
        return $result;
    }

    public function allCategories(): array
    {
        return get_pdo()->query(
            "SELECT * FROM faq_categories ORDER BY sort_order ASC, id ASC"
        )->fetchAll() ?: [];
    }

    public function createCategory(string $name): int
    {
        if (trim($name) === '') throw new \RuntimeException('Nome da categoria é obrigatório.');
        $pdo  = get_pdo();
        $sort = (int) $pdo->query("SELECT COALESCE(MAX(sort_order),0)+1 FROM faq_categories")->fetchColumn();
        $pdo->prepare(
            "INSERT INTO faq_categories (slug, name, sort_order) VALUES ('', ?, ?)"
        )->execute([$name, $sort]);
        $id = (int) $pdo->lastInsertId();
        $pdo->prepare("UPDATE faq_categories SET slug = ? WHERE id = ?")->execute(["faq_{$id}", $id]);
        return $id;
    }

    public function updateCategory(int $id, string $name): void
    {
        if (trim($name) === '') throw new \RuntimeException('Nome da categoria é obrigatório.');
        get_pdo()->prepare(
            "UPDATE faq_categories SET name=? WHERE id=?"
        )->execute([$name, $id]);
    }

    public function deleteCategory(int $id): void
    {
        get_pdo()->prepare("DELETE FROM faq_categories WHERE id = ?")->execute([$id]);
    }

    public function all(): array
    {
        return get_pdo()->query(
            "SELECT * FROM faqs ORDER BY category ASC, sort_order ASC, id ASC"
        )->fetchAll() ?: [];
    }

    public function active(): array
    {
        return get_pdo()->query(
            "SELECT * FROM faqs WHERE active = 1 ORDER BY category ASC, sort_order ASC, id ASC"
        )->fetchAll() ?: [];
    }

    public function count(): int
    {
        return (int) get_pdo()->query("SELECT COUNT(*) FROM faqs")->fetchColumn();
    }

    public function create(array $data): int
    {
        $this->validate($data);
        $pdo = get_pdo();
        $pdo->prepare(
            "INSERT INTO faqs (question, answer, category, sort_order, active) VALUES (?, ?, ?, ?, ?)"
        )->execute([
            $data['question'],
            $data['answer'],
            $data['category'] ?? 'other',
            (int)($data['sort_order'] ?? $this->count()),
            isset($data['active']) ? (int)$data['active'] : 1,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $this->validate($data);
        get_pdo()->prepare(
            "UPDATE faqs SET question=?, answer=?, category=?, sort_order=?, active=? WHERE id=?"
        )->execute([
            $data['question'],
            $data['answer'],
            $data['category'] ?? 'other',
            (int)($data['sort_order'] ?? 0),
            isset($data['active']) ? (int)$data['active'] : 1,
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        get_pdo()->prepare("DELETE FROM faqs WHERE id = ?")->execute([$id]);
    }

    public function toggle(int $id): void
    {
        get_pdo()->prepare("UPDATE faqs SET active = 1 - active WHERE id = ?")->execute([$id]);
    }

    private function validate(array $data): void
    {
        if (trim($data['question'] ?? '') === '') throw new \RuntimeException('Pergunta é obrigatória.');
        if (trim($data['answer']   ?? '') === '') throw new \RuntimeException('Resposta é obrigatória.');
    }
}

<?php

declare(strict_types=1);

namespace App\Repositories;

use Core\Database;

final class CategoryRepository
{
    public function __construct(
        private readonly Database $db,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allWithStats(): array
    {
        return $this->db->fetchAll(
            'SELECT c.id, c.parent_id, p.name_ar AS parent_name_ar, p.name_fr AS parent_name_fr,
                    c.name_ar, c.name_fr, c.sort_order, c.is_active,
                    COUNT(pr.id) AS products_count
             FROM categories c
             LEFT JOIN categories p ON p.id = c.parent_id AND p.deleted_at IS NULL
             LEFT JOIN products pr ON pr.category_id = c.id AND pr.deleted_at IS NULL
             WHERE c.deleted_at IS NULL
             GROUP BY c.id, c.parent_id, p.name_ar, p.name_fr, c.name_ar, c.name_fr, c.sort_order, c.is_active
             ORDER BY c.sort_order ASC, c.id ASC'
        );
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function allActive(): array
    {
        return $this->db->fetchAll(
            'SELECT id, parent_id, name_ar, name_fr, sort_order
             FROM categories
             WHERE is_active = 1 AND deleted_at IS NULL
             ORDER BY sort_order ASC, id ASC'
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findById(int $id): ?array
    {
        return $this->db->fetchOne(
            'SELECT id, parent_id, name_ar, name_fr, sort_order, is_active
             FROM categories
             WHERE id = :id AND deleted_at IS NULL
             LIMIT 1',
            ['id' => $id]
        );
    }

    /**
     * @param array{parent_id: ?int, name_ar: string, name_fr: string, sort_order: int} $data
     */
    public function create(array $data): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->execute(
            'INSERT INTO categories (parent_id, name_ar, name_fr, sort_order, is_active, created_at, updated_at)
             VALUES (:parent_id, :name_ar, :name_fr, :sort_order, 1, :created_at, :updated_at)',
            [
                'parent_id' => $data['parent_id'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'sort_order' => $data['sort_order'],
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        return (int) $this->db->lastInsertId();
    }

    /**
     * @param array{parent_id: ?int, name_ar: string, name_fr: string, sort_order: int} $data
     */
    public function update(int $id, array $data): void
    {
        $this->db->execute(
            'UPDATE categories
             SET parent_id = :parent_id, name_ar = :name_ar, name_fr = :name_fr, sort_order = :sort_order, updated_at = :updated_at
             WHERE id = :id',
            [
                'id' => $id,
                'parent_id' => $data['parent_id'],
                'name_ar' => $data['name_ar'],
                'name_fr' => $data['name_fr'],
                'sort_order' => $data['sort_order'],
                'updated_at' => gmdate('Y-m-d H:i:s'),
            ]
        );
    }

    public function setActive(int $id, bool $active): void
    {
        $this->db->execute(
            'UPDATE categories SET is_active = :active, updated_at = :updated_at WHERE id = :id',
            ['id' => $id, 'active' => $active ? 1 : 0, 'updated_at' => gmdate('Y-m-d H:i:s')]
        );
    }
}

<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Repository;

use EduEvent\Modules\Events\Model\Category;

interface CategoryRepositoryInterface
{
    /** @return list<Category> ordered by name */
    public function findAll(): array;

    public function findById(int $id): ?Category;

    /** Case-insensitive lookup (used for the unique-name rule). */
    public function findByName(string $name): ?Category;

    public function insert(string $name): Category;

    public function rename(int $id, string $name): void;

    public function delete(int $id): void;

    /** True when at least one event uses the category (then it cannot be deleted, FR-E6). */
    public function isUsed(int $id): bool;
}

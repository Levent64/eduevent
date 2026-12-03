<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Controller;

use EduEvent\Modules\Events\Auth\AuthGuardInterface;
use EduEvent\Modules\Events\Auth\AuthUser;
use EduEvent\Modules\Events\Exception\ConflictException;
use EduEvent\Modules\Events\Exception\NotFoundException;
use EduEvent\Modules\Events\Exception\ValidationException;
use EduEvent\Modules\Events\Http\Request;
use EduEvent\Modules\Events\Model\Category;
use EduEvent\Modules\Events\Repository\CategoryRepositoryInterface;

/**
 * Categories (FR-E6). Reading is public (Module 3 reuses it for its filter);
 * create / rename / delete are for administrators only.
 * The rules are simple, so there is no separate service class.
 */
final class CategoryController
{
    public const MAX_NAME = 80;

    public function __construct(
        private readonly CategoryRepositoryInterface $categories,
        private readonly AuthGuardInterface $authGuard,
    ) {
    }

    /** GET /api/categories – public; same shape as Module 3: [{id, name}] ordered by name */
    public function list(): array
    {
        return [200, array_map(static fn (Category $c): array => $c->toArray(), $this->categories->findAll())];
    }

    /** POST /api/categories */
    public function create(array $body): array
    {
        $this->authGuard->requireRole([AuthUser::ADMIN]);
        $name = $this->validName($body);
        if ($this->categories->findByName($name) !== null) {
            throw new ConflictException('A category with this name already exists.');
        }
        return [201, $this->categories->insert($name)->toArray()];
    }

    /** PUT /api/categories/{id} */
    public function rename(array $params, array $body): array
    {
        $this->authGuard->requireRole([AuthUser::ADMIN]);
        $id = Request::id($params, 'category id');
        if ($this->categories->findById($id) === null) {
            throw new NotFoundException('Category not found.');
        }
        $name = $this->validName($body);
        $existing = $this->categories->findByName($name);
        if ($existing !== null && $existing->id !== $id) {
            throw new ConflictException('A category with this name already exists.');
        }
        $this->categories->rename($id, $name);
        return [200, (new Category($id, $name))->toArray()];
    }

    /** DELETE /api/categories/{id} – only when no event uses it */
    public function delete(array $params): array
    {
        $this->authGuard->requireRole([AuthUser::ADMIN]);
        $id = Request::id($params, 'category id');
        if ($this->categories->findById($id) === null) {
            throw new NotFoundException('Category not found.');
        }
        if ($this->categories->isUsed($id)) {
            throw new ConflictException('The category is used by at least one event and cannot be deleted.');
        }
        $this->categories->delete($id);
        return [204, null];
    }

    private function validName(array $body): string
    {
        $name = $body['name'] ?? null;
        if (!is_string($name) || trim($name) === '') {
            throw new ValidationException(['name' => 'This field is required.']);
        }
        $name = trim($name);
        if (mb_strlen($name) > self::MAX_NAME) {
            throw new ValidationException(['name' => 'At most ' . self::MAX_NAME . ' characters.']);
        }
        return $name;
    }
}

<?php
declare(strict_types=1);

namespace EduEvent\Modules\Events\Model;

/** An event category. JSON shape {id, name} is the same one Module 3 uses for its filter. */
final class Category
{
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self((int) $row['id'], (string) $row['name']);
    }

    /** @return array{id: int, name: string} */
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name];
    }
}

<?php
declare(strict_types=1);

namespace EduEvent\Models;

final class User
{
    public function __construct(
        public readonly int $id,
        public readonly string $email,
        public readonly string $firstName,
        public readonly string $lastName,
        public readonly string $role,
        public readonly bool $active
    ) {
    }
}
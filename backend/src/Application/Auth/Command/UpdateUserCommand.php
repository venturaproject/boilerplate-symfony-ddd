<?php

declare(strict_types=1);

namespace App\Application\Auth\Command;

final readonly class UpdateUserCommand
{
    /**
     * @param array<string>|null $roleIds
     * @param array<string>|null $permissionIds
     */
    public function __construct(
        public string $id,
        public string $firstName = '',
        public string $lastName = '',
        public ?string $email = null,
        public ?string $password = null,
        public bool $active = true,
        public ?array $roleIds = null,
        public ?array $permissionIds = null,
    ) {
    }
}

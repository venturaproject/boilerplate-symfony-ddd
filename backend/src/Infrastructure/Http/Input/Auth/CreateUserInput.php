<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Auth;

final class CreateUserInput
{
    public string $email = '';
    public string $firstName = '';
    public string $lastName = '';

    /** @var array<string>|null */
    public ?array $roleIds = null;
}

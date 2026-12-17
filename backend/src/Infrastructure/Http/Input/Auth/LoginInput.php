<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Auth;

final class LoginInput
{
    public string $email = '';
    public string $password = '';
    public ?string $totpCode = null;
    public ?string $backupCode = null;
}

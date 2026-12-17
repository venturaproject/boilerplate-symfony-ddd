<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Auth;

final class UpdateProfileInput
{
    public string $firstName = '';
    public string $lastName = '';
    public ?string $preferredLanguage = null;
}

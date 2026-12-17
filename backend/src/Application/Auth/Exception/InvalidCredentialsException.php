<?php

declare(strict_types=1);

namespace App\Application\Auth\Exception;

use RuntimeException;

/**
 * Authentication failed without exposing which credential was invalid.
 * HTTP adapters map this application error to a 401 response.
 */
final class InvalidCredentialsException extends RuntimeException
{
}

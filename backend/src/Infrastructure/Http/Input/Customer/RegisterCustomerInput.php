<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Customer;

final class RegisterCustomerInput
{
    public string $name = '';
    public string $email = '';
    public ?string $addressStreet = null;
    public ?string $addressCity = null;
    public ?string $addressPostalCode = null;
    public ?string $addressCountry = null;
}

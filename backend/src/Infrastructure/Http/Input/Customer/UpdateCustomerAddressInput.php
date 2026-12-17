<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Customer;

final class UpdateCustomerAddressInput
{
    public string $street = '';
    public string $city = '';
    public string $postalCode = '';
    public string $country = '';
}

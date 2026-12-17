<?php

declare(strict_types=1);

namespace App\Application\Customer\Command;

final readonly class UpdateCustomerAddressCommand
{
    public function __construct(
        public int $id,
        public string $street = '',
        public string $city = '',
        public string $postalCode = '',
        public string $country = '',
    ) {
    }
}

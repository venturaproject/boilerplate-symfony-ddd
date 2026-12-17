<?php

declare(strict_types=1);

namespace App\Application\Product\Command;

final readonly class UpdateProductCommand
{
    public function __construct(
        public int $id,
        public ?string $name = null,
        public ?string $description = null,
        public ?int $priceAmountMinorUnits = null,
        public ?string $priceCurrency = null,
    ) {
    }
}

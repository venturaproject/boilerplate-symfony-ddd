<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Product;

final class UpdateProductInput
{
    public ?string $name = null;
    public ?string $description = null;
    public ?int $priceAmountMinorUnits = null;
    public ?string $priceCurrency = null;
}

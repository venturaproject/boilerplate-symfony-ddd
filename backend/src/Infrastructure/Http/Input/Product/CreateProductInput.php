<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Product;

final class CreateProductInput
{
    public string $sku = '';
    public string $name = '';
    public ?string $description = null;
    public int $priceAmountMinorUnits = 0;
    public string $priceCurrency = 'USD';
    public int $initialStock = 0;
}

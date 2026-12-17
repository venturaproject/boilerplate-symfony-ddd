<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Product;

final class AdjustStockInput
{
    public int $delta = 0;
    public string $reason = 'manual_adjustment';
}

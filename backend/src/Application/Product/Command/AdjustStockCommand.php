<?php

declare(strict_types=1);

namespace App\Application\Product\Command;

final readonly class AdjustStockCommand
{
    public function __construct(
        public int $id,
        public int $delta = 0,
        public string $reason = 'manual_adjustment',
    ) {
    }
}

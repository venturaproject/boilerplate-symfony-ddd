<?php

declare(strict_types=1);

namespace App\Application\Product\Command;

use App\Application\Product\DTO\ProductResponse;
use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Domain\Product\Exception\ProductNotFoundException;
use App\Domain\Product\Repository\ProductRepositoryInterface;
use InvalidArgumentException;

final class AdjustStockHandler
{
    public function __construct(
        private readonly ProductRepositoryInterface $products,
        private readonly TransactionManagerInterface $transactions,
    ) {
    }

    public function handle(AdjustStockCommand $cmd): ProductResponse
    {
        if (0 === $cmd->delta) {
            throw new InvalidArgumentException('Stock adjustment delta cannot be zero');
        }

        return $this->transactions->run(function () use ($cmd): ProductResponse {
            $product = $this->products->findByIdForUpdate($cmd->id);
            if (null === $product) {
                throw new ProductNotFoundException();
            }

            $product->adjustStock($cmd->delta, $cmd->reason);
            $this->products->save($product);

            return ProductResponse::from($product);
        });
    }
}

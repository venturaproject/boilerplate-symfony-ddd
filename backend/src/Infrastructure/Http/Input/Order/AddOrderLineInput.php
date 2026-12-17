<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Input\Order;

final class AddOrderLineInput
{
    public ?int $orderId = null;
    public ?int $customerId = null;
    public int $productId = 0;
    public int $quantity = 1;
}

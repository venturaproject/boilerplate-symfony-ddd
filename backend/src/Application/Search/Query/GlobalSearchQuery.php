<?php

declare(strict_types=1);

namespace App\Application\Search\Query;

final readonly class GlobalSearchQuery
{
    public function __construct(public string $term)
    {
    }
}

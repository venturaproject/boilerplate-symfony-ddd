<?php

declare(strict_types=1);

namespace App\Application\Search\Query;

use App\Application\Search\DTO\GlobalSearchResponse;

final class GlobalSearchHandler
{
    public function __construct(private readonly GlobalSearchReadModelInterface $search)
    {
    }

    public function handle(GlobalSearchQuery $query): GlobalSearchResponse
    {
        return '' === trim($query->term) ? new GlobalSearchResponse() : $this->search->search($query->term);
    }
}

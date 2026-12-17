<?php

declare(strict_types=1);

namespace App\Application\Search\Query;

use App\Application\Search\DTO\GlobalSearchResponse;

interface GlobalSearchReadModelInterface
{
    public function search(string $term): GlobalSearchResponse;
}

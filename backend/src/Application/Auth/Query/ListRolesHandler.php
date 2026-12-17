<?php

declare(strict_types=1);

namespace App\Application\Auth\Query;

use App\Application\Auth\DTO\RoleResponse;
use App\Application\Shared\DTO\PagedResponse;
use App\Domain\Auth\Repository\RoleRepositoryInterface;

final class ListRolesHandler
{
    public function __construct(private readonly RoleRepositoryInterface $roles)
    {
    }

    /** @return PagedResponse<RoleResponse> */
    public function handle(ListRolesQuery $query): PagedResponse
    {
        $items = $this->roles->findPaginated($query->page, $query->size);
        $total = $this->roles->countAll();

        return PagedResponse::of($items, $query->page, $query->size, $total, RoleResponse::from(...));
    }
}

<?php

declare(strict_types=1);

namespace App\Application\Auth\Query;

use App\Application\Auth\DTO\PermissionResponse;
use App\Application\Shared\DTO\PagedResponse;
use App\Domain\Auth\Repository\PermissionRepositoryInterface;

final class ListPermissionsHandler
{
    public function __construct(private readonly PermissionRepositoryInterface $permissions)
    {
    }

    /** @return PagedResponse<PermissionResponse> */
    public function handle(ListPermissionsQuery $query): PagedResponse
    {
        $items = $this->permissions->findPaginated($query->page, $query->size);
        $total = $this->permissions->countAll();

        return PagedResponse::of($items, $query->page, $query->size, $total, PermissionResponse::from(...));
    }
}

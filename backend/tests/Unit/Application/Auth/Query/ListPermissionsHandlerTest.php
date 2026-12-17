<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Auth\Query;

use App\Application\Auth\Query\ListPermissionsHandler;
use App\Application\Auth\Query\ListPermissionsQuery;
use App\Domain\Auth\Entity\Permission;
use App\Domain\Auth\Repository\PermissionRepositoryInterface;
use App\Tests\Support\EntityIdSetter;
use PHPUnit\Framework\TestCase;

final class ListPermissionsHandlerTest extends TestCase
{
    use EntityIdSetter;

    public function testReturnsPagedPermissions(): void
    {
        $permission = new Permission();
        $permission->setName('orders.view');
        self::setId($permission, 'perm-1');

        $permissions = $this->createStub(PermissionRepositoryInterface::class);
        $permissions->method('findPaginated')->willReturn([$permission]);
        $permissions->method('countAll')->willReturn(1);

        $handler = new ListPermissionsHandler($permissions);

        $response = $handler->handle(new ListPermissionsQuery(1, 20));

        self::assertSame(1, $response->page);
        self::assertSame(20, $response->size);
        self::assertSame(1, $response->totalElements);
        self::assertSame(1, $response->totalPages);
        self::assertCount(1, $response->data);
        self::assertSame('orders.view', $response->data[0]->name);
    }

    public function testReturnsEmptyDataWhenNoPermissions(): void
    {
        $permissions = $this->createStub(PermissionRepositoryInterface::class);
        $permissions->method('findPaginated')->willReturn([]);
        $permissions->method('countAll')->willReturn(0);

        $handler = new ListPermissionsHandler($permissions);

        self::assertSame([], $handler->handle(new ListPermissionsQuery(1, 20))->data);
    }
}

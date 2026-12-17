<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Auth\Query;

use App\Application\Auth\Query\ListRolesHandler;
use App\Application\Auth\Query\ListRolesQuery;
use App\Domain\Auth\Entity\Role;
use App\Domain\Auth\Repository\RoleRepositoryInterface;
use App\Tests\Support\EntityIdSetter;
use PHPUnit\Framework\TestCase;

final class ListRolesHandlerTest extends TestCase
{
    use EntityIdSetter;

    public function testReturnsPagedRoles(): void
    {
        $role = new Role();
        $role->setName('editor');
        self::setId($role, 'role-1');

        $roles = $this->createStub(RoleRepositoryInterface::class);
        $roles->method('findPaginated')->willReturn([$role]);
        $roles->method('countAll')->willReturn(1);

        $handler = new ListRolesHandler($roles);

        $response = $handler->handle(new ListRolesQuery(1, 20));

        self::assertSame(1, $response->page);
        self::assertSame(20, $response->size);
        self::assertSame(1, $response->totalElements);
        self::assertSame(1, $response->totalPages);
        self::assertCount(1, $response->data);
        self::assertSame('editor', $response->data[0]->name);
    }

    public function testComputesTotalPagesFromTotalAndSize(): void
    {
        $roles = $this->createStub(RoleRepositoryInterface::class);
        $roles->method('findPaginated')->willReturn([]);
        $roles->method('countAll')->willReturn(45);

        $handler = new ListRolesHandler($roles);

        $response = $handler->handle(new ListRolesQuery(2, 20));

        self::assertSame(3, $response->totalPages);
    }
}

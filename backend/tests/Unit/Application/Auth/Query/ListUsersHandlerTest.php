<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Auth\Query;

use App\Application\Auth\Query\ListUsersHandler;
use App\Application\Auth\Query\ListUsersQuery;
use App\Domain\Auth\Entity\User;
use App\Domain\Auth\Repository\UserRepositoryInterface;
use App\Tests\Support\EntityIdSetter;
use PHPUnit\Framework\TestCase;

final class ListUsersHandlerTest extends TestCase
{
    use EntityIdSetter;

    public function testReturnsPagedUsers(): void
    {
        $user = new User();
        $user->setEmail('me@example.com');
        $user->setPasswordHash('hash');
        $user->setFirstName('Ada');
        $user->setLastName('Lovelace');
        self::setId($user, 'user-1');

        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findPaginated')->willReturn([$user]);
        $users->method('countAll')->willReturn(1);

        $handler = new ListUsersHandler($users);

        $response = $handler->handle(new ListUsersQuery(1, 20));

        self::assertSame(1, $response->page);
        self::assertSame(20, $response->size);
        self::assertSame(1, $response->totalElements);
        self::assertSame(1, $response->totalPages);
        self::assertCount(1, $response->data);
        self::assertSame('me@example.com', $response->data[0]->email);
    }

    public function testComputesTotalPagesFromTotalAndSize(): void
    {
        $users = $this->createStub(UserRepositoryInterface::class);
        $users->method('findPaginated')->willReturn([]);
        $users->method('countAll')->willReturn(45);

        $handler = new ListUsersHandler($users);

        $response = $handler->handle(new ListUsersQuery(2, 20));

        self::assertSame(3, $response->totalPages);
    }
}

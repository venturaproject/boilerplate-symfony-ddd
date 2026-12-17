<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Doctrine\Search;

use App\Application\Search\DTO\GlobalSearchResponse;
use App\Application\Search\Query\GlobalSearchReadModelInterface;
use App\Domain\Auth\Entity\Permission;
use App\Domain\Auth\Entity\Role;
use App\Domain\Auth\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

final class DoctrineGlobalSearchReadModel implements GlobalSearchReadModelInterface
{
    public function __construct(private readonly EntityManagerInterface $entityManager)
    {
    }

    public function search(string $term): GlobalSearchResponse
    {
        $like = '%'.mb_strtolower(trim($term)).'%';
        $users = $this->entityManager->getRepository(User::class)->createQueryBuilder('u')
            ->where('LOWER(u.firstName) LIKE :term OR LOWER(u.lastName) LIKE :term OR LOWER(u.email) LIKE :term')
            ->setParameter('term', $like)->setMaxResults(8)->getQuery()->getResult();
        $roles = $this->entityManager->getRepository(Role::class)->createQueryBuilder('r')
            ->where('LOWER(r.name) LIKE :term')->setParameter('term', $like)->setMaxResults(8)->getQuery()->getResult();
        $permissions = $this->entityManager->getRepository(Permission::class)->createQueryBuilder('p')
            ->where('LOWER(p.name) LIKE :term')->setParameter('term', $like)->setMaxResults(8)->getQuery()->getResult();

        return new GlobalSearchResponse(
            users: array_map(static fn (User $user): array => ['id' => $user->requireId(), 'name' => trim($user->getFirstName().' '.$user->getLastName()), 'email' => $user->getEmail()], $users),
            roles: array_map(static fn (Role $role): array => ['id' => $role->requireId(), 'name' => $role->getName()], $roles),
            permissions: array_map(static fn (Permission $permission): array => ['id' => $permission->requireId(), 'name' => $permission->getName(), 'guard_name' => 'api'], $permissions),
        );
    }
}

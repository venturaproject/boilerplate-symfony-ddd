<?php

declare(strict_types=1);

namespace App\Application\Search\DTO;

final readonly class GlobalSearchResponse
{
    /**
     * @param list<array{id: string, name: string, email: string}>      $users
     * @param list<array{id: string, name: string}>                     $roles
     * @param list<array{id: string, name: string, guard_name: string}> $permissions
     * @param list<array<string, mixed>>                                $categories
     * @param list<array<string, mixed>>                                $tags
     */
    public function __construct(
        public array $users = [],
        public array $roles = [],
        public array $permissions = [],
        public array $categories = [],
        public array $tags = [],
    ) {
    }
}

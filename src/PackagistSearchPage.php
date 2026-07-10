<?php

declare(strict_types=1);

namespace Devkit\ComposerCommands;

final readonly class PackagistSearchPage
{
    /**
     * @param list<array{name: string, description: string, url: string, installs: int, stars: int}> $results
     */
    public function __construct(
        public array $results,
        public int $page,
        public int $perPage,
        public ?int $total,
        public bool $hasNextPage,
    ) {
    }

    public function hasPreviousPage(): bool
    {
        return $this->page > 1;
    }

    public function totalPages(): int
    {
        $minimum = $this->hasNextPage ? $this->page + 1 : $this->page;

        if ($this->total === null) {
            return max(1, $minimum);
        }

        return max($minimum, max(1, (int) ceil($this->total / $this->perPage)));
    }
}

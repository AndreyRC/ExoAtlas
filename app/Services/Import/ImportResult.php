<?php

namespace App\Services\Import;

/**
 * Outcome of one import run.
 */
final readonly class ImportResult
{
    /**
     * @param  list<array{row: int, planet: string|null, reason: string}>  $skipped
     */
    public function __construct(
        public int $rowsRead,
        public int $systems,
        public int $stars,
        public int $planets,
        public int $planetsCreated,
        public array $skipped,
    ) {}

    public function planetsUpdated(): int
    {
        return $this->planets - $this->planetsCreated;
    }
}

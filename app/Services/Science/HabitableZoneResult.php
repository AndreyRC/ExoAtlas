<?php

namespace App\Services\Science;

use App\Enums\HabitableZoneStatus;

final readonly class HabitableZoneResult
{
    public function __construct(
        public HabitableZoneStatus $status,
        public bool $isEstimate,
    ) {}
}

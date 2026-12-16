<?php

namespace App\Services\Science;

use App\Enums\PlanetClass;
use App\Enums\PlanetClassBasis;

final readonly class PlanetClassification
{
    public function __construct(
        public PlanetClass $class,
        public PlanetClassBasis $basis,
        public bool $isEstimate,
    ) {}
}

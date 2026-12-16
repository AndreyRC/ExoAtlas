<?php

namespace App\Services\Science;

/**
 * Habitable zone boundaries of a star, in AU.
 */
final readonly class HabitableZone
{
    public function __construct(
        public float $optimisticInnerAu,
        public float $conservativeInnerAu,
        public float $conservativeOuterAu,
        public float $optimisticOuterAu,
        /** True when the star is slightly outside the model range. */
        public bool $isEstimate = false,
    ) {}

    /**
     * @return array{optimistic_inner_au: float, conservative_inner_au: float, conservative_outer_au: float, optimistic_outer_au: float, is_estimate: bool}
     */
    public function toArray(): array
    {
        return [
            'optimistic_inner_au' => $this->optimisticInnerAu,
            'conservative_inner_au' => $this->conservativeInnerAu,
            'conservative_outer_au' => $this->conservativeOuterAu,
            'optimistic_outer_au' => $this->optimisticOuterAu,
            'is_estimate' => $this->isEstimate,
        ];
    }
}

<?php

namespace Tests\Unit\Enums;

use App\Enums\MassKind;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class MassKindTest extends TestCase
{
    /**
     * Every pl_bmassprov value found in the NASA archive (2026-12-16).
     *
     * @return array<string, array{string, MassKind}>
     */
    public static function nasaProvenances(): array
    {
        return [
            'measured mass' => ['Mass', MassKind::Mass],
            'minimum mass' => ['Msini', MassKind::MinimumMass],
            'mass from minimum mass' => ['Msin(i)/sin(i)', MassKind::MassFromMinimumMass],
            'mass-radius relationship' => ['M-R relationship', MassKind::CalculatedFromRadius],
        ];
    }

    #[DataProvider('nasaProvenances')]
    public function test_it_maps_known_nasa_provenances(string $provenance, MassKind $expected): void
    {
        $this->assertSame($expected, MassKind::fromNasaProvenance($provenance));
    }

    public function test_unknown_provenances_are_not_guessed(): void
    {
        $this->assertNull(MassKind::fromNasaProvenance('Something new'));
        $this->assertNull(MassKind::fromNasaProvenance(''));
        $this->assertNull(MassKind::fromNasaProvenance('mass'));
    }

    public function test_only_masses_calculated_from_the_radius_are_estimates(): void
    {
        $this->assertTrue(MassKind::CalculatedFromRadius->isEstimate());
        $this->assertFalse(MassKind::Mass->isEstimate());
        $this->assertFalse(MassKind::MinimumMass->isEstimate());
        $this->assertFalse(MassKind::MassFromMinimumMass->isEstimate());
    }
}

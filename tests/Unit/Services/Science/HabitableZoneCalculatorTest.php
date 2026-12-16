<?php

namespace Tests\Unit\Services\Science;

use App\Enums\HabitableZoneStatus;
use App\Services\Science\HabitableZoneCalculator;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HabitableZoneCalculatorTest extends TestCase
{
    public function test_the_suns_habitable_zone_matches_kopparapu_2014(): void
    {
        $zone = (new HabitableZoneCalculator)->forStar(5780.0, 0.0);

        $this->assertEqualsWithDelta(0.75, $zone->optimisticInnerAu, 0.005);
        $this->assertEqualsWithDelta(0.95, $zone->conservativeInnerAu, 0.005);
        $this->assertEqualsWithDelta(1.676, $zone->conservativeOuterAu, 0.005);
        $this->assertEqualsWithDelta(1.768, $zone->optimisticOuterAu, 0.005);
        $this->assertFalse($zone->isEstimate);
    }

    public function test_the_zone_scales_with_the_square_root_of_luminosity(): void
    {
        $zone = (new HabitableZoneCalculator)->forStar(5780.0, 2.0);

        $this->assertEqualsWithDelta(9.50, $zone->conservativeInnerAu, 0.05);
    }

    public function test_a_cooler_star_has_a_closer_habitable_zone(): void
    {
        $calculator = new HabitableZoneCalculator;
        $limits = $calculator->fluxLimits(3000.0);

        // Red dwarfs: water clouds form at lower flux, so the limits drop.
        $this->assertLessThan(1.107, $limits['runaway_greenhouse']);
        $this->assertLessThan(0.356, $limits['maximum_greenhouse']);
    }

    public function test_trappist_1_is_extrapolated_and_marked_as_an_estimate(): void
    {
        $zone = (new HabitableZoneCalculator)->forStar(2566.0, -3.25727);

        $this->assertTrue($zone->isEstimate);
        // TRAPPIST-1 e (0.029 AU) lies inside the conservative zone.
        $this->assertLessThan(0.02925, $zone->conservativeInnerAu);
        $this->assertGreaterThan(0.02925, $zone->conservativeOuterAu);
    }

    /**
     * @return array<string, array{?float, ?float}>
     */
    public static function starsOutsideTheModel(): array
    {
        return [
            'no temperature' => [null, 0.0],
            'too cool' => [2400.0, -3.0],
            'too hot' => [7300.0, 1.0],
            'no luminosity' => [5780.0, null],
        ];
    }

    #[DataProvider('starsOutsideTheModel')]
    public function test_no_zone_outside_the_model_or_without_data(?float $temperature, ?float $luminosity): void
    {
        $this->assertNull((new HabitableZoneCalculator)->forStar($temperature, $luminosity));
    }

    /**
     * @return array<string, array{float, HabitableZoneStatus}>
     */
    public static function fluxes(): array
    {
        return [
            'Mercury' => [6.67, HabitableZoneStatus::TooHot],
            'Venus' => [1.91, HabitableZoneStatus::TooHot],
            'between recent Venus and runaway greenhouse' => [1.5, HabitableZoneStatus::Optimistic],
            'Earth' => [1.0, HabitableZoneStatus::Conservative],
            'Mars' => [0.43, HabitableZoneStatus::Conservative],
            'between maximum greenhouse and early Mars' => [0.34, HabitableZoneStatus::Optimistic],
            'Jupiter' => [0.037, HabitableZoneStatus::TooCold],
        ];
    }

    #[DataProvider('fluxes')]
    public function test_planet_status_from_its_flux(float $flux, HabitableZoneStatus $expected): void
    {
        $result = (new HabitableZoneCalculator)->status($flux, 5780.0);

        $this->assertSame($expected, $result->status);
        $this->assertFalse($result->isEstimate);
    }

    public function test_the_flux_falls_back_to_luminosity_and_distance(): void
    {
        $result = (new HabitableZoneCalculator)->status(null, 5780.0, 1.0, 0.0);

        $this->assertSame(HabitableZoneStatus::Conservative, $result->status);
        $this->assertTrue($result->isEstimate);
    }

    public function test_no_status_without_enough_data(): void
    {
        $calculator = new HabitableZoneCalculator;

        $this->assertNull($calculator->status(null, 5780.0));
        $this->assertNull($calculator->status(1.0, null));
        $this->assertNull($calculator->status(1.0, 10000.0));
        $this->assertNull($calculator->status(null, 5780.0, 1.0, null));
    }
}

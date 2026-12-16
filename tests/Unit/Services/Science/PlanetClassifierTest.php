<?php

namespace Tests\Unit\Services\Science;

use App\Enums\MassKind;
use App\Enums\PlanetClass;
use App\Enums\PlanetClassBasis;
use App\Enums\TemperatureBand;
use App\Services\Science\PlanetClassifier;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class PlanetClassifierTest extends TestCase
{
    /**
     * @return array<string, array{float, PlanetClass}>
     */
    public static function radii(): array
    {
        return [
            'Earth' => [1.0, PlanetClass::Rocky],
            'just below 1.6' => [1.599, PlanetClass::Rocky],
            '1.6 is a sub-Neptune' => [1.6, PlanetClass::SubNeptune],
            '3.5 is Neptune-like' => [3.5, PlanetClass::NeptuneLike],
            'Neptune' => [3.88, PlanetClass::NeptuneLike],
            '6 is a gas giant' => [6.0, PlanetClass::GasGiant],
            'Saturn' => [9.45, PlanetClass::GasGiant],
            'Jupiter' => [11.2, PlanetClass::GasGiant],
        ];
    }

    #[DataProvider('radii')]
    public function test_the_class_comes_from_the_radius(float $radius, PlanetClass $expected): void
    {
        $result = (new PlanetClassifier)->classify($radius, 0, false, 5000.0, MassKind::Mass, 0);

        $this->assertSame($expected, $result->class);
        $this->assertSame(PlanetClassBasis::Radius, $result->basis);
        $this->assertFalse($result->isEstimate);
    }

    /**
     * @return array<string, array{float, PlanetClass}>
     */
    public static function masses(): array
    {
        return [
            'Earth' => [1.0, PlanetClass::Rocky],
            '2 is a sub-Neptune' => [2.0, PlanetClass::SubNeptune],
            '10 is Neptune-like' => [10.0, PlanetClass::NeptuneLike],
            'Neptune' => [17.1, PlanetClass::NeptuneLike],
            '50 is a gas giant' => [50.0, PlanetClass::GasGiant],
            'Saturn' => [95.2, PlanetClass::GasGiant],
        ];
    }

    #[DataProvider('masses')]
    public function test_without_a_radius_the_class_comes_from_the_mass(float $mass, PlanetClass $expected): void
    {
        $result = (new PlanetClassifier)->classify(null, null, false, $mass, MassKind::Mass, 0);

        $this->assertSame($expected, $result->class);
        $this->assertSame(PlanetClassBasis::Mass, $result->basis);
    }

    public function test_a_calculated_radius_gives_an_estimate(): void
    {
        $result = (new PlanetClassifier)->classify(14.1, 0, true, 193.9, MassKind::Mass, 0);

        $this->assertSame(PlanetClass::GasGiant, $result->class);
        $this->assertTrue($result->isEstimate);
    }

    public function test_a_radius_limit_is_not_used(): void
    {
        $result = (new PlanetClassifier)->classify(1.0, 1, false, 300.0, MassKind::Mass, 0);

        $this->assertSame(PlanetClass::GasGiant, $result->class);
        $this->assertSame(PlanetClassBasis::Mass, $result->basis);
    }

    public function test_a_minimum_mass_is_a_lower_bound(): void
    {
        $result = (new PlanetClassifier)->classify(null, null, false, 1.07, MassKind::MinimumMass, 0);

        $this->assertSame(PlanetClass::Rocky, $result->class);
        $this->assertSame(PlanetClassBasis::MinimumMass, $result->basis);
    }

    public function test_a_mass_lower_limit_is_a_lower_bound(): void
    {
        $result = (new PlanetClassifier)->classify(null, null, false, 16.17, MassKind::Mass, -1);

        $this->assertSame(PlanetClass::NeptuneLike, $result->class);
        $this->assertSame(PlanetClassBasis::MinimumMass, $result->basis);
    }

    public function test_a_mass_derived_from_a_minimum_mass_counts_as_a_mass(): void
    {
        $result = (new PlanetClassifier)->classify(null, null, false, 300.0, MassKind::MassFromMinimumMass, 0);

        $this->assertSame(PlanetClassBasis::Mass, $result->basis);
    }

    /**
     * @return array<string, array{?float, ?int, ?float, ?MassKind, ?int}>
     */
    public static function insufficientData(): array
    {
        return [
            'nothing' => [null, null, null, null, null],
            'radius limit and no mass' => [2.0, -1, null, null, null],
            'mass calculated from the radius' => [null, null, 5.0, MassKind::CalculatedFromRadius, 0],
            'mass upper limit' => [null, null, 5.0, MassKind::Mass, 1],
            'mass without kind' => [null, null, 5.0, null, 0],
        ];
    }

    #[DataProvider('insufficientData')]
    public function test_insufficient_data_gives_no_class(?float $radius, ?int $radiusLimit, ?float $mass, ?MassKind $kind, ?int $massLimit): void
    {
        $this->assertNull((new PlanetClassifier)->classify($radius, $radiusLimit, false, $mass, $kind, $massLimit));
    }

    /**
     * @return array<string, array{float, TemperatureBand}>
     */
    public static function temperatures(): array
    {
        return [
            'cold' => [50.0, TemperatureBand::Icy],
            'just below 200' => [199.9, TemperatureBand::Icy],
            '200 is temperate' => [200.0, TemperatureBand::Temperate],
            'Earth' => [255.0, TemperatureBand::Temperate],
            '320 is warm' => [320.0, TemperatureBand::Warm],
            '600 is hot' => [600.0, TemperatureBand::Hot],
            '51 Peg b' => [1328.9, TemperatureBand::Hot],
            '2000 is ultra-hot' => [2000.0, TemperatureBand::UltraHot],
        ];
    }

    #[DataProvider('temperatures')]
    public function test_temperature_bands(float $kelvin, TemperatureBand $expected): void
    {
        $this->assertSame($expected, (new PlanetClassifier)->temperatureBand($kelvin));
    }

    public function test_a_missing_temperature_gives_no_band(): void
    {
        $this->assertNull((new PlanetClassifier)->temperatureBand(null));
    }
}

<?php

namespace Tests\Feature\Models;

use App\Models\PlanetarySystem;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PlanetarySystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_persists_a_system_with_typed_attributes(): void
    {
        $system = PlanetarySystem::factory()->create([
            'name' => 'TRAPPIST-1',
            'distance_pc' => 12.42988881,
            'right_ascension_deg' => 346.6263919,
            'declination_deg' => -5.0434618,
            'star_count' => 1,
            'planet_count' => 7,
        ]);

        $fresh = $system->fresh();

        $this->assertSame('TRAPPIST-1', $fresh->name);
        $this->assertSame(12.42988881, $fresh->distance_pc);
        $this->assertSame(346.6263919, $fresh->right_ascension_deg);
        $this->assertSame(-5.0434618, $fresh->declination_deg);
        $this->assertSame(1, $fresh->star_count);
        $this->assertSame(7, $fresh->planet_count);
        $this->assertInstanceOf(Carbon::class, $fresh->last_synced_at);
    }

    public function test_measurements_are_nullable(): void
    {
        $system = PlanetarySystem::factory()->withoutMeasurements()->create();

        $fresh = $system->fresh();

        $this->assertNull($fresh->distance_pc);
        $this->assertNull($fresh->right_ascension_deg);
        $this->assertNull($fresh->declination_deg);
        $this->assertNull($fresh->star_count);
        $this->assertNull($fresh->planet_count);
    }

    public function test_the_name_is_unique(): void
    {
        PlanetarySystem::factory()->create(['name' => '51 Peg']);

        $this->expectException(UniqueConstraintViolationException::class);

        PlanetarySystem::factory()->create(['name' => '51 Peg']);
    }

    public function test_values_spanning_many_orders_of_magnitude_are_stored_exactly(): void
    {
        $system = PlanetarySystem::factory()->create(['distance_pc' => 8500.0]);
        $nearby = PlanetarySystem::factory()->create(['distance_pc' => 1.30119]);

        $this->assertSame(8500.0, $system->fresh()->distance_pc);
        $this->assertSame(1.30119, $nearby->fresh()->distance_pc);
    }
}

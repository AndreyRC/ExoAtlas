<?php

namespace Tests\Unit\Services\Science;

use App\Services\Science\StarColour;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StarColourTest extends TestCase
{
    /**
     * Reference: black-body colours for the CIE 1931 2° observer in sRGB (D65),
     * approximately as in M. Charity, "Blackbody color datafile" (vendian.org).
     *
     * @return array<string, array{float, array{int, int, int}}>
     */
    public static function references(): array
    {
        return [
            '3000 K' => [3000.0, [255, 180, 107]],
            '5800 K' => [5800.0, [255, 240, 233]],
            '10000 K' => [10000.0, [202, 216, 255]],
        ];
    }

    /**
     * @param  array{int, int, int}  $expected
     */
    #[DataProvider('references')]
    public function test_it_matches_reference_black_body_colours(float $temperature, array $expected): void
    {
        $rgb = (new StarColour)->rgb($temperature);

        foreach ($expected as $channel => $value) {
            $this->assertEqualsWithDelta($value, $rgb[$channel], 8, "channel {$channel} at {$temperature} K");
        }
    }

    public function test_cool_stars_are_orange_and_hot_stars_are_blue(): void
    {
        [$r, $g, $b] = (new StarColour)->rgb(2566.0);
        $this->assertSame(255, $r);
        $this->assertGreaterThan($b, $g);

        [$r, $g, $b] = (new StarColour)->rgb(20000.0);
        $this->assertSame(255, $b);
        $this->assertLessThan($b, $r);
    }

    public function test_stars_never_look_green(): void
    {
        $colour = new StarColour;

        for ($temperature = 1000; $temperature <= 40000; $temperature += 250) {
            [$r, $g, $b] = $colour->rgb($temperature);
            $this->assertTrue($g < max($r, $b) || ($r === 255 && $b === 255), "green at {$temperature} K");
        }
    }

    public function test_hex_output_and_missing_temperature(): void
    {
        $colour = new StarColour;

        $this->assertMatchesRegularExpression('/^#[0-9a-f]{6}$/', $colour->hex(5772.0));
        $this->assertNull($colour->hex(null));
        $this->assertSame($colour->hex(40000.0), $colour->hex(57000.0));
    }
}

<?php

namespace Tests\Unit\Services\Catalog;

use App\Services\Catalog\StarNameNormalizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class StarNameNormalizerTest extends TestCase
{
    /**
     * @return array<string, array{string, string}>
     */
    public static function translations(): array
    {
        return [
            'Bayer name with genitive' => ['Tau Ceti', 'tau Cet'],
            'lower case with planet letter' => ['tau ceti f', 'tau Cet f'],
            'Greek letter spelled out' => ['Epsilon Eridani b', 'eps Eri b'],
            'Flamsteed number' => ['51 Pegasi b', '51 Peg b'],
            'two-word constellation' => ['47 Ursae Majoris', '47 UMa'],
            'numbered Greek letter' => ['Gamma 1 Leonis', 'gam1 Leo'],
            'accented constellation' => ['Tau Boötis', 'tau Boo'],
            'catalogue without a space' => ['HD10700', 'HD 10700'],
            'Gliese spelled out' => ['Gliese 581 g', 'GJ 581 g'],
            'extra spaces' => ['  Proxima   Centauri ', 'Proxima Cen'],
        ];
    }

    #[DataProvider('translations')]
    public function test_it_translates_to_archive_names(string $query, string $expected): void
    {
        $this->assertContains($expected, (new StarNameNormalizer)->variants($query));
    }

    /**
     * @return array<string, array{string, string}>
     */
    public static function properNames(): array
    {
        return [
            'Aldebaran' => ['Aldebaran', 'alf Tau'],
            'Helvetios' => ['helvetios', '51 Peg'],
            "Barnard's Star" => ["Barnard's Star", "Barnard's star"],
        ];
    }

    #[DataProvider('properNames')]
    public function test_it_knows_proper_names_of_hosts(string $query, string $expected): void
    {
        $this->assertContains($expected, (new StarNameNormalizer)->variants($query));
    }

    public function test_the_original_query_is_always_kept_first(): void
    {
        $this->assertSame(['Tau Ceti', 'tau Cet'], (new StarNameNormalizer)->variants('Tau Ceti'));
    }

    public function test_names_that_need_no_translation_have_one_variant(): void
    {
        $this->assertSame(['TRAPPIST-1'], (new StarNameNormalizer)->variants('TRAPPIST-1'));
        $this->assertSame(['Kepler-22 b'], (new StarNameNormalizer)->variants('Kepler-22 b'));
    }

    public function test_words_inside_other_words_are_not_translated(): void
    {
        // "Leo" in "Leonard" and "eta" in "Beta" must stay as they are.
        $this->assertSame(['Leonardo'], (new StarNameNormalizer)->variants('Leonardo'));
        $this->assertContains('bet Pic', (new StarNameNormalizer)->variants('Beta Pictoris'));
    }

    public function test_it_corrects_misspelled_constellation_words(): void
    {
        $normalizer = new StarNameNormalizer;

        $this->assertSame('proxima Cen', $normalizer->corrected('proxima centaury'));
        $this->assertSame('51 Peg', $normalizer->corrected('51 pegasy'));
        // Short words are left alone: too many would match by accident.
        $this->assertSame('tau cet', $normalizer->corrected('tau cet'));
    }
}

<?php

namespace App\Services\Catalog;

/**
 * Translates how people write star names into the NASA archive's short
 * forms, so "Tau Ceti" finds "tau Cet" and "Epsilon Eridani" finds
 * "eps Eri". The search uses the original text as well, so a translation
 * can only add matches, never remove them.
 */
final class StarNameNormalizer
{
    /**
     * Greek letters as the archive abbreviates them (SIMBAD style).
     *
     * @var array<string, string>
     */
    private const GREEK = [
        'alpha' => 'alf', 'beta' => 'bet', 'gamma' => 'gam', 'delta' => 'del', 'epsilon' => 'eps',
        'zeta' => 'zet', 'eta' => 'eta', 'theta' => 'tet', 'iota' => 'iot', 'kappa' => 'kap',
        'lambda' => 'lam', 'mu' => 'mu', 'nu' => 'nu', 'xi' => 'xi', 'omicron' => 'omi', 'pi' => 'pi',
        'rho' => 'rho', 'sigma' => 'sig', 'tau' => 'tau', 'upsilon' => 'ups', 'phi' => 'phi',
        'chi' => 'chi', 'psi' => 'psi', 'omega' => 'ome',
    ];

    /**
     * The 88 IAU constellations: abbreviation => [nominative, genitive].
     *
     * @var array<string, array{string, string}>
     */
    private const CONSTELLATIONS = [
        'And' => ['Andromeda', 'Andromedae'], 'Ant' => ['Antlia', 'Antliae'], 'Aps' => ['Apus', 'Apodis'],
        'Aqr' => ['Aquarius', 'Aquarii'], 'Aql' => ['Aquila', 'Aquilae'], 'Ara' => ['Ara', 'Arae'],
        'Ari' => ['Aries', 'Arietis'], 'Aur' => ['Auriga', 'Aurigae'], 'Boo' => ['Bootes', 'Bootis'],
        'Cae' => ['Caelum', 'Caeli'], 'Cam' => ['Camelopardalis', 'Camelopardalis'], 'Cnc' => ['Cancer', 'Cancri'],
        'CVn' => ['Canes Venatici', 'Canum Venaticorum'], 'CMa' => ['Canis Major', 'Canis Majoris'],
        'CMi' => ['Canis Minor', 'Canis Minoris'], 'Cap' => ['Capricornus', 'Capricorni'],
        'Car' => ['Carina', 'Carinae'], 'Cas' => ['Cassiopeia', 'Cassiopeiae'], 'Cen' => ['Centaurus', 'Centauri'],
        'Cep' => ['Cepheus', 'Cephei'], 'Cet' => ['Cetus', 'Ceti'], 'Cha' => ['Chamaeleon', 'Chamaeleontis'],
        'Cir' => ['Circinus', 'Circini'], 'Col' => ['Columba', 'Columbae'],
        'Com' => ['Coma Berenices', 'Comae Berenices'], 'CrA' => ['Corona Australis', 'Coronae Australis'],
        'CrB' => ['Corona Borealis', 'Coronae Borealis'], 'Crv' => ['Corvus', 'Corvi'],
        'Crt' => ['Crater', 'Crateris'], 'Cru' => ['Crux', 'Crucis'], 'Cyg' => ['Cygnus', 'Cygni'],
        'Del' => ['Delphinus', 'Delphini'], 'Dor' => ['Dorado', 'Doradus'], 'Dra' => ['Draco', 'Draconis'],
        'Equ' => ['Equuleus', 'Equulei'], 'Eri' => ['Eridanus', 'Eridani'], 'For' => ['Fornax', 'Fornacis'],
        'Gem' => ['Gemini', 'Geminorum'], 'Gru' => ['Grus', 'Gruis'], 'Her' => ['Hercules', 'Herculis'],
        'Hor' => ['Horologium', 'Horologii'], 'Hya' => ['Hydra', 'Hydrae'], 'Hyi' => ['Hydrus', 'Hydri'],
        'Ind' => ['Indus', 'Indi'], 'Lac' => ['Lacerta', 'Lacertae'], 'Leo' => ['Leo', 'Leonis'],
        'LMi' => ['Leo Minor', 'Leonis Minoris'], 'Lep' => ['Lepus', 'Leporis'], 'Lib' => ['Libra', 'Librae'],
        'Lup' => ['Lupus', 'Lupi'], 'Lyn' => ['Lynx', 'Lyncis'], 'Lyr' => ['Lyra', 'Lyrae'],
        'Men' => ['Mensa', 'Mensae'], 'Mic' => ['Microscopium', 'Microscopii'],
        'Mon' => ['Monoceros', 'Monocerotis'], 'Mus' => ['Musca', 'Muscae'], 'Nor' => ['Norma', 'Normae'],
        'Oct' => ['Octans', 'Octantis'], 'Oph' => ['Ophiuchus', 'Ophiuchi'], 'Ori' => ['Orion', 'Orionis'],
        'Pav' => ['Pavo', 'Pavonis'], 'Peg' => ['Pegasus', 'Pegasi'], 'Per' => ['Perseus', 'Persei'],
        'Phe' => ['Phoenix', 'Phoenicis'], 'Pic' => ['Pictor', 'Pictoris'], 'Psc' => ['Pisces', 'Piscium'],
        'PsA' => ['Piscis Austrinus', 'Piscis Austrini'], 'Pup' => ['Puppis', 'Puppis'],
        'Pyx' => ['Pyxis', 'Pyxidis'], 'Ret' => ['Reticulum', 'Reticuli'], 'Sge' => ['Sagitta', 'Sagittae'],
        'Sgr' => ['Sagittarius', 'Sagittarii'], 'Sco' => ['Scorpius', 'Scorpii'],
        'Scl' => ['Sculptor', 'Sculptoris'], 'Sct' => ['Scutum', 'Scuti'], 'Ser' => ['Serpens', 'Serpentis'],
        'Sex' => ['Sextans', 'Sextantis'], 'Tau' => ['Taurus', 'Tauri'], 'Tel' => ['Telescopium', 'Telescopii'],
        'Tri' => ['Triangulum', 'Trianguli'], 'TrA' => ['Triangulum Australe', 'Trianguli Australis'],
        'Tuc' => ['Tucana', 'Tucanae'], 'UMa' => ['Ursa Major', 'Ursae Majoris'],
        'UMi' => ['Ursa Minor', 'Ursae Minoris'], 'Vel' => ['Vela', 'Velorum'], 'Vir' => ['Virgo', 'Virginis'],
        'Vol' => ['Volans', 'Volantis'], 'Vul' => ['Vulpecula', 'Vulpeculae'],
    ];

    /**
     * IAU proper names of planet hosts, as the archive names the star.
     *
     * @var array<string, string>
     */
    private const PROPER_NAMES = [
        'aldebaran' => 'alf Tau',
        'hamal' => 'alf Ari',
        'ran' => 'eps Eri',
        'ain' => 'eps Tau',
        'errai' => 'gam Cep',
        'edasich' => 'iot Dra',
        'libertas' => 'xi Aql',
        'titawin' => 'ups And',
        'helvetios' => '51 Peg',
        'chalawan' => '47 UMa',
        'copernicus' => '55 Cnc',
        'veritate' => '14 And',
        'proxima centauri' => 'Proxima Cen',
        'barnards star' => "Barnard's star",
    ];

    /**
     * Catalogue prefixes written without a space ("HD10700") or spelled out.
     *
     * @var array<string, string>
     */
    private const CATALOGUES = [
        'gliese' => 'GJ', 'gj' => 'GJ', 'hd' => 'HD', 'hip' => 'HIP', 'hr' => 'HR', 'tic' => 'TIC',
        'toi' => 'TOI', 'koi' => 'KOI', 'wasp' => 'WASP', 'hat-p' => 'HAT-P', 'kepler' => 'Kepler', 'k2' => 'K2',
    ];

    /**
     * The query plus its translation to archive names, without duplicates.
     *
     * @return list<string>
     */
    public function variants(string $query): array
    {
        $original = self::squish($query);
        $variants = [$original];

        $proper = self::PROPER_NAMES[strtolower(str_replace(["'", '’'], '', $original))] ?? null;

        if ($proper !== null) {
            $variants[] = $proper;
        }

        $variants[] = $this->translate($original);

        return array_values(array_unique(array_filter($variants, static fn (string $variant): bool => $variant !== '')));
    }

    /**
     * Correct misspelled constellation words ("Centaury" → "Centauri") and
     * translate the result. Used only to suggest names when a search found
     * nothing, so a wrong correction costs nothing.
     */
    public function corrected(string $query): string
    {
        $words = preg_split('/\s+/u', self::squish($query)) ?: [];

        foreach ($words as $index => $word) {
            if (mb_strlen($word) < 5) {
                continue;
            }

            $best = null;
            $bestDistance = 3;

            foreach (self::CONSTELLATIONS as [$nominative, $genitive]) {
                foreach ([$nominative, $genitive] as $name) {
                    if (str_contains($name, ' ')) {
                        continue;
                    }

                    $distance = levenshtein(strtolower($word), strtolower($name));

                    if ($distance < $bestDistance) {
                        [$best, $bestDistance] = [$name, $distance];
                    }
                }
            }

            if ($best !== null) {
                $words[$index] = $best;
            }
        }

        return $this->translate(implode(' ', $words));
    }

    private function translate(string $query): string
    {
        $text = str_replace(['ö', 'Ö'], ['o', 'O'], $query);

        // Constellations first, longest names first, so "Canis Majoris" wins over "Canis".
        $names = [];

        foreach (self::CONSTELLATIONS as $abbreviation => [$nominative, $genitive]) {
            $names[$nominative] = $abbreviation;
            $names[$genitive] = $abbreviation;
        }

        uksort($names, static fn (string $a, string $b): int => strlen($b) <=> strlen($a));

        foreach ($names as $name => $abbreviation) {
            $text = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($name, '/').'(?![\p{L}\p{N}])/iu', $abbreviation, $text);
        }

        foreach (self::GREEK as $letter => $abbreviation) {
            $text = preg_replace('/(?<![\p{L}\p{N}])'.$letter.'(?![\p{L}\p{N}])/iu', $abbreviation, $text);
        }

        // "gam 1 Leo" is written "gam1 Leo" in the archive.
        $greek = implode('|', array_unique(self::GREEK));
        $text = preg_replace('/\b('.$greek.') (\d)\b/i', '$1$2', $text);

        // "HD10700" and "Gliese 581" become "HD 10700" and "GJ 581".
        foreach (self::CATALOGUES as $prefix => $canonical) {
            $text = preg_replace('/(?<![\p{L}\p{N}])'.preg_quote($prefix, '/').'\s*(?=\d)/iu', $canonical.' ', $text);
        }

        return self::squish($text);
    }

    private static function squish(string $value): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $value));
    }
}

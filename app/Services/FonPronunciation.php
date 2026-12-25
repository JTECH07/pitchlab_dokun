<?php

namespace App\Services;

/**
 * Découpage syllabique des mots fon/gun pour le guide de prononciation.
 *
 * Règles (phonologie fon) : noyau = une voyelle tonée (« ou » compte pour un
 * seul phonème, les voyelles doubles pour une longue) ; « gb », « kp », « ny »
 * sont des consonnes uniques ; entre deux noyaux, la dernière unité
 * consonantique attaque la syllabe suivante, le reste fait la coda.
 * Même logique que les prononciations manuelles du glossaire d'origine
 * (ex. « Kouabo » -> « kou-a-bo », « Alɔnuzɔ » -> « a-lɔ-nu-zɔ »).
 */
class FonPronunciation
{
    private const VOWEL_BASES = ['a', 'e', 'i', 'o', 'u', 'ɛ', 'ɔ'];

    /** Voyelles accentuées précomposées -> lettre de base. */
    private const ACCENT_MAP = [
        'à' => 'a', 'á' => 'a', 'â' => 'a', 'ä' => 'a', 'ā' => 'a', 'ă' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e', 'ē' => 'e', 'ĕ' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i', 'ī' => 'i', 'ĭ' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o', 'ō' => 'o', 'ŏ' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u', 'ū' => 'u', 'ŭ' => 'u',
        'ɛ̀' => 'ɛ', 'ɛ́' => 'ɛ', 'ɛ̄' => 'ɛ', 'ɛ̌' => 'ɛ',
        'ɔ̀' => 'ɔ', 'ɔ́' => 'ɔ', 'ɔ̄' => 'ɔ', 'ɔ̌' => 'ɔ',
    ];

    public static function syllabify(string $term): string
    {
        $words = preg_split('/\s+/u', trim($term)) ?: [];

        return collect($words)
            ->filter(fn ($w) => $w !== '')
            ->map(fn ($w) => self::syllabifyWord($w))
            ->implode(' ');
    }

    private static function syllabifyWord(string $word): string
    {
        $units = self::tokenize(mb_strtolower($word));
        $nuclei = self::nuclei($units);

        if ($nuclei === []) {
            return implode('', $units);
        }

        $syllables = [];
        $cursor = 0;

        foreach ($nuclei as [$vStart, $vEnd]) {
            $consonantCount = $vStart - $cursor;
            $onsetCount = 0;

            if ($syllables === []) {
                $onsetCount = $consonantCount;
            } elseif ($consonantCount >= 1) {
                $onsetCount = 1;
                if ($consonantCount > 1) {
                    $last = count($syllables) - 1;
                    $syllables[$last] .= implode('', array_slice($units, $cursor, $consonantCount - 1));
                }
            }

            $syllables[] = implode('', array_slice($units, $vStart - $onsetCount, $onsetCount))
                . implode('', array_slice($units, $vStart, $vEnd - $vStart + 1));
            $cursor = $vEnd + 1;
        }

        if ($cursor < count($units)) {
            $syllables[count($syllables) - 1] .= implode('', array_slice($units, $cursor));
        }

        return implode('-', $syllables);
    }

    /**
     * Plages [début, fin] des noyaux vocaliques dans les unités.
     * « ou » = un noyau ; voyelles identiques doublées = une longue ;
     * sinon chaque voyelle est son propre noyau (hiatus).
     *
     * @param  string[]  $units
     * @return array<int, array{0:int,1:int}>
     */
    private static function nuclei(array $units): array
    {
        $nuclei = [];
        $count = count($units);

        for ($i = 0; $i < $count;) {
            if (! self::isVowelUnit($units[$i])) {
                $i++;
                continue;
            }

            $next = $units[$i + 1] ?? null;
            if ($next !== null && self::isVowelUnit($next)
                && (self::base($units[$i]) === 'o' && self::base($next) === 'u'
                    || self::base($units[$i]) === self::base($next))) {
                $nuclei[] = [$i, $i + 1];
                $i += 2;
            } else {
                $nuclei[] = [$i, $i];
                $i++;
            }
        }

        return $nuclei;
    }

    /**
     * Découpe en unités : digraphes consonantiques (gb/kp/ny) en une unité,
     * voyelle + diacritiques combinants en une unité. Ponctuation ignorée.
     *
     * @return string[]
     */
    private static function tokenize(string $word): array
    {
        $chars = preg_split('//u', $word, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $units = [];
        $count = count($chars);

        for ($i = 0; $i < $count; $i++) {
            $ch = $chars[$i];

            if (preg_match('/^\p{M}$/u', $ch) && $units !== []) {
                $units[count($units) - 1] .= $ch;
                continue;
            }

            if (! preg_match('/^[\p{L}]$/u', $ch)) {
                continue;
            }

            $pair = $ch . ($chars[$i + 1] ?? '');
            if (in_array($pair, ['gb', 'kp', 'ny'], true)) {
                $units[] = $pair;
                $i++;
                continue;
            }

            $units[] = $ch;
        }

        return $units;
    }

    private static function isVowelUnit(string $unit): bool
    {
        return in_array(self::base($unit), self::VOWEL_BASES, true);
    }

    /** Lettre de base d'une unité (sans ton) : « á » -> « a », « ɔ́ » -> « ɔ ». */
    private static function base(string $unit): string
    {
        $first = mb_substr($unit, 0, 1);
        if (in_array($first, self::VOWEL_BASES, true)) {
            return $first;
        }

        return self::ACCENT_MAP[$first] ?? $first;
    }
}

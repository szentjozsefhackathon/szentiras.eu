<?php

namespace SzentirasHu\Service\Kaldi1626;

/**
 * Turns the marked up verses of the Parallel Bible Corpus into readable text.
 *
 * The corpus marks the words broken at the end of a line with "@@" ("nem-@@zé") and the words
 * printed together with "== ==" ("íratott-== ==meg"), and puts a space before the punctuation.
 */
class Kaldi1626TextParser
{
    private const BREAK = '@@';

    /** The corpus writes the accent of the long ő and ű after the letter. The book has it above the letter, beside the small e; the font draws the two marks so. */
    private const SPACING_ACCENT = 'ˊ';

    private const COMBINING_ACCENT = "\u{0301}";

    /** The corpus writes a straight line above the doubled m and n too, where the book has a wavy one. */
    private const DOUBLED_CONSONANT = '/(?<=[mn])\x{0304}/iu';

    private const WAVY_LINE = "\u{0303}";

    /** How many times a word must stand before a hyphen to be taken for a prefix, like "meg-". */
    private const PREFIX_MIN_COUNT = 10;

    /** These prefixes do not begin other words, so the rest of the word needs no check. */
    private const SAFE_PREFIXES = ['meg', 'fel', 'által', 'egybe'];

    /** How many letters of the rest of the word are enough to recognise it with another ending. */
    private const STEM_LENGTH = 5;

    /**
     * The text in its original spelling. The hyphens at the end of the lines are dropped where they
     * only divide a word, and kept where the book writes the word with a hyphen elsewhere too.
     *
     * @param  array<array-key, string>  $verses
     * @return array<array-key, string>
     */
    public function parseOriginal(array $verses): array
    {
        $verses = array_map($this->joinWords(...), $verses);
        [$words, $pairs, $prefixes] = $this->countWords($verses);
        $stems = $this->stems($words);

        return array_map(function (string $verse) use ($words, $pairs, $prefixes, $stems): string {
            $verse = (string) preg_replace_callback(
                '/([\p{L}\p{M}ˊ]*)-@@(?=([\p{L}\p{M}ˊ]*))/u',
                fn (array $match): string => $match[1].($this->keepsHyphen($match[1], $match[2], $words, $pairs, $prefixes, $stems) ? '-' : ''),
                $verse,
            );

            $verse = str_replace([self::BREAK, self::SPACING_ACCENT], ['', self::COMBINING_ACCENT], $verse);

            return $this->tidySpaces((string) preg_replace(self::DOUBLED_CONSONANT, self::WAVY_LINE, $verse));
        }, $verses);
    }

    /**
     * The text in today's spelling. The corpus begins every sentence with a small letter.
     */
    public function parseNormalized(string $normalized, string $original): string
    {
        $text = $this->tidySpaces($normalized);
        $text = (string) preg_replace_callback('/(?<=\. )\p{Ll}/u', static fn (array $match): string => mb_strtoupper($match[0]), $text);

        return preg_match('/^\P{L}*\p{Lu}/u', $original) ? mb_strtoupper(mb_substr($text, 0, 1)).mb_substr($text, 1) : $text;
    }

    /**
     * Removes the marks of the words printed together, including a few that are incomplete.
     */
    private function joinWords(string $verse): string
    {
        return (string) preg_replace(
            ['/-?==@@/u', '/-==\s+(?=[,.;:?!])/u', '/-==(?=\p{L})/u', '/\s*=+\s*(?:=+\s*)?/u'],
            ['-@@', ' ', '-@@', ''],
            $verse,
        );
    }

    /**
     * Counts the words and the hyphenated pairs that are not broken at the end of a line.
     *
     * @param  array<array-key, string>  $verses
     * @return array{array<string, int>, array<string, int>, array<string, int>}
     */
    private function countWords(array $verses): array
    {
        $words = $pairs = $prefixes = [];
        foreach ($verses as $verse) {
            foreach (preg_split('/[^\p{L}\p{M}ˊ@\-]+/u', mb_strtolower($verse), -1, PREG_SPLIT_NO_EMPTY) ?: [] as $token) {
                $parts = explode('-', $token);
                foreach ($parts as $i => $part) {
                    $next = $parts[$i + 1] ?? '@';
                    if ($part === '' || str_contains($part, '@')) {
                        continue;
                    }
                    if (! str_starts_with($next, '@')) {
                        $prefixes[$part] = ($prefixes[$part] ?? 0) + 1;
                        if (! str_contains($next, '@')) {
                            $pairs["{$part}-{$next}"] = ($pairs["{$part}-{$next}"] ?? 0) + 1;
                        }
                    }
                    if (! isset($parts[$i + 1]) || ! str_starts_with($next, '@')) {
                        $words[$part] = ($words[$part] ?? 0) + 1;
                    }
                }
            }
        }

        return [$words, $pairs, $prefixes];
    }

    /**
     * The beginnings of the words that are long enough to be recognised by them.
     *
     * @param  array<string, int>  $words
     * @return array<string, true>
     */
    private function stems(array $words): array
    {
        $stems = [];
        foreach (array_keys($words) as $word) {
            if (mb_strlen((string) $word) >= self::STEM_LENGTH) {
                $stems[mb_substr((string) $word, 0, self::STEM_LENGTH)] = true;
            }
        }

        return $stems;
    }

    /**
     * @param  array<string, int>  $words
     * @param  array<string, int>  $pairs
     * @param  array<string, int>  $prefixes
     * @param  array<string, true>  $stems
     */
    private function keepsHyphen(string $before, string $after, array $words, array $pairs, array $prefixes, array $stems): bool
    {
        [$before, $after] = [mb_strtolower($before), mb_strtolower($after)];
        $joined = $words[$before.$after] ?? 0;
        $hyphenated = $pairs["{$before}-{$after}"] ?? 0;
        if ($joined !== $hyphenated) {
            return $hyphenated > $joined;
        }

        return ($prefixes[$before] ?? 0) >= self::PREFIX_MIN_COUNT
            && (in_array($before, self::SAFE_PREFIXES, true)
                || isset($words[$after])
                || isset($stems[mb_substr($after, 0, self::STEM_LENGTH)]));
    }

    private function tidySpaces(string $text): string
    {
        return trim((string) preg_replace(['/\s+/u', '/ (?=[,.;:?!)])/u', '/(?<=\() /u'], [' ', '', ''], $text));
    }
}

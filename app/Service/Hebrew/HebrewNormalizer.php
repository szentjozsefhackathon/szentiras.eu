<?php

namespace SzentirasHu\Service\Hebrew;

use Normalizer;

/**
 * Reduces Hebrew words and their transliterations to a form in which they can be searched.
 */
class HebrewNormalizer
{
    /**
     * Folds a scholarly transliteration and what a Hungarian or English reader would type into the
     * same string: "šālôm", "shalom", "salóm" => "salom"; "ḥeseḏ", "cheszed" => "hesed".
     */
    public static function foldTransliteration(string $text): string
    {
        $text = mb_strtolower((string) Normalizer::normalize($text, Normalizer::FORM_D));
        $text = (string) preg_replace('/[^a-z ]/', '', $text);

        return strtr($text, [
            'sz' => 's', 'sh' => 's', 'ts' => 's', 'tz' => 's', 'cs' => 's',
            'ch' => 'h', 'kh' => 'k', 'th' => 't', 'ph' => 'p',
            'f' => 'p', 'b' => 'v', 'w' => 'v', 'q' => 'k', 'c' => 's', 'j' => 'y',
        ]);
    }

    /**
     * The pointed text without the cantillation marks, the meteg and the paseq. The vowels, the
     * maqqef and the sof pasuq stay.
     */
    public static function withoutAccents(string $text): string
    {
        return (string) preg_replace('/[\x{0591}-\x{05AF}\x{05BD}]| ?\x{05C0}/u', '', $text);
    }

    /**
     * The bare consonants of a pointed Hebrew word.
     */
    public static function consonants(string $text): string
    {
        return trim((string) preg_replace('/[^א-ת ]/u', '', (string) Normalizer::normalize($text, Normalizer::FORM_D)));
    }
}

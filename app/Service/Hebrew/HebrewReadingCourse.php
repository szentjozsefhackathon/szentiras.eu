<?php

namespace SzentirasHu\Service\Hebrew;

/**
 * The material of the Hebrew reading lesson for those who do not know a single letter. The words of a
 * step use only the letters and vowels that the reader has already met.
 *
 * The transliteration follows Hungarian spelling: "s", "sz", "c", "j", and "ch" for the hard h of "doh".
 */
class HebrewReadingCourse
{
    /**
     * @return list<array{title: string, letters: list<array{sign: string, final?: string, name: string, sound: string}>, vowels: list<array{sign: string, name: string, sound: string}>, notes: list<string>, words: list<array{text: string, reading: string, meaning: string}>}>
     */
    public function steps(): array
    {
        return [
            [
                'title' => 'Az első négy betű',
                'letters' => [
                    ['sign' => 'א', 'name' => 'alef', 'sound' => 'néma'],
                    ['sign' => 'ב', 'name' => 'bét', 'sound' => 'b vagy v'],
                    ['sign' => 'ד', 'name' => 'dálet', 'sound' => 'd'],
                    ['sign' => 'מ', 'final' => 'ם', 'name' => 'mém', 'sound' => 'm'],
                ],
                'vowels' => [
                    ['sign' => 'אָ', 'name' => 'kámec', 'sound' => 'á'],
                    ['sign' => 'אֵ', 'name' => 'cére', 'sound' => 'é'],
                ],
                'notes' => [
                    'Az alef néma: csak a hozzá tartozó magánhangzót kell kiejteni.',
                    'A bét ponttal (בּ) b, pont nélkül (ב) v. A dáletben a pont nem változtat a kiejtésen.',
                    'A mém a szó végén zárt alakot kap: ם.',
                ],
                'words' => [
                    ['text' => 'אָב', 'reading' => 'áv', 'meaning' => 'apa'],
                    ['text' => 'אֵם', 'reading' => 'ém', 'meaning' => 'anya'],
                    ['text' => 'דָּם', 'reading' => 'dám', 'meaning' => 'vér'],
                    ['text' => 'בָּא', 'reading' => 'bá', 'meaning' => 'jött'],
                    ['text' => 'אָדָם', 'reading' => 'ádám', 'meaning' => 'ember; Ádám'],
                ],
            ],
            [
                'title' => 'Sálóm',
                'letters' => [
                    ['sign' => 'ל', 'name' => 'lámed', 'sound' => 'l'],
                    ['sign' => 'ש', 'name' => 'sín, szín', 'sound' => 's vagy sz'],
                    ['sign' => 'ו', 'name' => 'váv', 'sound' => 'v; ó, ú'],
                    ['sign' => 'י', 'name' => 'jód', 'sound' => 'j'],
                ],
                'vowels' => [
                    ['sign' => 'אֹ', 'name' => 'hólem', 'sound' => 'ó'],
                    ['sign' => 'אִ', 'name' => 'hírek', 'sound' => 'i'],
                    ['sign' => 'אַ', 'name' => 'patah', 'sound' => 'a'],
                ],
                'notes' => [
                    'Ha a pont jobb oldalt áll (שׁ), a betű s, ha bal oldalt (שׂ), akkor sz.',
                    'A váv v hang, de gyakran csak a magánhangzót hordozza: a וֹ kiejtése ó.',
                    'Az i hang után álló jódot (ִי) nem kell külön kiejteni.',
                ],
                'words' => [
                    ['text' => 'שָׁלוֹם', 'reading' => 'sálóm', 'meaning' => 'béke'],
                    ['text' => 'יוֹם', 'reading' => 'jóm', 'meaning' => 'nap'],
                    ['text' => 'שֵׁם', 'reading' => 'sém', 'meaning' => 'név'],
                    ['text' => 'לֵב', 'reading' => 'lév', 'meaning' => 'szív'],
                    ['text' => 'לֹא', 'reading' => 'ló', 'meaning' => 'nem'],
                    ['text' => 'מַיִם', 'reading' => 'majim', 'meaning' => 'víz'],
                    ['text' => 'דָּוִד', 'reading' => 'dávid', 'meaning' => 'Dávid'],
                    ['text' => 'לֵוִי', 'reading' => 'lévi', 'meaning' => 'Lévi; levita'],
                ],
            ],
            [
                'title' => 'Tóra és ámen',
                'letters' => [
                    ['sign' => 'ה', 'name' => 'hé', 'sound' => 'h'],
                    ['sign' => 'ר', 'name' => 'rés', 'sound' => 'r'],
                    ['sign' => 'ת', 'name' => 'táv', 'sound' => 't'],
                    ['sign' => 'נ', 'final' => 'ן', 'name' => 'nún', 'sound' => 'n'],
                ],
                'vowels' => [
                    ['sign' => 'אֶ', 'name' => 'szegól', 'sound' => 'e'],
                    ['sign' => 'אוּ', 'name' => 'súrek', 'sound' => 'ú'],
                ],
                'notes' => [
                    'A szó végén álló hé rendszerint néma.',
                    'A legtöbb betűben a pont kettőzést is jelenthet: a שַׁבָּת olvasata sabbát.',
                    'A nún szóvégi alakja (ן) a sor alá nyúlik.',
                ],
                'words' => [
                    ['text' => 'תּוֹרָה', 'reading' => 'tórá', 'meaning' => 'tanítás, törvény'],
                    ['text' => 'אָמֵן', 'reading' => 'ámén', 'meaning' => 'ámen, úgy legyen'],
                    ['text' => 'שַׁבָּת', 'reading' => 'sabbát', 'meaning' => 'szombat'],
                    ['text' => 'בֵּן', 'reading' => 'bén', 'meaning' => 'fiú, valakinek a fia'],
                    ['text' => 'הַר', 'reading' => 'har', 'meaning' => 'hegy'],
                    ['text' => 'אוֹר', 'reading' => 'ór', 'meaning' => 'fény, világosság'],
                    ['text' => 'שֶׁמֶן', 'reading' => 'semen', 'meaning' => 'olaj'],
                    ['text' => 'שָׂרָה', 'reading' => 'szárá', 'meaning' => 'Sára'],
                    ['text' => 'רוּת', 'reading' => 'rút', 'meaning' => 'Rút'],
                ],
            ],
            [
                'title' => 'Torokhangok és a káf',
                'letters' => [
                    ['sign' => 'ח', 'name' => 'hét', 'sound' => 'ch'],
                    ['sign' => 'כ', 'final' => 'ך', 'name' => 'káf', 'sound' => 'k vagy ch'],
                    ['sign' => 'ע', 'name' => 'ajin', 'sound' => 'néma'],
                    ['sign' => 'ק', 'name' => 'kóf', 'sound' => 'k'],
                ],
                'vowels' => [],
                'notes' => [
                    'A ch kemény h, mint a „doh” szó végén.',
                    'A káf ponttal (כּ) k, pont nélkül (כ) ch.',
                    'Az ajin ma többnyire néma, mint az alef.',
                    'A szó végi hét alatt álló a hangot a hét előtt kell kiejteni: רוּחַ – rúach.',
                    'A szóvégi káfban (ךְ) álló két pontnak nincs hangja.',
                ],
                'words' => [
                    ['text' => 'מֶלֶךְ', 'reading' => 'melech', 'meaning' => 'király'],
                    ['text' => 'כֹּהֵן', 'reading' => 'kóhén', 'meaning' => 'pap'],
                    ['text' => 'רוּחַ', 'reading' => 'rúach', 'meaning' => 'szél, lehelet, lélek'],
                    ['text' => 'לֶחֶם', 'reading' => 'lechem', 'meaning' => 'kenyér'],
                    ['text' => 'עַם', 'reading' => 'am', 'meaning' => 'nép'],
                    ['text' => 'קוֹל', 'reading' => 'kól', 'meaning' => 'hang'],
                    ['text' => 'עִיר', 'reading' => 'ir', 'meaning' => 'város'],
                    ['text' => 'חָכָם', 'reading' => 'cháchám', 'meaning' => 'bölcs'],
                    ['text' => 'רָחֵל', 'reading' => 'ráchél', 'meaning' => 'Ráchel'],
                ],
            ],
            [
                'title' => 'Három könnyebb betű',
                'letters' => [
                    ['sign' => 'ג', 'name' => 'gímel', 'sound' => 'g'],
                    ['sign' => 'ז', 'name' => 'zajin', 'sound' => 'z'],
                    ['sign' => 'ט', 'name' => 'tét', 'sound' => 't'],
                ],
                'vowels' => [],
                'notes' => [
                    'A tét és a táv (ת) kiejtése ma azonos.',
                ],
                'words' => [
                    ['text' => 'טוֹב', 'reading' => 'tóv', 'meaning' => 'jó'],
                    ['text' => 'גַּן', 'reading' => 'gan', 'meaning' => 'kert'],
                    ['text' => 'זָהָב', 'reading' => 'záháv', 'meaning' => 'arany'],
                    ['text' => 'זֶה', 'reading' => 'ze', 'meaning' => 'ez'],
                    ['text' => 'גַּם', 'reading' => 'gam', 'meaning' => 'is, szintén'],
                ],
            ],
            [
                'title' => 'Az utolsó három betű',
                'letters' => [
                    ['sign' => 'ס', 'name' => 'számek', 'sound' => 'sz'],
                    ['sign' => 'פ', 'final' => 'ף', 'name' => 'pé', 'sound' => 'p vagy f'],
                    ['sign' => 'צ', 'final' => 'ץ', 'name' => 'cádé', 'sound' => 'c'],
                ],
                'vowels' => [
                    ['sign' => 'אֻ', 'name' => 'kubbuc', 'sound' => 'u'],
                ],
                'notes' => [
                    'A pé ponttal (פּ) p, pont nélkül (פ) f.',
                    'Ezzel mind a 22 betű megvan. Kis- és nagybetű nincs.',
                ],
                'words' => [
                    ['text' => 'סוּס', 'reading' => 'szúsz', 'meaning' => 'ló'],
                    ['text' => 'פֶּה', 'reading' => 'pe', 'meaning' => 'száj'],
                    ['text' => 'עֵץ', 'reading' => 'éc', 'meaning' => 'fa'],
                    ['text' => 'אֶרֶץ', 'reading' => 'erec', 'meaning' => 'föld, ország'],
                    ['text' => 'כֶּסֶף', 'reading' => 'keszef', 'meaning' => 'ezüst, pénz'],
                    ['text' => 'פֶּסַח', 'reading' => 'peszach', 'meaning' => 'pászka, húsvét'],
                    ['text' => 'סֻכָּה', 'reading' => 'szukká', 'meaning' => 'sátor, kunyhó'],
                    ['text' => 'צַדִּיק', 'reading' => 'caddik', 'meaning' => 'igaz'],
                    ['text' => 'יוֹסֵף', 'reading' => 'jószéf', 'meaning' => 'József'],
                ],
            ],
            [
                'title' => 'A svá és a rövid hangok',
                'letters' => [],
                'vowels' => [
                    ['sign' => 'אְ', 'name' => 'svá', 'sound' => 'rövid e vagy néma'],
                    ['sign' => 'אֲ', 'name' => 'hatef patah', 'sound' => 'rövid a'],
                    ['sign' => 'אֱ', 'name' => 'hatef szegól', 'sound' => 'rövid e'],
                    ['sign' => 'אֳ', 'name' => 'hatef kámec', 'sound' => 'rövid o'],
                ],
                'notes' => [
                    'A svá a szó elején rövid e (בְּנֵי – bené), szótag végén néma (מִדְבָּר – midbár).',
                    'A kámec néhány szóban nem á, hanem rövid o: ilyen a כָּל (kol) és a חָכְמָה első szótagja (chochmá). Ez zárt, hangsúlytalan szótagban fordul elő.',
                ],
                'words' => [
                    ['text' => 'שְׁמַע', 'reading' => 'sema', 'meaning' => 'halld!'],
                    ['text' => 'בְּנֵי', 'reading' => 'bené', 'meaning' => 'valakinek a fiai'],
                    ['text' => 'מִדְבָּר', 'reading' => 'midbár', 'meaning' => 'puszta'],
                    ['text' => 'אַבְרָהָם', 'reading' => 'avráhám', 'meaning' => 'Ábrahám'],
                    ['text' => 'יִשְׂרָאֵל', 'reading' => 'jiszráél', 'meaning' => 'Izrael'],
                    ['text' => 'אֲנִי', 'reading' => 'ani', 'meaning' => 'én'],
                    ['text' => 'אֱמֶת', 'reading' => 'emet', 'meaning' => 'igazság, hűség'],
                    ['text' => 'חֳלִי', 'reading' => 'choli', 'meaning' => 'betegség'],
                    ['text' => 'כָּל', 'reading' => 'kol', 'meaning' => 'minden, egész'],
                    ['text' => 'חָכְמָה', 'reading' => 'chochmá', 'meaning' => 'bölcsesség'],
                ],
            ],
        ];
    }

    /**
     * @return list<array{signs: list<string>, hint: string}>
     */
    public function similarLetters(): array
    {
        return [
            ['signs' => ['ב', 'כ'], 'hint' => 'A bét (v) alsó vonala jobbra túlnyúlik, a káf (ch) sarka lekerekített.'],
            ['signs' => ['ד', 'ר'], 'hint' => 'A dálet (d) felső sarka szögletes, a rés (r) sarka íves.'],
            ['signs' => ['ה', 'ח', 'ת'], 'hint' => 'A hé (h) bal szára nem ér fel a tetejéig, a hété (ch) igen. A táv (t) bal szára alul kifelé hajlik.'],
            ['signs' => ['ו', 'ז'], 'hint' => 'A váv (v) teteje csak balra nyúlik, a zajiné (z) mindkét oldalra.'],
            ['signs' => ['ו', 'ן'], 'hint' => 'A szóvégi nún (n) a sor alá nyúlik, a váv (v) nem.'],
            ['signs' => ['ם', 'ס'], 'hint' => 'A szóvégi mém (m) szögletes, a számek (sz) kerek.'],
            ['signs' => ['ג', 'נ'], 'hint' => 'A gímel (g) alul két lábra ágazik, a nún (n) alja egyetlen vonal.'],
            ['signs' => ['ע', 'צ'], 'hint' => 'Az ajin (néma) szára balra lefelé fut ki, a cádé (c) alja vízszintes vonal.'],
        ];
    }

    /**
     * The words of Genesis 1:1.
     *
     * @return list<array{text: string, reading: string, meaning: string}>
     */
    public function firstVerse(): array
    {
        return [
            ['text' => 'בְּרֵאשִׁית', 'reading' => 'berésit', 'meaning' => 'kezdetben'],
            ['text' => 'בָּרָא', 'reading' => 'bárá', 'meaning' => 'teremtette'],
            ['text' => 'אֱלֹהִים', 'reading' => 'elóhim', 'meaning' => 'Isten'],
            ['text' => 'אֵת', 'reading' => 'ét', 'meaning' => 'a tárgy jele, külön nem fordítjuk'],
            ['text' => 'הַשָּׁמַיִם', 'reading' => 'hassámajim', 'meaning' => 'az eget'],
            ['text' => 'וְאֵת', 'reading' => 'veét', 'meaning' => 'és (a tárgy jelével)'],
            ['text' => 'הָאָרֶץ', 'reading' => 'háárec', 'meaning' => 'a földet'],
        ];
    }
}

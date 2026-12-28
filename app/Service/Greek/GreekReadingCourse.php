<?php

namespace SzentirasHu\Service\Greek;

/**
 * The material of the first Greek lesson: the reader learns the letters from John 1:1-2 itself, so
 * every phrase uses only the letters and words already met.
 *
 * The readings follow the Erasmian pronunciation usual in Hungary, in Hungarian spelling. They are also
 * what the speech synthesis of the browser reads out until there is a recording.
 */
class GreekReadingCourse
{
    /**
     * Every word form of the two verses.
     *
     * @return array<string, array{text: string, reading: string, meaning: string}>
     */
    public function words(): array
    {
        return [
            'en' => ['text' => 'ἐν', 'reading' => 'en', 'meaning' => '-ban, -ben'],
            'arche' => ['text' => 'ἀρχῇ', 'reading' => 'arkhé', 'meaning' => 'kezdet'],
            'was' => ['text' => 'ἦν', 'reading' => 'én', 'meaning' => 'volt'],
            'ho' => ['text' => 'ὁ', 'reading' => 'ho', 'meaning' => 'a, az'],
            'logos' => ['text' => 'Λόγος', 'reading' => 'logosz', 'meaning' => 'szó, ige'],
            'kai' => ['text' => 'καὶ', 'reading' => 'káj', 'meaning' => 'és'],
            'pros' => ['text' => 'πρὸς', 'reading' => 'prosz', 'meaning' => 'felé, -hoz, -nál'],
            'ton' => ['text' => 'τὸν', 'reading' => 'ton', 'meaning' => 'a, az'],
            'theon' => ['text' => 'Θεόν', 'reading' => 'theon', 'meaning' => 'Isten'],
            'theos' => ['text' => 'Θεὸς', 'reading' => 'theosz', 'meaning' => 'Isten'],
            'houtos' => ['text' => 'οὗτος', 'reading' => 'hútosz', 'meaning' => 'ő, ez'],
        ];
    }

    /**
     * John 1:1-2, cut into the phrases that are read out in one breath.
     *
     * @return array<int, list<list<array{form: string, text: string}>>>
     */
    public function verses(): array
    {
        return [
            1 => [
                [
                    ['form' => 'en', 'text' => 'Ἐν'],
                    ['form' => 'arche', 'text' => 'ἀρχῇ'],
                    ['form' => 'was', 'text' => 'ἦν'],
                    ['form' => 'ho', 'text' => 'ὁ'],
                    ['form' => 'logos', 'text' => 'Λόγος,'],
                ],
                [
                    ['form' => 'kai', 'text' => 'καὶ'],
                    ['form' => 'ho', 'text' => 'ὁ'],
                    ['form' => 'logos', 'text' => 'Λόγος'],
                    ['form' => 'was', 'text' => 'ἦν'],
                    ['form' => 'pros', 'text' => 'πρὸς'],
                    ['form' => 'ton', 'text' => 'τὸν'],
                    ['form' => 'theon', 'text' => 'Θεόν,'],
                ],
                [
                    ['form' => 'kai', 'text' => 'καὶ'],
                    ['form' => 'theos', 'text' => 'Θεὸς'],
                    ['form' => 'was', 'text' => 'ἦν'],
                    ['form' => 'ho', 'text' => 'ὁ'],
                    ['form' => 'logos', 'text' => 'Λόγος.'],
                ],
            ],
            2 => [
                [
                    ['form' => 'houtos', 'text' => 'Οὗτος'],
                    ['form' => 'was', 'text' => 'ἦν'],
                    ['form' => 'en', 'text' => 'ἐν'],
                    ['form' => 'arche', 'text' => 'ἀρχῇ'],
                    ['form' => 'pros', 'text' => 'πρὸς'],
                    ['form' => 'ton', 'text' => 'τὸν'],
                    ['form' => 'theon', 'text' => 'Θεόν.'],
                ],
            ],
        ];
    }

    /**
     * The steps that build up the first verse word by word. The hunt lists the word forms to be found.
     *
     * @return list<array{title: string, task: string, hunt: list<string>, words: list<string>, notes: list<string>, letters: list<array{sign: string, name: string, sound: string}>, phrase: array{text: string, reading: string, meaning: string}}>
     */
    public function steps(): array
    {
        return [
            [
                'title' => 'Az első szó',
                'task' => 'Az 1. versben háromszor szerepel egy szó, amelynek a kezdőbetűje háztetőre hasonlít: Λ. Keresd meg mindhármat!',
                'hunt' => ['logos'],
                'words' => ['logos'],
                'notes' => [
                    'Ismerős lehet innen: logika, dialógus.',
                    'A szó végén az sz betű alakja más: ς.',
                ],
                'letters' => [
                    ['sign' => 'Λ λ', 'name' => 'lambda', 'sound' => 'l'],
                    ['sign' => 'Ο ο', 'name' => 'omikron', 'sound' => 'o'],
                    ['sign' => 'Γ γ', 'name' => 'gamma', 'sound' => 'g'],
                    ['sign' => 'Σ σ ς', 'name' => 'szigma', 'sound' => 'sz'],
                ],
                'phrase' => ['text' => 'Λόγος', 'reading' => 'logosz', 'meaning' => 'szó, ige'],
            ],
            [
                'title' => 'Mi áll előtte?',
                'task' => 'Az 1. versben minden Λόγος előtt ugyanaz az egybetűs szó áll. Keresd meg mindhármat!',
                'hunt' => ['ho'],
                'words' => ['ho'],
                'notes' => [
                    'A betűt már ismered. A fölötte álló kis jel (῾) a h hang.',
                    'Ha a jel a másik irányba fordul (᾿), nincs hangja.',
                    'A többi ékezet azt mutatja, melyik szótag hangsúlyos.',
                ],
                'letters' => [],
                'phrase' => ['text' => 'ὁ Λόγος', 'reading' => 'ho logosz', 'meaning' => 'az Ige'],
            ],
            [
                'title' => 'Két hasonló szó',
                'task' => 'A két versben négyszer szerepel az ἦν szó. Keresd meg mind a négyet! Vigyázz, van egy hozzá nagyon hasonló is.',
                'hunt' => ['was'],
                'words' => ['was', 'en'],
                'notes' => [
                    'Csak az első betűjük más: az η hosszú é, az ε rövid e.',
                    'A ν hangja n, bár v-nek látszik.',
                ],
                'letters' => [
                    ['sign' => 'Η η', 'name' => 'éta', 'sound' => 'é'],
                    ['sign' => 'Ε ε', 'name' => 'epszilon', 'sound' => 'e'],
                    ['sign' => 'Ν ν', 'name' => 'nű', 'sound' => 'n'],
                ],
                'phrase' => ['text' => 'ἦν ὁ Λόγος', 'reading' => 'én ho logosz', 'meaning' => 'volt az Ige'],
            ],
            [
                'title' => 'A kapocs',
                'task' => 'Az 1. vers három részből áll. A 2. és a 3. rész ugyanazzal a szóval kezdődik. Keresd meg mindkettőt!',
                'hunt' => ['kai'],
                'words' => ['kai'],
                'notes' => [
                    'Ez az Újszövetség egyik leggyakoribb szava.',
                    'Az α rövid á, de az átírásban sima a-val írjuk: arkhé.',
                    'Az α és az ι itt összeolvad: αι együtt áj.',
                ],
                'letters' => [
                    ['sign' => 'Κ κ', 'name' => 'kappa', 'sound' => 'k'],
                    ['sign' => 'Α α', 'name' => 'alfa', 'sound' => 'a (rövid á)'],
                    ['sign' => 'Ι ι', 'name' => 'ióta', 'sound' => 'i'],
                ],
                'phrase' => ['text' => 'καὶ ὁ Λόγος ἦν', 'reading' => 'káj ho logosz én', 'meaning' => 'és az Ige volt'],
            ],
            [
                'title' => 'Áthúzott kör',
                'task' => 'A két versben háromszor szerepel egy szó, amelynek a kezdőbetűje középen áthúzott kör: Θ. Keresd meg mindhármat!',
                'hunt' => ['theos', 'theon'],
                'words' => ['theos'],
                'notes' => [
                    'Ismerős lehet innen: teológia.',
                    'A θ hehezetes t: a t után egy kis h is hallatszik.',
                    'A három közül kettőnek más a vége. Erre hamarosan visszatérünk.',
                ],
                'letters' => [
                    ['sign' => 'Θ θ', 'name' => 'théta', 'sound' => 'th'],
                ],
                'phrase' => ['text' => 'Θεὸς ἦν ὁ Λόγος', 'reading' => 'theosz én ho logosz', 'meaning' => 'Isten volt az Ige'],
            ],
            [
                'title' => 'Valaki felé',
                'task' => 'A két versben kétszer szerepel egymás után ez a három szó: πρὸς τὸν Θεόν. Keresd meg mind a hat szót!',
                'hunt' => ['pros', 'ton', 'theon'],
                'words' => ['pros', 'ton', 'theon'],
                'notes' => [
                    'A ρ hangja r, bár p-nek látszik. A p betűje a π.',
                    'A πρὸς azt is jelenti: valaki felé fordulva. Magyarul itt így mondjuk: Istennél.',
                ],
                'letters' => [
                    ['sign' => 'Π π', 'name' => 'pí', 'sound' => 'p'],
                    ['sign' => 'Ρ ρ', 'name' => 'ró', 'sound' => 'r'],
                    ['sign' => 'Τ τ', 'name' => 'tau', 'sound' => 't'],
                ],
                'phrase' => ['text' => 'ὁ Λόγος ἦν πρὸς τὸν Θεόν', 'reading' => 'ho logosz én prosz ton theon', 'meaning' => 'az Ige Istennél volt'],
            ],
            [
                'title' => 'Kezdetben',
                'task' => 'Az 1. versben egyetlen szót nem ismersz még. Melyik az? A 2. versben is megtalálod.',
                'hunt' => ['arche'],
                'words' => ['arche'],
                'notes' => [
                    'Ismerős lehet innen: archaikus, archeológia.',
                    'A χ hehezetes k: a k után egy kis h is hallatszik. A Χριστός (Krisztus) szó elején alig vehető észre.',
                    'Az utolsó betű alatti kis vonalat nem ejtjük ki.',
                    'Az ἐν ἀρχῇ együtt: kezdetben.',
                ],
                'letters' => [
                    ['sign' => 'Χ χ', 'name' => 'khí', 'sound' => 'kh'],
                ],
                'phrase' => [
                    'text' => 'Ἐν ἀρχῇ ἦν ὁ Λόγος, καὶ ὁ Λόγος ἦν πρὸς τὸν Θεόν, καὶ Θεὸς ἦν ὁ Λόγος.',
                    'reading' => 'en arkhé én ho logosz, káj ho logosz én prosz ton theon, káj theosz én ho logosz',
                    'meaning' => 'Kezdetben volt az Ige, és az Ige Istennél volt, és Isten volt az Ige.',
                ],
            ],
        ];
    }

    /**
     * The second verse, which has a single new word.
     *
     * @return array{word: string, letters: list<array{sign: string, name: string, sound: string}>, phrase: array{text: string, reading: string, meaning: string}}
     */
    public function aloneStep(): array
    {
        return [
            'word' => 'houtos',
            'letters' => [
                ['sign' => 'Υ υ', 'name' => 'üpszilon', 'sound' => 'ü; ου együtt ú'],
            ],
            'phrase' => [
                'text' => 'Οὗτος ἦν ἐν ἀρχῇ πρὸς τὸν Θεόν.',
                'reading' => 'hútosz én en arkhé prosz ton theon',
                'meaning' => 'Ő volt kezdetben Istennél.',
            ],
        ];
    }

    /**
     * Words and sentences from elsewhere, written only with the letters of the lesson.
     *
     * @return list<array{text: string, reading: string, meaning: string, source?: string}>
     */
    public function gifts(): array
    {
        return [
            ['text' => 'Χριστός', 'reading' => 'khrisztosz', 'meaning' => 'Krisztus'],
            ['text' => 'πίστις, ἐλπίς, ἀγάπη', 'reading' => 'pisztisz, elpisz, agapé', 'meaning' => 'hit, remény, szeretet', 'source' => '1Kor 13,13'],
            ['text' => 'Ὁ Θεὸς ἀγάπη ἐστίν', 'reading' => 'ho theosz agapé esztin', 'meaning' => 'Isten szeretet', 'source' => '1Jn 4,16'],
        ];
    }
}

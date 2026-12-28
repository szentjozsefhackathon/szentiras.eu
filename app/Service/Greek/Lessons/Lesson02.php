<?php

namespace SzentirasHu\Service\Greek\Lessons;

/**
 * John 1:4-5. Verse 3 is left out: it is the hardest of the prologue and nothing in it leads to John 20.
 *
 * @phpstan-import-type Lesson from \SzentirasHu\Service\Greek\GreekReadingCourse
 */
class Lesson02
{
    /**
     * @return Lesson
     */
    public function content(): array
    {
        return [
            'title' => 'Világosság a sötétségben',
            'reference' => 'Jn 1,4–5',
            'intro' => 'Folytatjuk János evangéliumát a 4. verssel. Tizennégy új szót és négy új betűt tanulsz, a végén pedig egy egész verset olvasol el és értesz meg egyedül.',
            'teaser' => 'Görög nyelvlecke kezdőknek: világosság és sötétség János evangéliumának 4. és 5. versében.',
            'recall' => [
                'text' => 'Ἐν ἀρχῇ ἦν ὁ Λόγος, καὶ ὁ Λόγος ἦν πρὸς τὸν Θεόν, καὶ Θεὸς ἦν ὁ Λόγος.',
                'reading' => 'en arkhé én ho logosz, káj ho logosz én prosz ton theon, káj theosz én ho logosz',
                'meaning' => 'Kezdetben volt az Ige, és az Ige Istennél volt, és Isten volt az Ige.',
            ],
            'listen' => 'Az Igéről van szó: Benne élet volt, és az élet volt az emberek világossága. A világosság a sötétségben világít…',
            'words' => [
                'en' => ['text' => 'ἐν', 'reading' => 'en', 'meaning' => '-ban, -ben'],
                'auto_dat' => ['text' => 'αὐτῷ', 'reading' => 'autó', 'meaning' => 'ő (itt: benne)'],
                'zoe' => ['text' => 'ζωὴ', 'reading' => 'zóé', 'meaning' => 'élet'],
                'was' => ['text' => 'ἦν', 'reading' => 'én', 'meaning' => 'volt'],
                'kai' => ['text' => 'καὶ', 'reading' => 'káj', 'meaning' => 'és'],
                'he' => ['text' => 'ἡ', 'reading' => 'hé', 'meaning' => 'a, az'],
                'to' => ['text' => 'τὸ', 'reading' => 'to', 'meaning' => 'a, az'],
                'phos' => ['text' => 'φῶς', 'reading' => 'fósz', 'meaning' => 'világosság, fény'],
                'ton_pl' => ['text' => 'τῶν', 'reading' => 'tón', 'meaning' => 'a, az (itt: többeké)'],
                'anthropon' => ['text' => 'ἀνθρώπων', 'reading' => 'anthrópón', 'meaning' => 'embereké'],
                'te' => ['text' => 'τῇ', 'reading' => 'té', 'meaning' => 'a, az'],
                'skotia_dat' => ['text' => 'σκοτίᾳ', 'reading' => 'szkotia', 'meaning' => 'sötétség'],
                'phainei' => ['text' => 'φαίνει', 'reading' => 'fájnej', 'meaning' => 'világít, ragyog'],
                'skotia' => ['text' => 'σκοτία', 'reading' => 'szkotia', 'meaning' => 'sötétség'],
                'auto' => ['text' => 'αὐτὸ', 'reading' => 'auto', 'meaning' => 'azt'],
                'ou' => ['text' => 'οὐ', 'reading' => 'ú', 'meaning' => 'nem'],
                'katelaben' => ['text' => 'κατέλαβεν', 'reading' => 'katelaben', 'meaning' => 'megragadta'],
            ],
            'verses' => [
                4 => [
                    [
                        ['form' => 'en', 'text' => 'ἐν'],
                        ['form' => 'auto_dat', 'text' => 'αὐτῷ'],
                        ['form' => 'zoe', 'text' => 'ζωὴ'],
                        ['form' => 'was', 'text' => 'ἦν,'],
                    ],
                    [
                        ['form' => 'kai', 'text' => 'καὶ'],
                        ['form' => 'he', 'text' => 'ἡ'],
                        ['form' => 'zoe', 'text' => 'ζωὴ'],
                        ['form' => 'was', 'text' => 'ἦν'],
                        ['form' => 'to', 'text' => 'τὸ'],
                        ['form' => 'phos', 'text' => 'φῶς'],
                        ['form' => 'ton_pl', 'text' => 'τῶν'],
                        ['form' => 'anthropon', 'text' => 'ἀνθρώπων·'],
                    ],
                ],
                5 => [
                    [
                        ['form' => 'kai', 'text' => 'καὶ'],
                        ['form' => 'to', 'text' => 'τὸ'],
                        ['form' => 'phos', 'text' => 'φῶς'],
                        ['form' => 'en', 'text' => 'ἐν'],
                        ['form' => 'te', 'text' => 'τῇ'],
                        ['form' => 'skotia_dat', 'text' => 'σκοτίᾳ'],
                        ['form' => 'phainei', 'text' => 'φαίνει,'],
                    ],
                    [
                        ['form' => 'kai', 'text' => 'καὶ'],
                        ['form' => 'he', 'text' => 'ἡ'],
                        ['form' => 'skotia', 'text' => 'σκοτία'],
                        ['form' => 'auto', 'text' => 'αὐτὸ'],
                        ['form' => 'ou', 'text' => 'οὐ'],
                        ['form' => 'katelaben', 'text' => 'κατέλαβεν.'],
                    ],
                ],
            ],
            'steps' => [
                [
                    'title' => 'Régi ismerősök',
                    'task' => 'Három szót már ismersz ebből a szövegből: καὶ, ἐν, ἦν. Együtt hétszer fordulnak elő. Keresd meg mind a hetet!',
                    'hunt' => ['kai', 'en', 'was'],
                    'count' => 7,
                    'words' => ['kai', 'en', 'was'],
                    'notes' => [
                        'A 25 szóból hét már a tiéd.',
                    ],
                    'letters' => [],
                    'phrase' => null,
                ],
                [
                    'title' => 'Élet',
                    'task' => 'A 4. versben kétszer szerepel egy szó, amely új betűvel kezdődik: ζ. Másodszor egy egybetűs szó áll előtte. Keresd meg mindkét ζωὴ szót!',
                    'hunt' => ['zoe'],
                    'count' => 2,
                    'words' => ['zoe', 'he'],
                    'notes' => [
                        'Ismerős lehet innen: a Zoé név, amely életet jelent.',
                        'Az ω hosszú ó, az ο rövid o.',
                        'A ἡ az η betű a h jelével.',
                    ],
                    'letters' => [
                        ['sign' => 'Ζ ζ', 'name' => 'dzéta', 'sound' => 'z'],
                        ['sign' => 'Ω ω', 'name' => 'ómega', 'sound' => 'ó'],
                    ],
                    'phrase' => [
                        'text' => 'καὶ ἡ ζωὴ ἦν',
                        'reading' => 'káj hé zóé én',
                        'meaning' => 'és az élet volt',
                    ],
                ],
                [
                    'title' => 'Világosság',
                    'task' => 'Megint egy új betű: φ. Az egyik φ-vel kezdődő szó kétszer szerepel, és ς a vége. Keresd meg mindkettőt!',
                    'hunt' => ['phos'],
                    'count' => 2,
                    'words' => ['to', 'phos'],
                    'notes' => [
                        'Ismerős lehet innen: fotó, foszfor.',
                        'A τὸ mindkétszer előtte áll. Ez is azt jelenti: a, az.',
                    ],
                    'letters' => [
                        ['sign' => 'Φ φ', 'name' => 'fí', 'sound' => 'f'],
                    ],
                    'phrase' => [
                        'text' => 'ἡ ζωὴ ἦν τὸ φῶς',
                        'reading' => 'hé zóé én to fósz',
                        'meaning' => 'az élet volt a világosság',
                    ],
                ],
                [
                    'title' => 'Az embereké',
                    'task' => 'A 4. vers végén két egymás melletti szó ugyanúgy végződik: -ων. Keresd meg mindkettőt!',
                    'hunt' => ['ton_pl', 'anthropon'],
                    'count' => 2,
                    'words' => ['ton_pl', 'anthropon'],
                    'notes' => [
                        'Ismerős lehet innen: antropológia, az emberrel foglalkozó tudomány.',
                        'Az -ων végződés itt azt jelzi, hogy valami többeké: τῶν ἀνθρώπων – az embereké.',
                    ],
                    'letters' => [],
                    'phrase' => [
                        'text' => 'τὸ φῶς τῶν ἀνθρώπων',
                        'reading' => 'to fósz tón anthrópón',
                        'meaning' => 'az emberek világossága',
                    ],
                ],
                [
                    'title' => 'Két autó',
                    'task' => 'A két versben van két majdnem egyforma szó, mindkettő így kezdődik: αὐτ-. Keresd meg mindkettőt!',
                    'hunt' => ['auto_dat', 'auto'],
                    'count' => 2,
                    'words' => ['auto_dat', 'auto'],
                    'notes' => [
                        'Az αυ együtt au.',
                        'Jól hallod: autó. A mi szavunk is innen ered: az autó „magától” megy.',
                        'Az ἐν αὐτῷ együtt: benne. Az αὐτὸ: azt.',
                    ],
                    'letters' => [],
                    'phrase' => [
                        'text' => 'ἐν αὐτῷ ζωὴ ἦν, καὶ ἡ ζωὴ ἦν τὸ φῶς τῶν ἀνθρώπων',
                        'reading' => 'en autó zóé én, káj hé zóé én to fósz tón anthrópón',
                        'meaning' => 'Benne élet volt, és az élet volt az emberek világossága.',
                    ],
                ],
                [
                    'title' => 'Sötétség',
                    'task' => 'Az 5. versben kétszer szerepel egy szó, amely így kezdődik: σκ-. Egyszer a vége alatt is van egy kis vonal. Keresd meg mindkettőt!',
                    'hunt' => ['skotia_dat', 'skotia'],
                    'count' => 2,
                    'words' => ['te', 'skotia_dat', 'skotia'],
                    'notes' => [
                        'A kis vonalat most sem ejtjük ki. Ugyanilyen volt az ἐν ἀρχῇ végén.',
                        'Az ἐν τῇ σκοτίᾳ együtt: a sötétségben.',
                    ],
                    'letters' => [],
                    'phrase' => [
                        'text' => 'τὸ φῶς ἐν τῇ σκοτίᾳ',
                        'reading' => 'to fósz en té szkotia',
                        'meaning' => 'a világosság a sötétségben',
                    ],
                ],
                [
                    'title' => 'Világít',
                    'task' => 'Az 5. versben van még egy φ-vel kezdődő szó, amelyet nem ismersz. Keresd meg!',
                    'hunt' => ['phainei'],
                    'count' => 1,
                    'words' => ['phainei'],
                    'notes' => [
                        'Az αι együtt áj, az ει együtt ej.',
                    ],
                    'letters' => [],
                    'phrase' => [
                        'text' => 'καὶ τὸ φῶς ἐν τῇ σκοτίᾳ φαίνει',
                        'reading' => 'káj to fósz en té szkotia fájnej',
                        'meaning' => 'és a világosság a sötétségben világít',
                    ],
                ],
                [
                    'title' => 'Nem ragadta meg',
                    'task' => 'Már csak két szó halvány a szövegben, az utolsó kettő. Keresd meg őket!',
                    'hunt' => ['ou', 'katelaben'],
                    'count' => 2,
                    'words' => ['ou', 'katelaben'],
                    'notes' => [
                        'Az οὐ tagadás: nem. Magyarul is előtte áll annak, amit tagad.',
                        'A κατέλαβεν kettős értelmű: aki megragad valamit, az megérti, de le is győzheti. A sötétség egyikre sem volt képes.',
                    ],
                    'letters' => [
                        ['sign' => 'Β β', 'name' => 'béta', 'sound' => 'b'],
                    ],
                    'phrase' => [
                        'text' => 'ἡ σκοτία αὐτὸ οὐ κατέλαβεν',
                        'reading' => 'hé szkotia auto ú katelaben',
                        'meaning' => 'a sötétség nem ragadta meg',
                    ],
                ],
            ],
            'notice' => [
                'examples' => ['*ὁ* Λόγος', '*ἡ* ζωή, *ἡ* σκοτία', '*τὸ* φῶς'],
                'question' => 'Mindhárom kis szó ugyanazt jelenti magyarul. Mit? És mitől függ, melyik áll a szó előtt?',
                'answer' => [
                    'Mindhárom ezt jelenti: a, az. Hogy melyik kell, az a mögötte álló szón múlik: a Λόγος mindig ὁ, a ζωή mindig ἡ, a φῶς mindig τό.',
                    'Ennek a jelenségnek már nevet is adhatunk: nyelvtani nem. A ὁ a hímnem, a ἡ a nőnem, a τό a semlegesnem jele. Érdemes a szót mindig a kis szavával együtt megjegyezni.',
                ],
            ],
            'alone' => [
                'task' => 'Az 5. vers minden szavát ismered már.',
                'words' => [],
                'letters' => [],
                'phrase' => [
                    'text' => 'καὶ τὸ φῶς ἐν τῇ σκοτίᾳ φαίνει, καὶ ἡ σκοτία αὐτὸ οὐ κατέλαβεν.',
                    'reading' => 'káj to fósz en té szkotia fájnej, káj hé szkotia auto ú katelaben',
                    'meaning' => 'És a világosság a sötétségben világít, és a sötétség nem ragadta meg.',
                ],
            ],
            'questions' => [
                [
                    'question' => 'Mi volt az Igében?',
                    'accept' => ['zoe'],
                    'phrase' => ['text' => 'ζωή', 'reading' => 'zóé', 'meaning' => 'élet'],
                ],
                [
                    'question' => 'Kiknek a világossága volt az élet?',
                    'accept' => ['ton_pl', 'anthropon'],
                    'phrase' => ['text' => 'τῶν ἀνθρώπων', 'reading' => 'tón anthrópón', 'meaning' => 'az embereké'],
                ],
                [
                    'question' => 'Hol világít a világosság?',
                    'accept' => ['en', 'te', 'skotia_dat'],
                    'phrase' => ['text' => 'ἐν τῇ σκοτίᾳ', 'reading' => 'en té szkotia', 'meaning' => 'a sötétségben'],
                ],
                [
                    'question' => 'Mi nem ragadta meg a világosságot?',
                    'accept' => ['skotia'],
                    'phrase' => ['text' => 'ἡ σκοτία', 'reading' => 'hé szkotia', 'meaning' => 'a sötétség'],
                ],
            ],
            'gifts' => [
                ['text' => 'Ἰησοῦς Χριστός', 'reading' => 'iészúsz khrisztosz', 'meaning' => 'Jézus Krisztus'],
                ['text' => 'Ζαχαρίας', 'reading' => 'zakhariasz', 'meaning' => 'Zakariás'],
                ['text' => 'ὁ Θεὸς φῶς ἐστιν καὶ σκοτία ἐν αὐτῷ οὐκ ἔστιν', 'reading' => 'ho theosz fósz esztin káj szkotia en autó úk esztin', 'meaning' => 'Isten világosság, és sötétség nincs benne', 'source' => '1Jn 1,5'],
            ],
        ];
    }
}

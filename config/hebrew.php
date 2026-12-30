<?php

/*
 | The Hebrew Old Testament (Westminster Leningrad Codex) with the lemmas and morphology
 | of the Open Scriptures Hebrew Bible. The text covers the Hebrew canon only.
 */

return [
    // Shows the links to the Hebrew pages and lets search engines index them. While it is off,
    // the pages can still be opened by their address once the text is imported.
    'enabled' => env('HEBREW_ENABLED', false),

    // Pinned to a commit, so that every import gives the same text.
    'text_url' => env('HEBREW_TEXT_URL', 'https://raw.githubusercontent.com/openscriptures/morphhb/db6c5c9b46b8f39346f10915ddb1a70dcd429901/wlc'),
    'lexicon_url' => env('HEBREW_LEXICON_URL', 'https://raw.githubusercontent.com/openscriptures/HebrewLexicon/21c9add13bc727d3a951361778e97e3ff7afd1ce/LexicalIndex.xml'),

    // OSIS file name => USX code
    'books' => [
        'Gen' => 'GEN', 'Exod' => 'EXO', 'Lev' => 'LEV', 'Num' => 'NUM', 'Deut' => 'DEU',
        'Josh' => 'JOS', 'Judg' => 'JDG', 'Ruth' => 'RUT', '1Sam' => '1SA', '2Sam' => '2SA',
        '1Kgs' => '1KI', '2Kgs' => '2KI', '1Chr' => '1CH', '2Chr' => '2CH', 'Ezra' => 'EZR',
        'Neh' => 'NEH', 'Esth' => 'EST', 'Job' => 'JOB', 'Ps' => 'PSA', 'Prov' => 'PRO',
        'Eccl' => 'ECC', 'Song' => 'SNG', 'Isa' => 'ISA', 'Jer' => 'JER', 'Lam' => 'LAM',
        'Ezek' => 'EZK', 'Dan' => 'DAN', 'Hos' => 'HOS', 'Joel' => 'JOL', 'Amos' => 'AMO',
        'Obad' => 'OBA', 'Jonah' => 'JON', 'Mic' => 'MIC', 'Nah' => 'NAM', 'Hab' => 'HAB',
        'Zeph' => 'ZEP', 'Hag' => 'HAG', 'Zech' => 'ZEC', 'Mal' => 'MAL',
    ],

    // The one-letter lemmas of the prefixes, which have no Strong number.
    'prefixes' => [
        'b' => ['lemma' => 'בְּ', 'meaning' => '-ban, -ben; által'],
        'c' => ['lemma' => 'וְ', 'meaning' => 'és, de'],
        'd' => ['lemma' => 'הַ', 'meaning' => 'a, az'],
        'i' => ['lemma' => 'הֲ', 'meaning' => '-e? (kérdőszócska)'],
        'k' => ['lemma' => 'כְּ', 'meaning' => 'mint, szerint'],
        'l' => ['lemma' => 'לְ', 'meaning' => '-nak, -nek; -hoz, -hez'],
        'm' => ['lemma' => 'מִן', 'meaning' => '-ból, -ből; -tól, -től'],
        's' => ['lemma' => 'שֶׁ', 'meaning' => 'aki, amely; hogy'],
    ],

    // The first and last chapters of the poetic parts, which are printed with a new line for every verse.
    'poetic_chapters' => [
        'JOB' => [3, 41],
        'PSA' => [1, 150],
        'PRO' => [1, 31],
    ],

    // The passages linked from the landing page, because people search for them in Hebrew.
    'known_passages' => [
        ['usx' => 'GEN', 'place' => '1', 'title' => 'A teremtés héberül (Ter 1)'],
        ['usx' => 'EXO', 'place' => '20,2-17', 'title' => 'A tízparancsolat héberül (Kiv 20,2–17)'],
        ['usx' => 'NUM', 'place' => '6,24-26', 'title' => 'Az ároni áldás héberül (Szám 6,24–26)'],
        ['usx' => 'PSA', 'place' => '23', 'title' => 'A 23. zsoltár héberül'],
        ['usx' => 'PSA', 'place' => '119', 'title' => 'A 119. zsoltár héberül'],
    ],

    // The translations that number their verses like the Hebrew text. KG and KAL are left out on
    // purpose: their numbering differs in many places, so the wrong verses would be paired.
    // Exceptions per "USX chapter": [first verse, last verse, offset to the Hebrew number], where
    // a null offset marks verses that are missing from the Hebrew text.
    'versification' => [
        'SZIT' => [
            'DAN 3' => [[24, 90, null], [91, 100, -67]],
        ],
        'KNB' => [
            'DAN 3' => [[24, 90, null], [91, 100, -67]],
            'NEH 7' => [[68, 68, null], [69, 72, -1]],
        ],
        'RUF' => [],
    ],
];

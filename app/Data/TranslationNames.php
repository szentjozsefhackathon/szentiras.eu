<?php

namespace SzentirasHu\Data;

/**
 * The names under which the menu and the translation switcher offer the texts, in the order of the lists.
 */
class TranslationNames
{
    public const ORIGINAL_LANGUAGES = 'Eredeti nyelven';

    /**
     * @var array<string, array<string, array{name: string, title: string}>> name of the group => abbreviation => names
     */
    public const GROUPS = [
        'Katolikus' => [
            'KNB' => ['name' => 'Káldi-Neovulgáta', 'title' => 'Káldi-Neovulgáta'],
            'SZIT' => ['name' => 'Szent István Társulat', 'title' => 'Szent István Társulati Biblia'],
            'BD' => ['name' => 'Békés–Dalos', 'title' => 'Békés-Dalos Újszövetségi Szentírás'],
            'STL' => ['name' => 'Simon Tamás László', 'title' => 'Simon Tamás László Újszövetség-fordítása'],
            'KAL' => ['name' => 'Káldi–Tárkányi', 'title' => 'Káldi–Tárkányi Biblia (1865)'],
        ],
        'Protestáns' => [
            'RUF' => ['name' => 'Újfordítású Biblia', 'title' => 'Magyar Bibliatársulat Újfordítású Bibliája 2014'],
            'KG' => ['name' => 'Károli Gáspár', 'title' => 'Károli Gáspár revideált fordítása'],
        ],
        self::ORIGINAL_LANGUAGES => [
            'GNT' => ['name' => 'Görög Újszövetség', 'title' => 'Görög Újszövetség, szavanként magyarázva'],
            'WLC' => ['name' => 'Héber Biblia', 'title' => 'Héber Biblia, szavanként magyarázva'],
        ],
    ];

    /**
     * The short name of a text, its abbreviation if it has none.
     */
    public static function nameOf(string $abbrev): string
    {
        return array_merge(...array_values(self::GROUPS))[$abbrev]['name'] ?? $abbrev;
    }

    /**
     * Sorts the links of the translation switcher into the groups. A text without a name of its own is
     * listed by its abbreviation at the end.
     *
     * @param  list<array{id: ?int, link: string, abbrev: string, comparable: bool}>  $links
     * @return list<array{name: string, items: list<array{link: string, abbrev: string, comparable: bool, name: string, title: string}>}>
     */
    public static function groupLinks(array $links): array
    {
        $linksByAbbrev = array_column($links, null, 'abbrev');
        $groups = [];
        foreach ([...self::GROUPS, 'Egyéb' => array_diff_key($linksByAbbrev, ...array_values(self::GROUPS))] as $groupName => $texts) {
            $items = [];
            foreach ($texts as $abbrev => $names) {
                if (isset($linksByAbbrev[$abbrev])) {
                    $link = $linksByAbbrev[$abbrev];
                    $items[] = [
                        'link' => '/'.ltrim($link['link'], '/'),
                        'abbrev' => $link['abbrev'],
                        'comparable' => $link['comparable'],
                        'name' => $names['name'] ?? $link['abbrev'],
                        'title' => $names['title'] ?? $link['abbrev'],
                    ];
                }
            }
            if ($items !== []) {
                $groups[] = ['name' => $groupName, 'items' => $items];
            }
        }

        return $groups;
    }
}

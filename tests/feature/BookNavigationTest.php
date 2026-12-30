<?php

namespace SzentirasHu\Test;

use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Entity\Translation;
use SzentirasHu\Data\Enum\BookGroup;
use SzentirasHu\Data\UsxCodes;
use SzentirasHu\Test\Common\FastDatabaseTestCase;

class BookNavigationTest extends FastDatabaseTestCase
{
    public function test_every_new_testament_book_and_the_46_old_testament_books_have_a_group(): void
    {
        foreach (UsxCodes::newTestamentUsx() as $usxCode) {
            $this->assertContains(BookGroup::fromUsxCode($usxCode), [BookGroup::Gospels, BookGroup::PaulineLetters, BookGroup::GeneralLetters], $usxCode);
        }

        $groupedOldTestamentBooks = array_filter(
            UsxCodes::oldTestamentUsx(),
            fn (string $usxCode): bool => in_array(BookGroup::fromUsxCode($usxCode), [BookGroup::Pentateuch, BookGroup::Historical, BookGroup::Wisdom, BookGroup::Prophets], true),
        );
        $this->assertCount(46, $groupedOldTestamentBooks);
        $this->assertSame(BookGroup::Other, BookGroup::fromUsxCode('3MA'));
        $this->assertSame(BookGroup::Other, BookGroup::fromUsxCode(null));
    }

    public function test_books_are_listed_in_groups_and_the_current_one_is_marked(): void
    {
        $books = collect([
            $this->book('1Makk', '1. Makkabeusok', '1MA', 1),
            $this->book('Ter', 'Teremtés', 'GEN', 1),
            $this->book('Mt', 'Máté', 'MAT', 0),
        ]);

        $html = view('bookNavigation', ['books' => $books, 'translationAbbrev' => 'SZIT', 'currentBook' => $books[1]])->render();

        $positions = array_map(
            fn (string $text): int|false => strpos($html, $text),
            ['Evangéliumok', 'href="/SZIT/Mt" title="Máté">', 'Mózes öt könyve', 'href="/SZIT/Ter" title="Teremtés" aria-current="true">', 'Történeti könyvek', 'href="/SZIT/1Makk"'],
        );
        $this->assertNotContains(false, $positions);
        $sortedPositions = $positions;
        sort($sortedPositions);
        $this->assertSame($sortedPositions, $positions);
        $this->assertSame(1, substr_count($html, 'aria-current'));
        $this->assertStringNotContainsString('Prófétai könyvek', $html);
    }

    public function test_nothing_is_shown_without_books(): void
    {
        $this->assertSame('', trim(view('bookNavigation', ['books' => collect(), 'translationAbbrev' => 'SZIT'])->render()));
    }

    public function test_translation_page_offers_every_way_to_reach_a_book(): void
    {
        $response = $this->get('/TESTTRANS');

        $response->assertOk();
        $response->assertSeeInOrder([
            'id="quickChapterSelector"',
            'href="/TESTTRANS?toc"',
            'class="book-navigation"',
            '<div class="home book-directory">',
            '<h2>Ószövetség</h2>',
            '<h3>Mózes öt könyve</h3>',
            '<a class="book-link" href="/TESTTRANS/Ter">',
        ], false);
        $response->assertDontSee('class="chapter-list"', false);
    }

    public function test_the_menu_lists_the_translations_and_is_a_sidebar_except_on_picture_pages(): void
    {
        $this->get('/TESTTRANS')
            ->assertSee('<body class="has-sidebar">', false)
            ->assertSeeInOrder(['class="site-sidebar"', 'href="/KNB"', 'href="/SZIT"', 'id="quickSearchForm"', 'class="site-content"'], false);

        $this->assertStringContainsString('{% block bodyClass %}{% endblock %}', file_get_contents(resource_path('views/famousPassages/pericope.twig')));
    }

    public function test_the_menu_groups_the_translations_and_has_the_passages_under_their_own_item(): void
    {
        $menu = view('navbar', ['translation' => (new Translation)->forceFill(['abbrev' => 'RUF'])])->render();

        $this->assertStringContainsString('<a class="dropdown-item active" href="/RUF" title="Magyar Bibliatársulat Újfordítású Bibliája 2014" aria-current="true">', $menu);
        $this->assertSame(1, substr_count($menu, 'aria-current="true"'));

        $this->get('/tervek')->assertOk()
            ->assertDontSee('aria-current="true"', false)
            ->assertSeeInOrder([
                'Katolikus</h6>', 'href="/KNB"', 'href="/SZIT"', 'href="/BD"', 'href="/STL"', 'href="/KAL"',
                'Protestáns</h6>', 'href="/RUF"', 'href="/KG"',
                'Eredeti nyelven</h6>', 'href="/GNT"',
                'Szakaszok</a>', 'href="'.route('famousPassages.index').'"', 'href="'.route('famousPassages.pictures').'"',
                'Olvasási tervek</a>', 'Játékok</a>', 'Honlapok</a>', 'Információk</a>',
                'menu-footer', 'href="/contact"',
            ], false);
        $this->get(route('tools.index'))->assertOk()->assertSee('<h1>Játékok</h1>', false);
        $this->get('/')->assertOk()->assertSee('Játékok')->assertDontSee('Eszközök');
    }

    public function test_the_hebrew_bible_has_its_code_in_the_menu(): void
    {
        config(['hebrew.enabled' => true]);

        $this->assertStringContainsString('<span class="translation-abbrev">WLC</span> <span>Héber Ószövetség</span>', view('navbar')->render());
    }

    public function test_table_of_contents_links_to_the_chapters_and_their_headings(): void
    {
        $headers = ['Ter' => ['headings' => [2 => [(object) ['gepi' => 'GEN_2_4', 'headingLevel' => 5, 'content' => 'A <a href="/x">paradicsom</a>']]]]];

        $html = view('textDisplay.bookDirectory', [
            'books' => collect([$this->book('Ter', 'Teremtés', 'GEN', 1), $this->book('Kiv', 'Kivonulás', 'EXO', 1)]),
            'translationAbbrev' => 'SZIT',
            'bookHeaders' => $headers,
            'toc' => true,
        ])->render();

        $this->assertStringContainsString('<a class="chapter-number" href="/SZIT/Ter2">2</a>', $html);
        $this->assertStringContainsString('<a href="/SZIT/Ter2#heading_GEN_2_4_5">A paradicsom</a>', $html);
        $this->assertSame(1, substr_count($html, 'class="chapter-list"'));
        $this->assertStringNotContainsString('Újszövetség', $html);
        $this->get('/TESTTRANS?toc')->assertOk()->assertSee('Csak könyvnevek');
    }

    private function book(string $abbrev, string $name, string $usxCode, int $oldTestament): Book
    {
        return new Book(['abbrev' => $abbrev, 'name' => $name, 'usx_code' => $usxCode, 'old_testament' => $oldTestament]);
    }
}

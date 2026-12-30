<?php

namespace SzentirasHu\Http\ViewComposers;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use SzentirasHu\Data\Entity\Book;
use SzentirasHu\Data\Enum\BookGroup;

/**
 * Sorts the books of the view into testaments, and within them into the parts of the Bible.
 */
class BookNavigationComposer
{
    public function compose(View $view): void
    {
        $books = collect($view->getData()['books'] ?? []);
        $testaments = [
            ['name' => 'Újszövetség', 'groups' => $this->groupBooks($books->filter(fn (Book $book): bool => ! $book->old_testament))],
            ['name' => 'Ószövetség', 'groups' => $this->groupBooks($books->filter(fn (Book $book): bool => (bool) $book->old_testament))],
        ];

        $view->with('testaments', array_filter($testaments, fn (array $testament): bool => $testament['groups'] !== []));
    }

    /**
     * @param  Collection<int, Book>  $books
     * @return list<array{group: BookGroup, books: Collection<int, Book>}>
     */
    private function groupBooks(Collection $books): array
    {
        $booksByGroup = $books->groupBy(fn (Book $book): string => BookGroup::fromUsxCode($book->usx_code)->value);
        $groups = [];
        foreach (BookGroup::cases() as $group) {
            if ($booksByGroup->has($group->value)) {
                $groups[] = ['group' => $group, 'books' => $booksByGroup->get($group->value)];
            }
        }

        return $groups;
    }
}

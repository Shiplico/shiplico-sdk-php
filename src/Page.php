<?php

namespace Shiplico;

/**
 * One page of a list. A "foreach" goes through this page, then asks for the next ones.
 *
 * @template T of object
 *
 * @implements \IteratorAggregate<int, T>
 */
final class Page implements \IteratorAggregate
{
    /**
     * @param list<T>                    $items      the items of this page only
     * @param int                        $totalItems the number of items in all the pages
     * @param (\Closure(): Page<T>)|null $next
     */
    public function __construct(
        public readonly array $items,
        public readonly int $totalItems,
        private readonly ?\Closure $next = null,
    ) {
    }

    /**
     * @return Page<T>|null
     */
    public function next(): ?self
    {
        return $this->next ? ($this->next)() : null;
    }

    /**
     * @return \Generator<int, T>
     */
    public function getIterator(): \Generator
    {
        for ($page = $this; null !== $page; $page = $page->next()) {
            foreach ($page->items as $item) {
                yield $item;
            }
        }
    }
}

<?php

declare(strict_types=1);

namespace Qwiktest;

/** One page of a list: `{ data, next_cursor }`. */
final class Page implements \IteratorAggregate, \Countable
{
    /**
     * @param list<array<string, mixed>> $data
     * @param \Closure(string): Page $load
     */
    public function __construct(public readonly array $data, public readonly ?string $nextCursor, private readonly \Closure $load)
    {
    }

    public function hasMore(): bool
    {
        return $this->nextCursor !== null;
    }

    /** The next page, or null on the last one. */
    public function nextPage(): ?Page
    {
        return $this->nextCursor === null ? null : ($this->load)($this->nextCursor);
    }

    /** @return \ArrayIterator<int, array<string, mixed>> */
    public function getIterator(): \ArrayIterator
    {
        return new \ArrayIterator($this->data);
    }

    public function count(): int
    {
        return count($this->data);
    }
}

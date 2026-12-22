<?php

declare(strict_types=1);

namespace Qwiktest;

/**
 * A list call. Nothing is fetched until you use it:
 *
 *     foreach ($qt->tests->list() as $test) { … }        every item, page after page
 *     $page = $qt->tests->list(['limit' => 50])->page();  one page ($page->data, $page->nextCursor, $page->nextPage())
 *
 * @implements \IteratorAggregate<int, array<string, mixed>>
 */
final class Paginator implements \IteratorAggregate
{
    /** @param \Closure(?string): array<string, mixed> $fetch */
    public function __construct(private readonly \Closure $fetch, private readonly ?string $cursor = null)
    {
    }

    /** The first page (or the one at the cursor you passed in the query). */
    public function page(): Page
    {
        return $this->load($this->cursor);
    }

    private function load(?string $cursor): Page
    {
        $body = ($this->fetch)($cursor);
        $data = $body['data'] ?? [];
        $next = $body['next_cursor'] ?? null;
        return new Page(is_array($data) ? array_values($data) : [], is_string($next) && $next !== '' ? $next : null, fn (string $c): Page => $this->load($c));
    }

    /** @return \Generator<int, Page> every page in turn */
    public function pages(): \Generator
    {
        $page = $this->page();
        while ($page !== null) {
            yield $page;
            $page = $page->nextPage();
        }
    }

    /** @return \Generator<int, array<string, mixed>> */
    public function getIterator(): \Generator
    {
        foreach ($this->pages() as $page) {
            foreach ($page->data as $item) {
                yield $item;
            }
        }
    }

    /**
     * Every item in one array. $max stops early (default 10,000) so a huge list cannot exhaust memory by mistake.
     *
     * @return list<array<string, mixed>>
     */
    public function toArray(int $max = 10_000): array
    {
        $out = [];
        if ($max <= 0) {
            return $out;
        }
        foreach ($this as $item) {
            $out[] = $item;
            if (count($out) >= $max) {
                break;
            }
        }
        return $out;
    }
}

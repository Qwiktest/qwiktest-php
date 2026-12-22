<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use PHPUnit\Framework\TestCase;
use Qwiktest\Tests\FakeTransport as F;

final class PaginationTest extends TestCase
{
    private function threePages(): F
    {
        return new F(
            F::json(['data' => [['id' => 1], ['id' => 2]], 'next_cursor' => 'c2']),
            F::json(['data' => [['id' => 3]], 'next_cursor' => 'c3']),
            F::json(['data' => [['id' => 4]], 'next_cursor' => null]),
        );
    }

    public function testIteratesEveryPageAndPassesTheQuery(): void
    {
        $fake = $this->threePages();
        $ids = [];
        foreach ($fake->client()->tests->list(['status' => 'published', 'limit' => 2]) as $test) {
            $ids[] = $test['id'];
        }
        $this->assertSame([1, 2, 3, 4], $ids);
        $this->assertSame([[], ['cursor' => 'c2'], ['cursor' => 'c3']], array_map(fn ($r) => array_diff_key($r['query'], ['status' => 1, 'limit' => 1]), $fake->requests));
        foreach ($fake->requests as $request) {
            $this->assertSame('published', $request['query']['status']);
            $this->assertSame('2', $request['query']['limit']);
        }
    }

    public function testNothingIsFetchedUntilUsed(): void
    {
        $fake = $this->threePages();
        $paginator = $fake->client()->attempts->list(['test_id' => 'tst_1']);
        $this->assertCount(0, $fake->requests);
        $page = $paginator->page();
        $this->assertCount(1, $fake->requests);
        $this->assertSame('c2', $page->nextCursor);
        $this->assertTrue($page->hasMore());
        $this->assertCount(2, $page);
        $second = $page->nextPage();
        $this->assertSame([['id' => 3]], $second?->data);
        $third = $second?->nextPage();
        $this->assertFalse($third?->hasMore() ?? true);
        $this->assertNull($third?->nextPage());
    }

    public function testPagesToArrayMaxAndStartingCursor(): void
    {
        $fake = $this->threePages();
        $this->assertCount(3, iterator_to_array($fake->client()->enrollments->list()->pages(), false));
        $fake = $this->threePages();
        $this->assertSame([['id' => 1], ['id' => 2], ['id' => 3]], $fake->client()->students->list()->toArray(3));
        $this->assertCount(2, $fake->requests);
        $fake = $this->threePages();
        $fake->client()->tests->leaderboard('tst_1', ['cursor' => 'start'])->page();
        $this->assertSame('/v1/tests/tst_1/leaderboard', $fake->requests[0]['path']);
        $this->assertSame(['cursor' => 'start'], $fake->requests[0]['query']);
    }
}

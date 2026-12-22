<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->series->tests` */
final class SeriesTests extends Resource
{
    /**
     * Add tests to a series (at the end).
     *
     * POST /v1/series/{series_id}/tests · scope series:write
     *
     * @param string $seriesId series_id
     * @param array<string, mixed> $body SeriesTestsRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Series
     */
    public function add(string $seriesId, array $body = [], array $options = []): array
    {
        return $this->request('series.tests.add', [$seriesId], [], $body, $options);
    }

    /**
     * Take a test out of a series.
     *
     * DELETE /v1/series/{series_id}/tests/{test_id} · scope series:write
     *
     * @param string $seriesId series_id
     * @param string $testId test_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Series
     */
    public function remove(string $seriesId, string $testId, array $options = []): array
    {
        return $this->request('series.tests.remove', [$seriesId, $testId], [], null, $options);
    }
}

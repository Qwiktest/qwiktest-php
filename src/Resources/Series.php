<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->series` */
final class Series extends Resource
{
    public readonly SeriesTests $tests;

    public function __construct(\Qwiktest\Client $client)
    {
        parent::__construct($client);
        $this->tests = new SeriesTests($client);
    }

    /**
     * Test series.
     *
     * GET /v1/series · scope series:read
     *
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> SeriesList
     */
    public function list(array $options = []): array
    {
        return $this->request('series.list', [], [], null, $options);
    }

    /**
     * One test series.
     *
     * GET /v1/series/{series_id} · scope series:read
     *
     * @param string $seriesId series_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Series
     */
    public function get(string $seriesId, array $options = []): array
    {
        return $this->request('series.get', [$seriesId], [], null, $options);
    }

    /**
     * Make a test series (draft).
     *
     * POST /v1/series · scope series:write
     *
     * @param array<string, mixed> $body SeriesRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Series
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('series.create', [], [], $body, $options);
    }

    /**
     * Change a test series.
     *
     * PATCH /v1/series/{series_id} · scope series:write
     *
     * @param string $seriesId series_id
     * @param array<string, mixed> $body SeriesUpdateRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Series
     */
    public function update(string $seriesId, array $body = [], array $options = []): array
    {
        return $this->request('series.update', [$seriesId], [], $body, $options);
    }

    /**
     * Go live or pause.
     *
     * POST /v1/series/{series_id}/status · scope series:write
     *
     * @param string $seriesId series_id
     * @param array<string, mixed> $body SeriesStatusRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Series
     */
    public function setStatus(string $seriesId, array $body = [], array $options = []): array
    {
        return $this->request('series.setStatus', [$seriesId], [], $body, $options);
    }

    /**
     * A series' rank list.
     *
     * GET /v1/series/{series_id}/leaderboard · scope series:read
     *
     * @param string $seriesId series_id
     * @param array{page?: int} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> SeriesLeaderboard
     */
    public function leaderboard(string $seriesId, array $query = [], array $options = []): array
    {
        return $this->request('series.leaderboard', [$seriesId], $query, null, $options);
    }

    /**
     * One student's progress in a series.
     *
     * GET /v1/series/{series_id}/students/{student_id}/progress · scope series:read
     *
     * @param string $seriesId series_id
     * @param string $studentId student_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> SeriesProgress
     */
    public function progress(string $seriesId, string $studentId, array $options = []): array
    {
        return $this->request('series.progress', [$seriesId, $studentId], [], null, $options);
    }
}

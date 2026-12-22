<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->tests` */
final class Tests extends Resource
{
    public readonly TestsSections $sections;
    public readonly TestsQuestions $questions;

    public function __construct(\Qwiktest\Client $client)
    {
        parent::__construct($client);
        $this->sections = new TestsSections($client);
        $this->questions = new TestsQuestions($client);
    }

    /**
     * List tests (newest change first).
     *
     * GET /v1/tests · scope tests:read
     *
     * @param array{status?: 'draft'|'published'|'archived', updated_since?: string|\DateTimeInterface, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('tests.list', [], $query, $options);
    }

    /**
     * One test: name, duration, sections, marks, negative marking.
     *
     * GET /v1/tests/{test_id} · scope tests:read
     *
     * @param string $testId test_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Test
     */
    public function get(string $testId, array $options = []): array
    {
        return $this->request('tests.get', [$testId], [], null, $options);
    }

    /**
     * Make a test (blank, a copy, or from sections; optionally publish).
     *
     * POST /v1/tests · scope tests:write
     *
     * @param array<string, mixed> $body TestCreateRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> AuthoredTest
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('tests.create', [], [], $body, $options);
    }

    /**
     * Change a test's settings.
     *
     * PATCH /v1/tests/{test_id} · scope tests:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body TestUpdateRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> AuthoredTest
     */
    public function update(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.update', [$testId], [], $body, $options);
    }

    /**
     * Publish (or republish) a test.
     *
     * POST /v1/tests/{test_id}/publish · scope tests:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body TestPublishRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> AuthoredTest
     */
    public function publish(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.publish', [$testId], [], $body, $options);
    }

    /**
     * Show hidden results to students.
     *
     * POST /v1/tests/{test_id}/release-results · scope tests:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body ReleaseResultsRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> AuthoredTest
     */
    public function releaseResults(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.releaseResults', [$testId], [], $body, $options);
    }

    /**
     * Delete a draft test.
     *
     * DELETE /v1/tests/{test_id} · scope tests:write
     *
     * @param string $testId test_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> TestDeleted
     */
    public function delete(string $testId, array $options = []): array
    {
        return $this->request('tests.delete', [$testId], [], null, $options);
    }

    /**
     * A test's rank list (best first).
     *
     * GET /v1/tests/{test_id}/leaderboard · scope analytics:read
     *
     * @param string $testId test_id
     * @param array{limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function leaderboard(string $testId, array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('tests.leaderboard', [$testId], $query, $options);
    }

    /**
     * Class analytics: averages, spread, sections, topics, questions.
     *
     * GET /v1/tests/{test_id}/analytics · scope analytics:read
     *
     * @param string $testId test_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> TestAnalytics
     */
    public function analytics(string $testId, array $options = []): array
    {
        return $this->request('tests.analytics', [$testId], [], null, $options);
    }

    /**
     * Let students take a test again (up to 100 a call).
     *
     * POST /v1/tests/{test_id}/retest · scope tests:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body RetestRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> RetestResults
     */
    public function retest(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.retest', [$testId], [], $body, $options);
    }

    /**
     * Import paper (OMR) results for a test (up to 500 rows a call).
     *
     * POST /v1/tests/{test_id}/offline-results · scope results:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body OfflineResultsRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> OfflineResults
     */
    public function offlineResults(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.offlineResults', [$testId], [], $body, $options);
    }
}

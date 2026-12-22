<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->attempts` */
final class Attempts extends Resource
{
    /**
     * Attempts by student, test or series.
     *
     * GET /v1/attempts · scope attempts:read
     *
     * @param array{external_user_id?: string, test_id?: string, series_id?: string, status?: 'finished'|'in_progress'|'all', sort?: 'newest'|'oldest', since?: string|\DateTimeInterface, group_id?: string, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('attempts.list', [], $query, $options);
    }

    /**
     * One attempt: score, sections, questions, rank.
     *
     * GET /v1/attempts/{attempt_id} · scope attempts:read
     *
     * @param string $attemptId attempt_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Attempt
     */
    public function get(string $attemptId, array $options = []): array
    {
        return $this->request('attempts.get', [$attemptId], [], null, $options);
    }

    /**
     * An attempt's certificate.
     *
     * GET /v1/attempts/{attempt_id}/certificate · scope attempts:read
     *
     * @param string $attemptId attempt_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Certificate
     */
    public function certificate(string $attemptId, array $options = []): array
    {
        return $this->request('attempts.certificate', [$attemptId], [], null, $options);
    }

    /**
     * Give a student still writing more minutes.
     *
     * POST /v1/attempts/{attempt_id}/extra-time · scope tests:write
     *
     * @param string $attemptId attempt_id
     * @param array<string, mixed> $body ExtraTimeRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> AttemptAction
     */
    public function extraTime(string $attemptId, array $body = [], array $options = []): array
    {
        return $this->request('attempts.extraTime', [$attemptId], [], $body, $options);
    }

    /**
     * Open a finished paper again (answers kept).
     *
     * POST /v1/attempts/{attempt_id}/reopen · scope tests:write
     *
     * @param string $attemptId attempt_id
     * @param array<string, mixed> $body ReopenRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> AttemptAction
     */
    public function reopen(string $attemptId, array $body = [], array $options = []): array
    {
        return $this->request('attempts.reopen', [$attemptId], [], $body, $options);
    }
}

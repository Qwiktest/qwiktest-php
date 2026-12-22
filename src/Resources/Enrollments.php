<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->enrollments` */
final class Enrollments extends Resource
{
    /**
     * Enrol students in a test or a private test series (up to 500 a call).
     *
     * POST /v1/enrollments · scope enrollments:write
     *
     * @param array<string, mixed> $body EnrollmentRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> EnrollmentResults
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('enrollments.create', [], [], $body, $options);
    }

    /**
     * Who is enrolled in a test or a test series.
     *
     * GET /v1/enrollments · scope candidates:read
     *
     * @param array{test_id?: string, series_id?: string, external_user_id?: string, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('enrollments.list', [], $query, $options);
    }

    /**
     * Take a student back out of a test or a test series.
     *
     * DELETE /v1/enrollments/{enrollment_id} · scope enrollments:write
     *
     * @param string $enrollmentId enrollment_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> EnrollmentDeleted
     */
    public function delete(string $enrollmentId, array $options = []): array
    {
        return $this->request('enrollments.delete', [$enrollmentId], [], null, $options);
    }
}

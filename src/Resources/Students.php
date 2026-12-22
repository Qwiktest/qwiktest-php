<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->students` */
final class Students extends Resource
{
    /**
     * List students (newest first).
     *
     * GET /v1/students · scope candidates:read
     *
     * @param array{external_user_id?: string, email?: string, group_id?: string, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('students.list', [], $query, $options);
    }

    /**
     * One student.
     *
     * GET /v1/students/{student_id} · scope candidates:read
     *
     * @param string $studentId student_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Student
     */
    public function get(string $studentId, array $options = []): array
    {
        return $this->request('students.get', [$studentId], [], null, $options);
    }

    /**
     * Change a student's name, phone, external id or metadata.
     *
     * PATCH /v1/students/{student_id} · scope candidates:write
     *
     * @param string $studentId student_id
     * @param array<string, mixed> $body StudentUpdate (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Student
     */
    public function update(string $studentId, array $body = [], array $options = []): array
    {
        return $this->request('students.update', [$studentId], [], $body, $options);
    }

    /**
     * Erase a student and their results (data deletion request).
     *
     * DELETE /v1/students/by-external-id/{external_user_id} · scope candidates:delete
     *
     * @param string $externalUserId external_user_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> StudentErased
     */
    public function eraseByExternalId(string $externalUserId, array $options = []): array
    {
        return $this->request('students.eraseByExternalId', [$externalUserId], [], null, $options);
    }
}

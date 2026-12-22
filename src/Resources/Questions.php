<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->questions` */
final class Questions extends Resource
{
    /**
     * Change a question.
     *
     * PATCH /v1/questions/{question_id} · scope questions:write
     *
     * @param string $questionId question_id
     * @param array<string, mixed> $body QuestionUpdateRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Question
     */
    public function update(string $questionId, array $body = [], array $options = []): array
    {
        return $this->request('questions.update', [$questionId], [], $body, $options);
    }

    /**
     * Delete a question.
     *
     * DELETE /v1/questions/{question_id} · scope questions:write
     *
     * @param string $questionId question_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> QuestionDeleted
     */
    public function delete(string $questionId, array $options = []): array
    {
        return $this->request('questions.delete', [$questionId], [], null, $options);
    }
}

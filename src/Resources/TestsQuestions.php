<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->tests->questions` */
final class TestsQuestions extends Resource
{
    /**
     * A test's questions (paper order).
     *
     * GET /v1/tests/{test_id}/questions · scope tests:read
     *
     * @param string $testId test_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> QuestionList
     */
    public function list(string $testId, array $options = []): array
    {
        return $this->request('tests.questions.list', [$testId], [], null, $options);
    }

    /**
     * Add a question.
     *
     * POST /v1/tests/{test_id}/questions · scope questions:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body QuestionRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Question
     */
    public function create(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.questions.create', [$testId], [], $body, $options);
    }

    /**
     * Add up to 200 questions; each saved or refused on its own.
     *
     * POST /v1/tests/{test_id}/questions/batch · scope questions:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body QuestionBatchRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> QuestionBatchResults
     */
    public function batch(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.questions.batch', [$testId], [], $body, $options);
    }

    /**
     * Add questions from a question bank.
     *
     * POST /v1/tests/{test_id}/questions/from-bank · scope questions:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body FromBankRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> FromBankResults
     */
    public function fromBank(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.questions.fromBank', [$testId], [], $body, $options);
    }

    /**
     * Put questions in a new order.
     *
     * POST /v1/tests/{test_id}/questions/reorder · scope questions:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body QuestionReorderRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> QuestionList
     */
    public function reorder(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.questions.reorder', [$testId], [], $body, $options);
    }
}

<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->tests->sections` */
final class TestsSections extends Resource
{
    /**
     * A test's sections.
     *
     * GET /v1/tests/{test_id}/sections · scope tests:read
     *
     * @param string $testId test_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> SectionList
     */
    public function list(string $testId, array $options = []): array
    {
        return $this->request('tests.sections.list', [$testId], [], null, $options);
    }

    /**
     * Add a section.
     *
     * POST /v1/tests/{test_id}/sections · scope questions:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body SectionRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Section
     */
    public function create(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.sections.create', [$testId], [], $body, $options);
    }

    /**
     * Put sections in a new order.
     *
     * POST /v1/tests/{test_id}/sections/reorder · scope questions:write
     *
     * @param string $testId test_id
     * @param array<string, mixed> $body SectionReorderRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> SectionList
     */
    public function reorder(string $testId, array $body = [], array $options = []): array
    {
        return $this->request('tests.sections.reorder', [$testId], [], $body, $options);
    }
}

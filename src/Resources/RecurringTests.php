<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->recurringTests` */
final class RecurringTests extends Resource
{
    /**
     * List recurring tests and their last runs.
     *
     * GET /v1/recurring-tests · scope tests:read
     *
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> RecurringTestList
     */
    public function list(array $options = []): array
    {
        return $this->request('recurringTests.list', [], [], null, $options);
    }

    /**
     * Make a recurring test (daily / weekdays / weekly, India time).
     *
     * POST /v1/recurring-tests · scope tests:write
     *
     * @param array<string, mixed> $body RecurringTestRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> RecurringTest
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('recurringTests.create', [], [], $body, $options);
    }

    /**
     * Change, pause or resume a recurring test.
     *
     * PATCH /v1/recurring-tests/{recurring_id} · scope tests:write
     *
     * @param string $recurringId recurring_id
     * @param array<string, mixed> $body RecurringTestUpdate (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> RecurringTest
     */
    public function update(string $recurringId, array $body = [], array $options = []): array
    {
        return $this->request('recurringTests.update', [$recurringId], [], $body, $options);
    }

    /**
     * Make this schedule's test now.
     *
     * POST /v1/recurring-tests/{recurring_id}/run-now · scope tests:write
     *
     * @param string $recurringId recurring_id
     * @param array<string, mixed> $body request body (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> RecurringRun
     */
    public function runNow(string $recurringId, array $body = [], array $options = []): array
    {
        return $this->request('recurringTests.runNow', [$recurringId], [], $body, $options);
    }
}

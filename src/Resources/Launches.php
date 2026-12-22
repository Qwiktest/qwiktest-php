<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->launches` */
final class Launches extends Resource
{
    /**
     * Create a launch link that signs a student in.
     *
     * POST /v1/launches · scope launch:write
     *
     * @param array<string, mixed> $body LaunchRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Launch
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('launches.create', [], [], $body, $options);
    }

    /**
     * Whether a launch link was used.
     *
     * GET /v1/launches/{launch_id} · scope launch:write
     *
     * @param string $launchId launch_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> LaunchStatus
     */
    public function get(string $launchId, array $options = []): array
    {
        return $this->request('launches.get', [$launchId], [], null, $options);
    }
}

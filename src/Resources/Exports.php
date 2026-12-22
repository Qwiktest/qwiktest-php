<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->exports` */
final class Exports extends Resource
{
    /**
     * Download results (xlsx, csv or pdf).
     *
     * POST /v1/exports · scope exports:write
     *
     * @param array<string, mixed> $body ExportRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Export
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('exports.create', [], [], $body, $options);
    }

    /**
     * An export and its download link.
     *
     * GET /v1/exports/{export_id} · scope exports:write
     *
     * @param string $exportId export_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Export
     */
    public function get(string $exportId, array $options = []): array
    {
        return $this->request('exports.get', [$exportId], [], null, $options);
    }
}

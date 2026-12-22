<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->products` */
final class Products extends Resource
{
    /**
     * List store products.
     *
     * GET /v1/products · scope orders:read
     *
     * @param array{updated_since?: string|\DateTimeInterface, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('products.list', [], $query, $options);
    }
}

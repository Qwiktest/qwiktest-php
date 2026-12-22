<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->orders` */
final class Orders extends Resource
{
    /**
     * List store orders.
     *
     * GET /v1/orders · scope orders:read
     *
     * @param array{updated_since?: string|\DateTimeInterface, sort?: '-created_at'|'created_at'|'-updated_at', status?: 'created'|'pending'|'paid'|'failed'|'expired'|'needs_review'|'refund_pending'|'partially_refunded'|'refunded'|'disputed'|'charged_back', limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('orders.list', [], $query, $options);
    }

    /**
     * One order.
     *
     * GET /v1/orders/{order_id} · scope orders:read
     *
     * @param string $orderId order_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Order
     */
    public function get(string $orderId, array $options = []): array
    {
        return $this->request('orders.get', [$orderId], [], null, $options);
    }
}

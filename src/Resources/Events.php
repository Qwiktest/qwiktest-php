<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->events` */
final class Events extends Resource
{
    /**
     * List events (newest first, 90 days).
     *
     * GET /v1/events · scope webhooks:manage
     *
     * @param array{type?: 'attempt.started'|'attempt.submitted'|'attempt.rescored'|'attempt.graded'|'enrollment.created'|'enrollment.removed'|'test.published'|'test.closed'|'results.released'|'certificate.issued'|'form.submitted'|'order.paid'|'order.refunded'|'student.erased', since?: string|\DateTimeInterface, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('events.list', [], $query, $options);
    }

    /**
     * One event, with its deliveries.
     *
     * GET /v1/events/{event_id} · scope webhooks:manage
     *
     * @param string $eventId event_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Event
     */
    public function get(string $eventId, array $options = []): array
    {
        return $this->request('events.get', [$eventId], [], null, $options);
    }

    /**
     * Send an event again.
     *
     * POST /v1/events/{event_id}/resend · scope webhooks:manage
     *
     * @param string $eventId event_id
     * @param array<string, mixed> $body EventResendRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> EventResent
     */
    public function resend(string $eventId, array $body = [], array $options = []): array
    {
        return $this->request('events.resend', [$eventId], [], $body, $options);
    }

    /**
     * A sample body of an event type.
     *
     * GET /v1/events/samples/{type} · scope webhooks:manage
     *
     * @param string $type type
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Event
     */
    public function sample(string $type, array $options = []): array
    {
        return $this->request('events.sample', [$type], [], null, $options);
    }

    /**
     * Send a sample event to your sandbox endpoints (sandbox keys only).
     *
     * POST /v1/events/simulate · scope webhooks:manage
     *
     * @param array<string, mixed> $body EventSimulateRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Event
     */
    public function simulate(array $body = [], array $options = []): array
    {
        return $this->request('events.simulate', [], [], $body, $options);
    }
}

<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->webhookEndpoints` */
final class WebhookEndpoints extends Resource
{
    /**
     * List webhook endpoints.
     *
     * GET /v1/webhook-endpoints · scope webhooks:manage
     *
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> WebhookEndpointList
     */
    public function list(array $options = []): array
    {
        return $this->request('webhookEndpoints.list', [], [], null, $options);
    }

    /**
     * One webhook endpoint.
     *
     * GET /v1/webhook-endpoints/{endpoint_id} · scope webhooks:manage
     *
     * @param string $endpointId endpoint_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> WebhookEndpoint
     */
    public function get(string $endpointId, array $options = []): array
    {
        return $this->request('webhookEndpoints.get', [$endpointId], [], null, $options);
    }

    /**
     * Add a webhook endpoint (REST hook subscribe).
     *
     * POST /v1/webhook-endpoints · scope webhooks:manage
     *
     * @param array<string, mixed> $body WebhookEndpointRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> WebhookEndpointCreated
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('webhookEndpoints.create', [], [], $body, $options);
    }

    /**
     * Change an endpoint's events or switches, or resume it.
     *
     * PATCH /v1/webhook-endpoints/{endpoint_id} · scope webhooks:manage
     *
     * @param string $endpointId endpoint_id
     * @param array<string, mixed> $body WebhookEndpointUpdate (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> WebhookEndpoint
     */
    public function update(string $endpointId, array $body = [], array $options = []): array
    {
        return $this->request('webhookEndpoints.update', [$endpointId], [], $body, $options);
    }

    /**
     * Delete a webhook endpoint (REST hook unsubscribe).
     *
     * DELETE /v1/webhook-endpoints/{endpoint_id} · scope webhooks:manage
     *
     * @param string $endpointId endpoint_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed>
     */
    public function delete(string $endpointId, array $options = []): array
    {
        return $this->request('webhookEndpoints.delete', [$endpointId], [], null, $options);
    }

    /**
     * Send a ping to an endpoint.
     *
     * POST /v1/webhook-endpoints/{endpoint_id}/test · scope webhooks:manage
     *
     * @param string $endpointId endpoint_id
     * @param array<string, mixed> $body request body (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> WebhookTestSent
     */
    public function test(string $endpointId, array $body = [], array $options = []): array
    {
        return $this->request('webhookEndpoints.test', [$endpointId], [], $body, $options);
    }

    /**
     * Roll an endpoint's signing secret.
     *
     * POST /v1/webhook-endpoints/{endpoint_id}/roll-secret · scope webhooks:manage
     *
     * @param string $endpointId endpoint_id
     * @param array<string, mixed> $body request body (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> WebhookSecretRolled
     */
    public function rollSecret(string $endpointId, array $body = [], array $options = []): array
    {
        return $this->request('webhookEndpoints.rollSecret', [$endpointId], [], $body, $options);
    }
}

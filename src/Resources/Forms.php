<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->forms` */
final class Forms extends Resource
{
    public readonly FormsSubmissions $submissions;

    public function __construct(\Qwiktest\Client $client)
    {
        parent::__construct($client);
        $this->submissions = new FormsSubmissions($client);
    }

    /**
     * List registration forms.
     *
     * GET /v1/forms · scope forms:read
     *
     * @param array{updated_since?: string|\DateTimeInterface, limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('forms.list', [], $query, $options);
    }

    /**
     * One form, with its fields.
     *
     * GET /v1/forms/{form_id} · scope forms:read
     *
     * @param string $formId form_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Form
     */
    public function get(string $formId, array $options = []): array
    {
        return $this->request('forms.get', [$formId], [], null, $options);
    }
}

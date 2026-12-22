<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->groups` */
final class Groups extends Resource
{
    public readonly GroupsMembers $members;

    public function __construct(\Qwiktest\Client $client)
    {
        parent::__construct($client);
        $this->members = new GroupsMembers($client);
    }

    /**
     * List groups (Candidates → Groups).
     *
     * GET /v1/groups · scope candidates:read
     *
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> GroupList
     */
    public function list(array $options = []): array
    {
        return $this->request('groups.list', [], [], null, $options);
    }

    /**
     * Make a group.
     *
     * POST /v1/groups · scope candidates:write
     *
     * @param array<string, mixed> $body GroupRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Group
     */
    public function create(array $body = [], array $options = []): array
    {
        return $this->request('groups.create', [], [], $body, $options);
    }
}

<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->groups->members` */
final class GroupsMembers extends Resource
{
    /**
     * Put students in a group (up to 500 a call).
     *
     * POST /v1/groups/{group_id}/members · scope candidates:write
     *
     * @param string $groupId group_id
     * @param array<string, mixed> $body GroupMembersRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> GroupMembers
     */
    public function add(string $groupId, array $body = [], array $options = []): array
    {
        return $this->request('groups.members.add', [$groupId], [], $body, $options);
    }

    /**
     * Take a student out of a group.
     *
     * DELETE /v1/groups/{group_id}/members/{student_id} · scope candidates:write
     *
     * @param string $groupId group_id
     * @param string $studentId student_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> GroupMemberRemoved
     */
    public function remove(string $groupId, string $studentId, array $options = []): array
    {
        return $this->request('groups.members.remove', [$groupId, $studentId], [], null, $options);
    }
}

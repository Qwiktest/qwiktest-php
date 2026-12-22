<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->sections` */
final class Sections extends Resource
{
    /**
     * Change a section.
     *
     * PATCH /v1/sections/{section_id} · scope questions:write
     *
     * @param string $sectionId section_id
     * @param array<string, mixed> $body SectionUpdateRequest (see the API docs)
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Section
     */
    public function update(string $sectionId, array $body = [], array $options = []): array
    {
        return $this->request('sections.update', [$sectionId], [], $body, $options);
    }

    /**
     * Delete a section (its questions move).
     *
     * DELETE /v1/sections/{section_id} · scope questions:write
     *
     * @param string $sectionId section_id
     * @param array{move_to?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> SectionDeleted
     */
    public function delete(string $sectionId, array $query = [], array $options = []): array
    {
        return $this->request('sections.delete', [$sectionId], $query, null, $options);
    }
}

<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->forms->submissions` */
final class FormsSubmissions extends Resource
{
    /**
     * A form's submissions (registrations).
     *
     * GET /v1/forms/{form_id}/submissions · scope forms:read
     *
     * @param string $formId form_id
     * @param array{updated_since?: string|\DateTimeInterface, sort?: '-created_at'|'created_at'|'-updated_at', limit?: int, cursor?: string} $query
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return \Qwiktest\Paginator<array<string, mixed>>
     */
    public function list(string $formId, array $query = [], array $options = []): \Qwiktest\Paginator
    {
        return $this->paginate('forms.submissions.list', [$formId], $query, $options);
    }

    /**
     * One submission.
     *
     * GET /v1/forms/{form_id}/submissions/{submission_id} · scope forms:read
     *
     * @param string $formId form_id
     * @param string $submissionId submission_id
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> Submission
     */
    public function get(string $formId, string $submissionId, array $options = []): array
    {
        return $this->request('forms.submissions.get', [$formId, $submissionId], [], null, $options);
    }
}

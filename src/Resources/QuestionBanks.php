<?php

// GENERATED from the Qwiktest OpenAPI document. Do not edit by hand.

declare(strict_types=1);

namespace Qwiktest\Resources;

use Qwiktest\Resource;

/** `$qwiktest->questionBanks` */
final class QuestionBanks extends Resource
{
    /**
     * Your question banks.
     *
     * GET /v1/question-banks · scope questions:write
     *
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed> QuestionBankList
     */
    public function list(array $options = []): array
    {
        return $this->request('questionBanks.list', [], [], null, $options);
    }
}

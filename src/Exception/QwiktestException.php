<?php

declare(strict_types=1);

namespace Qwiktest\Exception;

/**
 * Every API error has one shape: `{ "error": { "code", "message", "request_id", … } }`
 * (packages/shared/src/open-api/errors.ts). Each becomes a subclass of this, chosen by HTTP status.
 */
class QwiktestException extends \RuntimeException
{
    /** The API's error code (NOT_FOUND, RATE_LIMITED …), or CONNECTION_ERROR / TIMEOUT / INVALID_RESPONSE from the SDK. */
    public readonly string $errorCode;
    /** HTTP status, or null when no reply arrived. */
    public readonly ?int $status;
    /** Quote this to support@qwiktest.in. */
    public readonly ?string $requestId;
    /** Which limit was hit (rate-limit errors). */
    public readonly ?string $limit;
    /** The rule that refused the call (PLAN_LIMIT, CHANGE_REFUSED, QUESTION_INVALID). */
    public readonly ?string $reason;
    /** The field to fix (INVALID_REQUEST / UNKNOWN_FIELD `param`, QUESTION_INVALID). */
    public readonly ?string $field;
    /** A docs page about this error. */
    public readonly ?string $docUrl;
    /** Plan refusals (402): how much of `limit` the account uses now, when the limit is a count. */
    public readonly ?int $used;
    /** Plan refusals (402): what the plan allows (-1 = unlimited, 0 = not on the plan). */
    public readonly ?int $allowed;
    /** Plan refusals (402): where the account owner upgrades. */
    public readonly ?string $upgradeUrl;
    /** Seconds the API asked to wait (Retry-After). */
    public readonly ?float $retryAfter;
    /** @var array{limit: ?int, remaining: ?int, reset: ?int} */
    public readonly array $rateLimit;
    /** @var array<string, string> lower-case header names */
    public readonly array $headers;

    /**
     * @param array{status?: ?int, request_id?: ?string, limit?: ?string, reason?: ?string, field?: ?string, doc_url?: ?string, used?: ?int, allowed?: ?int, upgrade_url?: ?string, retry_after?: ?float, rate_limit?: array{limit: ?int, remaining: ?int, reset: ?int}, headers?: array<string, string>} $details
     */
    public function __construct(string $errorCode, string $message, array $details = [], ?\Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
        $this->errorCode = $errorCode;
        $this->status = $details['status'] ?? null;
        $this->requestId = $details['request_id'] ?? null;
        $this->limit = $details['limit'] ?? null;
        $this->reason = $details['reason'] ?? null;
        $this->field = $details['field'] ?? null;
        $this->docUrl = $details['doc_url'] ?? null;
        $this->used = $details['used'] ?? null;
        $this->allowed = $details['allowed'] ?? null;
        $this->upgradeUrl = $details['upgrade_url'] ?? null;
        $this->retryAfter = $details['retry_after'] ?? null;
        $this->rateLimit = $details['rate_limit'] ?? ['limit' => null, 'remaining' => null, 'reset' => null];
        $this->headers = $details['headers'] ?? [];
    }

    /** The exception class for an HTTP status. */
    public static function classFor(int $status): string
    {
        return match (true) {
            $status === 401 => AuthenticationException::class,
            $status === 402, $status === 403 => PermissionException::class,
            $status === 404 => NotFoundException::class,
            $status === 409 => ConflictException::class,
            $status === 429 => RateLimitException::class,
            $status >= 500 => ServerException::class,
            $status >= 400 => ValidationException::class,
            default => self::class,
        };
    }
}

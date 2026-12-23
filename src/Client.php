<?php

declare(strict_types=1);

namespace Qwiktest;

use Qwiktest\Exception\ConnectionException;
use Qwiktest\Exception\QwiktestException;
use Qwiktest\Exception\ValidationException;
use Qwiktest\Generated\ClientResources;
use Qwiktest\Generated\Operations;
use Qwiktest\Transport\CurlTransport;
use Qwiktest\Transport\StreamTransport;
use Qwiktest\Transport\TransportException;
use Qwiktest\Transport\TransportInterface;

/**
 * The Qwiktest client. One request path does auth, timeouts, retries, idempotency and error mapping; the resources
 * (`$qt->tests`, `$qt->enrollments`, `$qt->launches` …) are generated from the OpenAPI document.
 *
 *     $qt = new Qwiktest\Client('qt_test_…');
 *     $launch = $qt->launches->create(['test_id' => 'tst_…', 'external_user_id' => 'u42', 'name' => 'Asha', 'email' => 'asha@example.com']);
 */
final class Client
{
    use ClientResources;

    public const DEFAULT_BASE_URL = 'https://open.qwiktest.in';
    public const DEFAULT_TIMEOUT = 30.0;
    public const DEFAULT_MAX_RETRIES = 2;
    /** A Retry-After longer than this is not waited for: the error is thrown instead. */
    private const MAX_RETRY_AFTER_SECONDS = 60;
    private const IDEMPOTENCY_KEY_PATTERN = '/^[A-Za-z0-9_.:-]{8,100}$/';

    /** "test" for sandbox keys (qt_test_…), "live" for qt_live_…. */
    public readonly string $mode;
    public readonly string $baseUrl;
    public readonly float $timeout;
    public readonly int $maxRetries;

    /**
     * Status, headers, request id and RateLimit-* of the most recent reply.
     *
     * @var array{status: int, headers: array<string, string>, request_id: ?string, rate_limit: array{limit: ?int, remaining: ?int, reset: ?int}, idempotent_replayed: bool, retries: int}|null
     */
    public ?array $lastResponse = null;

    private readonly string $apiKey;
    private readonly TransportInterface $transport;
    private readonly string $userAgent;
    private readonly ?string $apiVersion;
    /** @var \Closure(float): void */
    private readonly \Closure $sleep;

    /**
     * @param string|null $apiKey qt_live_… or qt_test_…; default: the QWIKTEST_API_KEY environment variable
     * @param array{base_url?: string, timeout?: float, max_retries?: int, transport?: TransportInterface, app_info?: string, api_version?: string, sleep?: callable(float): void} $options
     *        base_url (default https://open.qwiktest.in or QWIKTEST_BASE_URL), timeout in seconds per try (30),
     *        max_retries after the first try on network errors, 429 and 5xx (2), transport (curl, else PHP streams;
     *        or Transport\Psr18Transport), app_info added to the User-Agent ("my-app/1.2"), api_version sent as
     *        Qwiktest-Version (default: none, the API's current version), sleep (tests only)
     */
    public function __construct(#[\SensitiveParameter] ?string $apiKey = null, array $options = [])
    {
        $apiKey = trim((string) ($apiKey ?? self::env('QWIKTEST_API_KEY') ?? ''));
        if ($apiKey === '') {
            throw new QwiktestException('UNAUTHORIZED', 'No API key. Pass it to new Qwiktest\Client($key) or set QWIKTEST_API_KEY. Make one on the Developers page.');
        }
        if (!preg_match('/^qt_(live|test)_/', $apiKey, $match)) {
            throw new QwiktestException('UNAUTHORIZED', 'That does not look like a Qwiktest API key (qt_live_… or qt_test_…).');
        }
        $this->apiKey = $apiKey;
        $this->mode = $match[1];
        $this->baseUrl = rtrim($options['base_url'] ?? self::env('QWIKTEST_BASE_URL') ?? self::DEFAULT_BASE_URL, '/');
        $this->timeout = (float) ($options['timeout'] ?? self::DEFAULT_TIMEOUT);
        $this->maxRetries = max(0, (int) ($options['max_retries'] ?? self::DEFAULT_MAX_RETRIES));
        $this->transport = $options['transport'] ?? (function_exists('curl_init') ? new CurlTransport() : new StreamTransport());
        $this->userAgent = 'qwiktest-php/' . Version::SDK . ' PHP/' . PHP_VERSION . (isset($options['app_info']) ? ' ' . $options['app_info'] : '');
        $this->apiVersion = $options['api_version'] ?? null;
        $sleep = $options['sleep'] ?? static function (float $seconds): void {
            usleep((int) round($seconds * 1_000_000));
        };
        $this->sleep = \Closure::fromCallable($sleep);
        $this->initResources();
    }

    /** True for sandbox keys (qt_test_…): they see only sample tests and never touch live data. */
    public function isSandbox(): bool
    {
        return $this->mode === 'test';
    }

    /** var_dump / print_r never show the key. @return array<string, mixed> */
    public function __debugInfo(): array
    {
        return ['mode' => $this->mode, 'baseUrl' => $this->baseUrl, 'timeout' => $this->timeout, 'maxRetries' => $this->maxRetries];
    }

    /** Never serialise a client (the key would go with it). */
    public function __serialize(): array
    {
        throw new \LogicException('A Qwiktest\Client cannot be serialised: it holds your API key.');
    }

    /**
     * Calls an operation by its dotted name (the generated resources use this).
     *
     * @param list<string> $ids path parameters in path order
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed>
     */
    public function call(string $operation, array $ids = [], array $query = [], ?array $body = null, array $options = []): array
    {
        $spec = Operations::OPERATIONS[$operation] ?? null;
        if ($spec === null) {
            throw new \InvalidArgumentException('Unknown Qwiktest operation ' . $operation);
        }
        $path = $spec['path'];
        foreach ($spec['path_params'] as $i => $name) {
            $value = $ids[$i] ?? null;
            if (!is_string($value) || $value === '') {
                throw new ValidationException('INVALID_REQUEST', $name . ' is required (a string).');
            }
            $path = str_replace('{' . $name . '}', rawurlencode($value), $path);
        }
        return $this->request($spec['method'], $path, $query, $spec['body'] ? ($body ?? []) : null, $options);
    }

    /**
     * @param list<string> $ids
     * @param array<string, mixed> $query
     * @param array<string, mixed> $options
     */
    public function paginate(string $operation, array $ids = [], array $query = [], array $options = []): Paginator
    {
        $start = isset($query['cursor']) && is_string($query['cursor']) ? $query['cursor'] : null;
        return new Paginator(
            fn (?string $cursor): array => $this->call($operation, $ids, ['cursor' => $cursor ?? $start] + $query, null, $options),
        );
    }

    /**
     * Any endpoint by method and path, for ones this version has no method for yet.
     *
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     * @param array{idempotency_key?: string, timeout?: float, max_retries?: int, headers?: array<string, string>} $options
     * @return array<string, mixed>
     */
    public function request(string $method, string $path, array $query = [], ?array $body = null, array $options = []): array
    {
        $method = strtoupper($method);
        $maxRetries = max(0, (int) ($options['max_retries'] ?? $this->maxRetries));
        $timeout = (float) ($options['timeout'] ?? $this->timeout);
        $url = $this->url($path, $query);

        $headers = [];
        foreach ($options['headers'] ?? [] as $name => $value) {
            if (strtolower((string) $name) !== 'authorization') {
                $headers[(string) $name] = (string) $value;
            }
        }
        $headers['Authorization'] = 'Bearer ' . $this->apiKey;
        $headers['Accept'] = 'application/json';
        $headers['User-Agent'] = $this->userAgent;
        if ($this->apiVersion !== null) {
            $headers['Qwiktest-Version'] = $this->apiVersion;
        }
        $hasBody = $body !== null && $method !== 'GET' && $method !== 'DELETE';
        if ($hasBody) {
            $headers['Content-Type'] = 'application/json';
        }
        if (in_array($method, ['POST', 'PATCH', 'PUT', 'DELETE'], true)) {
            // One key for every try of this call, so a retry after a lost reply never acts twice.
            $key = $options['idempotency_key'] ?? 'qtphp_' . bin2hex(random_bytes(16));
            if (!is_string($key) || !preg_match(self::IDEMPOTENCY_KEY_PATTERN, $key)) {
                throw new ValidationException('INVALID_REQUEST', 'idempotency_key must be 8–100 letters, digits or _ . : -');
            }
            $headers['Idempotency-Key'] = $key;
        }
        $payload = null;
        if ($hasBody) {
            try {
                $payload = json_encode($body === [] ? new \stdClass() : self::jsonValues($body), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
            } catch (\JsonException $error) {
                throw new ValidationException('INVALID_REQUEST', 'The request body cannot be sent as JSON: ' . $error->getMessage() . '.');
            }
        }

        for ($retry = 0; ; $retry++) {
            try {
                $response = $this->transport->send($method, $url, $headers, $payload, $timeout);
            } catch (TransportException $error) {
                $failure = new ConnectionException(
                    $error->timedOut ? 'TIMEOUT' : 'CONNECTION_ERROR',
                    $error->timedOut ? 'No reply from Qwiktest within ' . $timeout . ' s.' : 'Could not reach Qwiktest (network error).',
                    [],
                    $error,
                );
                if ($retry >= $maxRetries) {
                    throw $failure;
                }
                ($this->sleep)(self::backoff($retry));
                continue;
            }

            $requestId = $response->header('x-request-id');
            $rateLimit = [
                'limit' => self::intHeader($response->header('ratelimit-limit')),
                'remaining' => self::intHeader($response->header('ratelimit-remaining')),
                'reset' => self::intHeader($response->header('ratelimit-reset')),
            ];
            $this->lastResponse = [
                'status' => $response->status,
                'headers' => $response->headers,
                'request_id' => $requestId,
                'rate_limit' => $rateLimit,
                'idempotent_replayed' => $response->header('idempotent-replayed') === 'true',
                'retries' => $retry,
            ];

            $parsed = null;
            if ($response->body !== '') {
                try {
                    $parsed = json_decode($response->body, true, 512, JSON_THROW_ON_ERROR);
                } catch (\JsonException) {
                    $parsed = null;
                }
            }

            if ($response->status >= 200 && $response->status < 300) {
                if ($response->body !== '' && !is_array($parsed)) {
                    throw new QwiktestException('INVALID_RESPONSE', 'The reply was not JSON.', ['status' => $response->status, 'request_id' => $requestId, 'headers' => $response->headers]);
                }
                return $parsed ?? [];
            }

            $apiError = is_array($parsed) && isset($parsed['error']) && is_array($parsed['error']) ? $parsed['error'] : [];
            $code = isset($apiError['code']) && is_string($apiError['code']) ? $apiError['code'] : null;
            $wait = self::retryAfter($response->header('retry-after'));
            $class = QwiktestException::classFor($response->status);
            $error = new $class(
                $code ?? ($response->status >= 500 ? 'INTERNAL' : 'INVALID_RESPONSE'),
                isset($apiError['message']) && is_string($apiError['message']) ? $apiError['message'] : 'Qwiktest answered HTTP ' . $response->status . '.',
                [
                    'status' => $response->status,
                    'request_id' => self::str($apiError['request_id'] ?? null) ?? $requestId,
                    'limit' => self::str($apiError['limit'] ?? null),
                    'reason' => self::str($apiError['reason'] ?? null),
                    'field' => self::str($apiError['field'] ?? null) ?? self::str($apiError['param'] ?? null),
                    'doc_url' => self::str($apiError['doc_url'] ?? null),
                    'used' => is_int($apiError['used'] ?? null) ? $apiError['used'] : null,
                    'allowed' => is_int($apiError['allowed'] ?? null) ? $apiError['allowed'] : null,
                    'upgrade_url' => self::str($apiError['upgrade_url'] ?? null),
                    'retry_after' => $wait,
                    'rate_limit' => $rateLimit,
                    'headers' => $response->headers,
                ],
            );
            if ($retry >= $maxRetries || !self::shouldRetry($response->status, $code)) {
                throw $error;
            }
            if ($wait !== null && $wait > self::MAX_RETRY_AFTER_SECONDS) {
                throw $error;
            }
            ($this->sleep)($wait ?? self::backoff($retry));
        }
    }

    /** 0.5 s, 1 s, 2 s … (max 8 s), each with up to 25 % jitter either way. */
    public static function backoff(int $retry): float
    {
        $base = min(0.5 * (2 ** $retry), 8.0);
        return round($base * (0.75 + mt_rand() / mt_getrandmax() * 0.5), 3);
    }

    private static function shouldRetry(int $status, ?string $code): bool
    {
        if ($status === 429) {
            return $code !== 'MONTHLY_CAP_REACHED'; // waiting minutes would not help
        }
        if ($status === 409) {
            return $code === 'IDEMPOTENCY_IN_PROGRESS'; // our own earlier try is still running
        }
        return $status >= 500 && $status !== 501;
    }

    /** @param array<string, mixed> $query */
    private function url(string $path, array $query): string
    {
        $url = $this->baseUrl . (str_starts_with($path, '/') ? $path : '/' . $path);
        $pairs = [];
        foreach ($query as $name => $value) {
            if ($value === null) {
                continue;
            }
            if ($value instanceof \DateTimeInterface) {
                $value = self::isoTime($value);
            } elseif (is_bool($value)) {
                $value = $value ? 'true' : 'false';
            } elseif (!is_scalar($value)) {
                throw new ValidationException('INVALID_REQUEST', 'Query parameter ' . $name . ' must be a string, number, boolean or DateTime.');
            }
            $pairs[] = rawurlencode((string) $name) . '=' . rawurlencode((string) $value);
        }
        return $pairs === [] ? $url : $url . '?' . implode('&', $pairs);
    }

    /**
     * DateTime values in a body become UTC ISO 8601 strings (as in a query); json_encode would write their internals.
     *
     * @param array<array-key, mixed> $value
     * @return array<array-key, mixed>
     */
    private static function jsonValues(array $value): array
    {
        foreach ($value as $key => $item) {
            if ($item instanceof \DateTimeInterface) {
                $value[$key] = self::isoTime($item);
            } elseif (is_array($item)) {
                $value[$key] = self::jsonValues($item);
            }
        }
        return $value;
    }

    private static function isoTime(\DateTimeInterface $time): string
    {
        return \DateTimeImmutable::createFromInterface($time)->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d\TH:i:s.v\Z');
    }

    /** Retry-After as seconds: delta-seconds or an HTTP date. */
    private static function retryAfter(?string $value): ?float
    {
        if ($value === null || trim($value) === '') {
            return null;
        }
        if (preg_match('/^\d+(\.\d+)?$/', trim($value))) {
            return (float) $value;
        }
        $at = strtotime($value);
        return $at === false ? null : (float) max(0, $at - time());
    }

    private static function intHeader(?string $value): ?int
    {
        return $value !== null && preg_match('/^\d+$/', trim($value)) ? (int) $value : null;
    }

    private static function str(mixed $value): ?string
    {
        return is_string($value) ? $value : null;
    }

    private static function env(string $name): ?string
    {
        $value = getenv($name);
        return is_string($value) && $value !== '' ? $value : null;
    }
}

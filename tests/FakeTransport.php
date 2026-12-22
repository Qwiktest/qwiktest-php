<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use Qwiktest\Client;
use Qwiktest\Transport\HttpResponse;
use Qwiktest\Transport\TransportException;
use Qwiktest\Transport\TransportInterface;

/** Answers from a queue and records every request (lower-case header names). */
final class FakeTransport implements TransportInterface
{
    public const TEST_KEY = 'qt_test_abcdefghijklmnopqrstuvwxyz012345';
    public const LIVE_KEY = 'qt_live_abcdefghijklmnopqrstuvwxyz012345';

    /** @var list<array{method: string, url: string, path: string, query: array<string, string>, headers: array<string, string>, body: ?string, json: mixed, timeout: float}> */
    public array $requests = [];
    /** @var list<HttpResponse|TransportException> */
    private array $queue;

    public function __construct(HttpResponse|TransportException ...$queue)
    {
        $this->queue = $queue;
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeoutSeconds): HttpResponse
    {
        $lower = [];
        foreach ($headers as $name => $value) {
            $lower[strtolower($name)] = $value;
        }
        parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
        $this->requests[] = [
            'method' => $method,
            'url' => $url,
            'path' => (string) parse_url($url, PHP_URL_PATH),
            'query' => $query,
            'headers' => $lower,
            'body' => $body,
            'json' => $body === null ? null : json_decode($body, true),
            'timeout' => $timeoutSeconds,
        ];
        $next = count($this->queue) > 1 ? array_shift($this->queue) : ($this->queue[0] ?? self::json([]));
        if ($next instanceof TransportException) {
            throw $next;
        }
        return $next;
    }

    /** @param array<string, string> $headers */
    public static function json(mixed $body, int $status = 200, array $headers = []): HttpResponse
    {
        return new HttpResponse($status, ['content-type' => 'application/json', 'x-request-id' => 'req_fake'] + $headers, json_encode($body, JSON_THROW_ON_ERROR));
    }

    /** @param array<string, string> $headers @param array<string, mixed> $extra */
    public static function error(string $code, int $status, array $headers = [], array $extra = []): HttpResponse
    {
        return self::json(['error' => ['code' => $code, 'message' => 'msg ' . $code, 'request_id' => 'req_' . strtolower($code)] + $extra], $status, $headers);
    }

    /**
     * A client on this transport whose sleeps are recorded, not slept.
     *
     * @param list<float> $sleeps
     * @param array<string, mixed> $options
     */
    public function client(array &$sleeps = [], array $options = [], string $key = self::TEST_KEY): Client
    {
        return new Client($key, $options + [
            'transport' => $this,
            'base_url' => 'https://open.example.test',
            'sleep' => static function (float $seconds) use (&$sleeps): void {
                $sleeps[] = $seconds;
            },
        ]);
    }
}

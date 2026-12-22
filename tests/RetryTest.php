<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use PHPUnit\Framework\TestCase;
use Qwiktest\Client;
use Qwiktest\Exception\ConflictException;
use Qwiktest\Exception\ConnectionException;
use Qwiktest\Exception\NotFoundException;
use Qwiktest\Exception\RateLimitException;
use Qwiktest\Exception\ServerException;
use Qwiktest\Exception\ValidationException;
use Qwiktest\Tests\FakeTransport as F;
use Qwiktest\Transport\TransportException;

final class RetryTest extends TestCase
{
    private const LAUNCH = ['launch_id' => 'lch_1', 'launch_url' => 'https://x.test/l'];
    private const BODY = ['test_id' => 'tst_1', 'external_user_id' => 'u1', 'name' => 'Asha', 'email' => 'asha@example.com'];

    public function testRetries5xxNetworkErrorsAnd429ThenSucceeds(): void
    {
        $fake = new F(F::error('UNAVAILABLE', 503), new TransportException('reset'), F::json(self::LAUNCH, 201));
        $sleeps = [];
        $client = $fake->client($sleeps);
        $this->assertSame('lch_1', $client->launches->create(self::BODY)['launch_id']);
        $this->assertCount(3, $fake->requests);
        $this->assertSame(2, $client->lastResponse['retries']);
        $this->assertCount(2, $sleeps);
        $this->assertGreaterThanOrEqual(0.375, $sleeps[0]);
        $this->assertLessThanOrEqual(0.625, $sleeps[0]);
        $this->assertGreaterThanOrEqual(0.75, $sleeps[1]);
        $this->assertLessThanOrEqual(1.25, $sleeps[1]);
    }

    public function testOneIdempotencyKeyAcrossRetriesANewOnePerCall(): void
    {
        $fake = new F(F::error('INTERNAL', 500), F::error('RATE_LIMITED', 429, ['retry-after' => '1']), F::json(self::LAUNCH, 201));
        $client = $fake->client();
        $client->launches->create(self::BODY);
        $keys = array_map(fn ($r) => $r['headers']['idempotency-key'], $fake->requests);
        $this->assertMatchesRegularExpression('/^[A-Za-z0-9_.:-]{8,100}$/', $keys[0]);
        $this->assertCount(1, array_unique($keys));
        $this->assertCount(3, $keys);
        $client->launches->create(self::BODY);
        $this->assertNotSame($keys[0], $fake->requests[3]['headers']['idempotency-key']);
    }

    public function testCallersKeyIsUsedAndMalformedOnesRefused(): void
    {
        $fake = new F(F::error('UNAVAILABLE', 503), F::json(self::LAUNCH, 201));
        $client = $fake->client();
        $client->enrollments->create(['test_id' => 'tst_1'], ['idempotency_key' => 'wc-order-12-3']);
        $this->assertSame(['wc-order-12-3', 'wc-order-12-3'], array_map(fn ($r) => $r['headers']['idempotency-key'], $fake->requests));
        try {
            $client->launches->create(self::BODY, ['idempotency_key' => 'bad key']);
            $this->fail('accepted a malformed key');
        } catch (ValidationException $error) {
            $this->assertSame('INVALID_REQUEST', $error->errorCode);
        }
        $this->assertCount(2, $fake->requests);
    }

    public function testGetsCarryNoIdempotencyKey(): void
    {
        $fake = new F(F::json(['ok' => true]));
        $fake->client()->tests->get('tst_1');
        $this->assertArrayNotHasKey('idempotency-key', $fake->requests[0]['headers']);
    }

    public function testWaitsForRetryAfter(): void
    {
        $fake = new F(F::error('RATE_LIMITED', 429, ['retry-after' => '3']), F::json(self::LAUNCH, 201));
        $sleeps = [];
        $fake->client($sleeps)->launches->create(self::BODY);
        $this->assertSame([3.0], $sleeps);
        $date = gmdate('D, d M Y H:i:s', time() + 5) . ' GMT';
        $fake = new F(F::error('UNAVAILABLE', 503, ['retry-after' => $date]), F::json([]));
        $sleeps = [];
        $fake->client($sleeps)->me();
        $this->assertGreaterThanOrEqual(3.0, $sleeps[0]);
        $this->assertLessThanOrEqual(6.0, $sleeps[0]);
    }

    public function testRateLimitErrorWhenRetriesRunOut(): void
    {
        $fake = new F(F::error('RATE_LIMITED', 429, ['retry-after' => '1', 'ratelimit-limit' => '60', 'ratelimit-remaining' => '0', 'ratelimit-reset' => '1'], ['limit' => 'requests_per_minute']));
        try {
            $fake->client(options: ['max_retries' => 2])->me();
            $this->fail('no error');
        } catch (RateLimitException $error) {
            $this->assertSame('RATE_LIMITED', $error->errorCode);
            $this->assertSame(429, $error->status);
            $this->assertSame(1.0, $error->retryAfter);
            $this->assertSame('requests_per_minute', $error->limit);
            $this->assertSame(['limit' => 60, 'remaining' => 0, 'reset' => 1], $error->rateLimit);
        }
        $this->assertCount(3, $fake->requests);
    }

    /** @return iterable<string, array{0: \Qwiktest\Transport\HttpResponse, 1: class-string}> */
    public static function notRetried(): iterable
    {
        yield '400' => [F::error('INVALID_REQUEST', 400), ValidationException::class];
        yield '404' => [F::error('NOT_FOUND', 404), NotFoundException::class];
        yield 'monthly cap' => [F::error('MONTHLY_CAP_REACHED', 429), RateLimitException::class];
        yield '501' => [F::error('INTERNAL', 501), ServerException::class];
        yield 'Retry-After over a minute' => [F::error('RATE_LIMITED', 429, ['retry-after' => '120']), RateLimitException::class];
        yield 'idempotency conflict' => [F::error('IDEMPOTENCY_CONFLICT', 409), ConflictException::class];
    }

    /** @dataProvider notRetried */
    public function testNeverRetries(\Qwiktest\Transport\HttpResponse $response, string $class): void
    {
        $fake = new F($response);
        $sleeps = [];
        try {
            $fake->client($sleeps)->launches->create(self::BODY);
            $this->fail('no error');
        } catch (\Throwable $error) {
            $this->assertInstanceOf($class, $error);
        }
        $this->assertCount(1, $fake->requests);
        $this->assertSame([], $sleeps);
    }

    public function testRetriesIdempotencyInProgress(): void
    {
        $fake = new F(F::error('IDEMPOTENCY_IN_PROGRESS', 409), F::json(self::LAUNCH, 201));
        $this->assertSame('lch_1', $fake->client()->launches->create(self::BODY)['launch_id']);
        $this->assertCount(2, $fake->requests);
    }

    public function testConnectionErrorsAfterRetriesAndPerCallOverrides(): void
    {
        $fake = new F(new TransportException('timeout', true));
        try {
            $fake->client(options: ['max_retries' => 5])->tests->get('tst_1', ['max_retries' => 1, 'timeout' => 2.5]);
            $this->fail('no error');
        } catch (ConnectionException $error) {
            $this->assertSame('TIMEOUT', $error->errorCode);
            $this->assertNull($error->status);
            $this->assertInstanceOf(TransportException::class, $error->getPrevious());
        }
        $this->assertCount(2, $fake->requests);
        $this->assertSame(2.5, $fake->requests[0]['timeout']);
    }

    public function testMaxRetriesZero(): void
    {
        $fake = new F(F::error('UNAVAILABLE', 503));
        $this->expectException(ServerException::class);
        try {
            (new Client(F::TEST_KEY, ['transport' => $fake, 'max_retries' => 0]))->me();
        } finally {
            $this->assertCount(1, $fake->requests);
        }
    }

    public function testBackoffGrowsAndCaps(): void
    {
        for ($i = 0; $i < 50; $i++) {
            $this->assertLessThanOrEqual(10.0, Client::backoff(10));
            $this->assertGreaterThanOrEqual(6.0, Client::backoff(10));
        }
    }
}

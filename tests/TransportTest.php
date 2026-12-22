<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Psr\Http\Client\ClientInterface;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;
use Qwiktest\Client;
use Qwiktest\Exception\ConnectionException;
use Qwiktest\Exception\NotFoundException;
use Qwiktest\Tests\FakeTransport as F;
use Qwiktest\Transport\CurlTransport;
use Qwiktest\Transport\Psr18Transport;
use Qwiktest\Transport\StreamTransport;
use Qwiktest\Transport\TransportInterface;

/** Real HTTP against a local server (php -S tests/server/router.php): curl, PHP streams and a PSR-18 client. */
final class TransportTest extends TestCase
{
    /** @var resource|null */
    private static $server = null;
    private static string $base = '';

    public static function setUpBeforeClass(): void
    {
        $port = random_int(20000, 40000);
        self::$base = 'http://127.0.0.1:' . $port;
        self::$server = proc_open([PHP_BINARY, '-S', '127.0.0.1:' . $port, __DIR__ . '/server/router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes);
        for ($i = 0; $i < 50; $i++) {
            if (@fsockopen('127.0.0.1', $port)) {
                return;
            }
            usleep(100_000);
        }
        self::fail('local server did not start');
    }

    public static function tearDownAfterClass(): void
    {
        if (is_resource(self::$server)) {
            proc_terminate(self::$server);
            proc_close(self::$server);
        }
    }

    /** @return iterable<string, array{0: \Closure(): TransportInterface}> */
    public static function transports(): iterable
    {
        yield 'curl' => [fn () => new CurlTransport()];
        yield 'streams' => [fn () => new StreamTransport()];
        yield 'psr-18' => [fn () => new Psr18Transport(new TinyPsr18Client(), new Psr17Factory(), new Psr17Factory())];
    }

    /** @dataProvider transports */
    public function testRealRoundTrip(\Closure $make): void
    {
        $client = new Client(F::TEST_KEY, ['base_url' => self::$base, 'transport' => $make()]);
        $echo = $client->enrollments->create(['test_id' => 'tst_1', 'students' => [['name' => 'आशा', 'email' => 'a@example.com']]], ['idempotency_key' => 'wc-order-1-2']);
        $this->assertSame('POST', $echo['method']);
        $this->assertSame('/v1/enrollments', $echo['path']);
        $this->assertSame('Bearer ' . F::TEST_KEY, $echo['headers']['authorization']);
        $this->assertSame('wc-order-1-2', $echo['headers']['idempotency-key']);
        $this->assertSame('application/json', $echo['headers']['content-type']);
        $this->assertSame(['test_id' => 'tst_1', 'students' => [['name' => 'आशा', 'email' => 'a@example.com']]], json_decode($echo['body'], true));
        $this->assertSame(7, $client->lastResponse['rate_limit']['remaining']);
        $this->assertSame('req_local', $client->lastResponse['request_id']);

        $list = $client->tests->list(['status' => 'published', 'updated_since' => '2026-12-01T00:00:00Z'])->page();
        $this->assertSame([], $list->data); // the echo has no data: an empty page, not an error

        try {
            $client->request('GET', '/v1/missing');
            $this->fail('no error');
        } catch (NotFoundException $error) {
            $this->assertSame('req_404', $error->requestId);
        }
    }

    /** @dataProvider transports */
    public function testRetryOverRealHttp(\Closure $make): void
    {
        @unlink(sys_get_temp_dir() . '/qt-busy');
        $client = new Client(F::TEST_KEY, ['base_url' => self::$base, 'transport' => $make()]);
        $echo = $client->request('POST', '/v1/busy', [], ['x' => 1]);
        $this->assertSame('/v1/busy', $echo['path']);
        $this->assertSame(1, $client->lastResponse['retries']);
    }

    public function testTimeoutAndRefusedConnection(): void
    {
        foreach ([new CurlTransport(), new StreamTransport()] as $transport) {
            $client = new Client(F::TEST_KEY, ['base_url' => self::$base, 'transport' => $transport, 'timeout' => 0.5, 'max_retries' => 0]);
            try {
                $client->request('GET', '/slow');
                $this->fail('no timeout');
            } catch (ConnectionException $error) {
                $this->assertSame('TIMEOUT', $error->errorCode, $transport::class);
            }
            $client = new Client(F::TEST_KEY, ['base_url' => 'http://127.0.0.1:1', 'transport' => $transport, 'max_retries' => 0]);
            try {
                $client->me();
                $this->fail('no error');
            } catch (ConnectionException $error) {
                $this->assertSame('CONNECTION_ERROR', $error->errorCode, $transport::class);
            }
        }
    }
}

/** The smallest PSR-18 client: enough to prove Psr18Transport's mapping. */
final class TinyPsr18Client implements ClientInterface
{
    public function sendRequest(RequestInterface $request): ResponseInterface
    {
        $headers = [];
        foreach ($request->getHeaders() as $name => $values) {
            $headers[$name] = implode(', ', $values);
        }
        $body = (string) $request->getBody();
        $reply = (new CurlTransport())->send($request->getMethod(), (string) $request->getUri(), $headers, $body === '' ? null : $body, 10);
        return new Response($reply->status, $reply->headers, $reply->body);
    }
}

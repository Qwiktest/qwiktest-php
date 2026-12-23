<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use PHPUnit\Framework\TestCase;
use Qwiktest\Client;
use Qwiktest\Exception\QwiktestException;
use Qwiktest\Exception\ValidationException;
use Qwiktest\Generated\Operations;
use Qwiktest\Tests\FakeTransport as F;

final class ClientTest extends TestCase
{
    public function testKeysAndModes(): void
    {
        $this->assertSame('test', (new Client(F::TEST_KEY))->mode);
        $this->assertTrue((new Client(F::TEST_KEY))->isSandbox());
        $this->assertSame('live', (new Client(F::LIVE_KEY))->mode);
        $this->assertSame('https://open.qwiktest.in', (new Client(F::LIVE_KEY))->baseUrl);
        try {
            new Client('sk_wrong');
            $this->fail('accepted a bad key');
        } catch (QwiktestException $error) {
            $this->assertSame('UNAUTHORIZED', $error->errorCode);
        }
        putenv('QWIKTEST_API_KEY=' . F::LIVE_KEY);
        putenv('QWIKTEST_BASE_URL=https://mock.example.test/');
        try {
            $client = new Client();
            $this->assertSame('live', $client->mode);
            $this->assertSame('https://mock.example.test', $client->baseUrl);
        } finally {
            putenv('QWIKTEST_API_KEY');
            putenv('QWIKTEST_BASE_URL');
        }
        $this->expectException(QwiktestException::class);
        new Client();
    }

    public function testNeverShowsTheKey(): void
    {
        $fake = new F(F::error('NOT_FOUND', 404));
        $client = $fake->client();
        $this->assertStringNotContainsString(F::TEST_KEY, print_r($client, true));
        ob_start();
        var_dump($client);
        $this->assertStringNotContainsString(F::TEST_KEY, (string) ob_get_clean());
        $this->assertStringNotContainsString(F::TEST_KEY, json_encode($client) ?: '');
        try {
            $client->tests->get('tst_1');
        } catch (QwiktestException $error) {
            $this->assertStringNotContainsString(F::TEST_KEY, (string) $error . print_r($error->headers, true));
        }
        $this->expectException(\LogicException::class);
        serialize($client);
    }

    public function testSendsAuthJsonAndUserAgent(): void
    {
        $fake = new F(F::json(['launch_id' => 'lch_1', 'launch_url' => 'https://x.test/l'], 201));
        $client = $fake->client(options: ['app_info' => 'shop/2.0']);
        $launch = $client->launches->create(['test_id' => 'tst_1', 'external_user_id' => 'u1', 'name' => 'आशा ₹', 'email' => 'a@example.com']);
        $this->assertSame('lch_1', $launch['launch_id']);
        $request = $fake->requests[0];
        $this->assertSame('POST', $request['method']);
        $this->assertSame('https://open.example.test/v1/launches', $request['url']);
        $this->assertSame('Bearer ' . F::TEST_KEY, $request['headers']['authorization']);
        $this->assertSame('application/json', $request['headers']['content-type']);
        $this->assertSame('application/json', $request['headers']['accept']);
        $this->assertMatchesRegularExpression('#^qwiktest-php/\d+\.\d+\.\d+ PHP/\S+ shop/2\.0$#', $request['headers']['user-agent']);
        $this->assertStringContainsString('आशा ₹', (string) $request['body']); // UTF-8 kept as is
        $this->assertArrayNotHasKey('qwiktest-version', $request['headers']);
    }

    public function testCallerHeadersCannotReplaceTheKey(): void
    {
        $fake = new F(F::json(['ok' => true]));
        $fake->client()->me(['headers' => ['authorization' => 'Bearer other', 'X-Trace' => '1']]);
        $this->assertSame('Bearer ' . F::TEST_KEY, $fake->requests[0]['headers']['authorization']);
        $this->assertSame('1', $fake->requests[0]['headers']['x-trace']);
    }

    public function testApiVersionHeaderIsOptIn(): void
    {
        $fake = new F(F::json([]));
        $fake->client(options: ['api_version' => Operations::API_VERSION])->me();
        $this->assertSame(Operations::API_VERSION, $fake->requests[0]['headers']['qwiktest-version']);
    }

    public function testPathAndQueryEncoding(): void
    {
        $fake = new F(F::json(['data' => [], 'next_cursor' => null]));
        $client = $fake->client();
        $client->students->eraseByExternalId('wp 7/ä');
        $this->assertSame('/v1/students/by-external-id/wp%207%2F%C3%A4', parse_url($fake->requests[0]['url'], PHP_URL_PATH));
        $client->attempts->list([
            'test_id' => 'tst_1',
            'since' => new \DateTimeImmutable('2026-12-22 15:30:00', new \DateTimeZone('Asia/Kolkata')),
            'group_id' => null,
            'limit' => 50,
        ])->page();
        $this->assertSame(['test_id' => 'tst_1', 'since' => '2026-12-22T10:00:00.000Z', 'limit' => '50'], $fake->requests[1]['query']);
        $client->sections->delete('sec_1', ['move_to' => 'sec_2']);
        $this->assertSame('DELETE', $fake->requests[2]['method']);
        $this->assertSame(['move_to' => 'sec_2'], $fake->requests[2]['query']);
        $this->assertNull($fake->requests[2]['body']);
    }

    public function testEmptyBodyIsAnObjectAndIdsAreRequired(): void
    {
        $fake = new F(F::json(['test_id' => 'tst_1']));
        $client = $fake->client();
        $client->tests->publish('tst_1');
        $this->assertSame('{}', $fake->requests[0]['body']);
        $this->expectException(ValidationException::class);
        $client->tests->get('');
    }

    public function testBodyDateTimesAreSentAsIsoAndBadJsonIsAValidationError(): void
    {
        $fake = new F(F::json([]));
        $client = $fake->client();
        $client->tests->update('tst_1', [
            'starts_at' => new \DateTimeImmutable('2026-12-22 15:30:00', new \DateTimeZone('Asia/Kolkata')),
            'sections' => [['opens_at' => new \DateTime('2027-01-01 00:00:00', new \DateTimeZone('UTC'))]],
        ]);
        $this->assertSame(['starts_at' => '2026-12-22T10:00:00.000Z', 'sections' => [['opens_at' => '2027-01-01T00:00:00.000Z']]], $fake->requests[0]['json']);
        try {
            $client->tests->update('tst_1', ['name' => "\xB1\x31"]);
            $this->fail('sent a body that is not UTF-8');
        } catch (ValidationException $error) {
            $this->assertSame('INVALID_REQUEST', $error->errorCode);
        }
        $this->assertCount(1, $fake->requests);
    }

    public function testLastResponse(): void
    {
        $fake = new F(F::json(['ok' => 1], 200, ['ratelimit-limit' => '600', 'ratelimit-remaining' => '599', 'ratelimit-reset' => '60', 'idempotent-replayed' => 'true']));
        $client = $fake->client();
        $client->enrollments->create(['test_id' => 'tst_1', 'students' => []]);
        $this->assertSame(['limit' => 600, 'remaining' => 599, 'reset' => 60], $client->lastResponse['rate_limit']);
        $this->assertTrue($client->lastResponse['idempotent_replayed']);
        $this->assertSame('req_fake', $client->lastResponse['request_id']);
        $this->assertSame(0, $client->lastResponse['retries']);
    }

    /** Every generated method calls its operation's method and path. */
    public function testEveryOperationIsReachable(): void
    {
        $fake = new F(F::json(['data' => [], 'next_cursor' => null]));
        $client = $fake->client();
        foreach (Operations::OPERATIONS as $name => $spec) {
            $parts = explode('.', $name);
            $method = array_pop($parts);
            $target = $client;
            foreach ($parts as $part) {
                $target = $target->{$part};
            }
            $reflection = new \ReflectionMethod($target, $method);
            $args = [];
            foreach ($reflection->getParameters() as $parameter) {
                if ($parameter->isOptional()) {
                    break;
                }
                $args[] = (string) $parameter->getType() === 'string' ? 'id_' . $parameter->getName() : [];
            }
            $result = $target->{$method}(...$args);
            if ($spec['list']) {
                $this->assertInstanceOf(\Qwiktest\Paginator::class, $result, $name);
                $result->page();
            }
            $last = $fake->requests[array_key_last($fake->requests)];
            $expected = preg_replace_callback('/\{([^}]+)\}/', fn ($m) => 'id_' . lcfirst(str_replace('_', '', ucwords($m[1], '_'))), $spec['path']);
            $this->assertSame($spec['method'] . ' ' . $expected, $last['method'] . ' ' . $last['path'], $name);
            $this->assertSame(in_array($spec['method'], ['POST', 'PATCH', 'DELETE'], true), isset($last['headers']['idempotency-key']), $name . ' idempotency');
        }
        $this->assertGreaterThan(40, count(Operations::OPERATIONS));
    }

    public function testCodingQuestionsAndAiGenerations(): void
    {
        $question = ['question_id' => 'qst_1', 'validated' => false, 'check' => ['status' => 'running']];
        $fake = new F(F::json($question, 201), F::json($question), F::json(['generation_id' => 'cgn_1', 'items' => []], 201));
        $client = $fake->client();
        $client->tests->codingQuestions->create('tst_1', [
            'type' => 'sql',
            'text' => 'List every name.',
            'schema_sql' => 'CREATE TABLE s(name TEXT);',
            'reference' => ['source' => 'SELECT name FROM s;'],
            'cases' => [['kind' => 'sample', 'input' => '']],
        ]);
        $this->assertSame('https://open.example.test/v1/tests/tst_1/coding-questions', $fake->requests[0]['url']);
        $client->codingQuestions->check('qst_1', ['wait_seconds' => 20]);
        $this->assertSame('https://open.example.test/v1/questions/qst_1/coding/check', $fake->requests[1]['url']);
        $this->assertSame(['wait_seconds' => 20], json_decode((string) $fake->requests[1]['body'], true));
        $client->tests->codingGenerations->create('tst_1', ['kind' => 'coding', 'count' => 2, 'topic' => 'Arrays']);
        $this->assertSame('https://open.example.test/v1/tests/tst_1/coding-generations', $fake->requests[2]['url']);
        $this->assertArrayHasKey('idempotency-key', $fake->requests[2]['headers']);
    }
}

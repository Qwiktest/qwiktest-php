<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use PHPUnit\Framework\TestCase;
use Qwiktest\Exception\AuthenticationException;
use Qwiktest\Exception\ConflictException;
use Qwiktest\Exception\NotFoundException;
use Qwiktest\Exception\PermissionException;
use Qwiktest\Exception\QwiktestException;
use Qwiktest\Exception\RateLimitException;
use Qwiktest\Exception\ServerException;
use Qwiktest\Exception\ValidationException;
use Qwiktest\Tests\FakeTransport as F;
use Qwiktest\Transport\HttpResponse;

final class ErrorsTest extends TestCase
{
    /** Every code in packages/shared/src/open-api/errors.ts, with its status, maps to the documented class. */
    public function testEveryApiErrorMapsByStatus(): void
    {
        $codes = [
            'INVALID_REQUEST' => 400, 'UNKNOWN_FIELD' => 400, 'UNAUTHORIZED' => 401, 'PLAN_REQUIRED' => 402, 'FORBIDDEN_SCOPE' => 403,
            'IP_NOT_ALLOWED' => 403, 'API_DISABLED' => 403, 'LIVE_KEY_IN_BROWSER' => 403, 'NOT_FOUND' => 404, 'METHOD_NOT_ALLOWED' => 405,
            'IDEMPOTENCY_CONFLICT' => 409, 'PAYLOAD_TOO_LARGE' => 413, 'UNSUPPORTED_MEDIA_TYPE' => 415, 'MONTHLY_CAP_REACHED' => 429,
            'RETURN_URL_NOT_ALLOWED' => 400, 'LAUNCH_NOT_ALLOWED' => 403, 'CANDIDATE_REMOVED' => 403, 'CANDIDATE_CONFLICT' => 409,
            'TEST_NOT_AVAILABLE' => 409, 'SERIES_NOT_PRIVATE' => 409, 'ENROLLMENT_STARTED' => 409, 'SANDBOX_LIMIT' => 409,
            'GROUP_NAME_TAKEN' => 409, 'PLAN_LIMIT' => 402, 'CHANGE_REFUSED' => 409, 'QUESTION_INVALID' => 400, 'TEST_NOT_DRAFT' => 409,
            'READ_ONLY_QUESTION' => 409, 'VERSION_NOT_SUPPORTED' => 400,
        ];
        $classes = [400 => ValidationException::class, 401 => AuthenticationException::class, 402 => PermissionException::class, 403 => PermissionException::class,
            404 => NotFoundException::class, 405 => ValidationException::class, 409 => ConflictException::class, 413 => ValidationException::class,
            415 => ValidationException::class, 429 => RateLimitException::class];
        foreach ($codes as $code => $status) {
            $fake = new F(F::error($code, $status));
            try {
                $fake->client(options: ['max_retries' => 0])->tests->get('tst_1');
                $this->fail($code);
            } catch (QwiktestException $error) {
                $this->assertInstanceOf($classes[$status], $error, $code);
                $this->assertSame($code, $error->errorCode);
                $this->assertSame($status, $error->status);
                $this->assertSame('msg ' . $code, $error->getMessage());
                $this->assertSame('req_' . strtolower($code), $error->requestId);
            }
        }
        $this->assertInstanceOf(ServerException::class, new (QwiktestException::classFor(500))('INTERNAL', 'x'));
    }

    public function testReasonFieldAndDocUrl(): void
    {
        $fake = new F(F::error('QUESTION_INVALID', 400, [], ['reason' => 'OPTIONS_TOO_FEW', 'field' => 'options', 'doc_url' => 'https://qwiktest.in/developers#errors']));
        try {
            $fake->client()->tests->questions->create('tst_1', ['type' => 'single_mcq']);
        } catch (ValidationException $error) {
            $this->assertSame('OPTIONS_TOO_FEW', $error->reason);
            $this->assertSame('options', $error->field);
            $this->assertSame('https://qwiktest.in/developers#errors', $error->docUrl);
        }
    }

    public function testPlanRefusalFields(): void
    {
        $fake = new F(F::error('PLAN_LIMIT', 402, [], ['reason' => 'PLAN_LIMIT', 'limit' => 'live_tests', 'used' => 1, 'allowed' => 1, 'upgrade_url' => 'https://app.qwiktest.in/account?tab=billing']));
        try {
            $fake->client()->tests->publish('tst_1');
            $this->fail('expected a PermissionException');
        } catch (PermissionException $error) {
            $this->assertSame(['live_tests', 1, 1, 'https://app.qwiktest.in/account?tab=billing'], [$error->limit, $error->used, $error->allowed, $error->upgradeUrl]);
        }
        $fake = new F(F::error('NOT_FOUND', 404, [], ['used' => true, 'allowed' => '2']));
        try {
            $fake->client()->tests->get('tst_1');
            $this->fail('expected a NotFoundException');
        } catch (NotFoundException $error) {
            $this->assertSame([null, null, null], [$error->used, $error->allowed, $error->upgradeUrl]);
        }
    }

    public function testNonJsonReplies(): void
    {
        $fake = new F(new HttpResponse(502, ['x-request-id' => 'req_edge'], '<html>Bad gateway</html>'));
        try {
            $fake->client(options: ['max_retries' => 0])->me();
            $this->fail('no error');
        } catch (ServerException $error) {
            $this->assertSame('INTERNAL', $error->errorCode);
            $this->assertSame('req_edge', $error->requestId);
            $this->assertSame('Qwiktest answered HTTP 502.', $error->getMessage());
        }
        $fake = new F(new HttpResponse(200, [], '<html>login page</html>'));
        try {
            $fake->client()->me();
            $this->fail('no error');
        } catch (QwiktestException $error) {
            $this->assertSame('INVALID_RESPONSE', $error->errorCode);
        }
        $fake = new F(new HttpResponse(204, [], ''));
        $this->assertSame([], $fake->client()->enrollments->delete('enr_1'));
    }
}

# qwiktest/qwiktest-php

The official PHP library for the [Qwiktest API](https://qwiktest.in/developers): enrol students, sign them straight
into a test (SSO launch links), read their results and verify webhooks.

PHP 8.1+. No required dependencies (curl, else PHP streams; any PSR-18 client if you prefer).

## Quickstart (2 minutes)

```sh
composer require qwiktest/qwiktest-php
```

```php
$qt = new Qwiktest\Client(getenv('QWIKTEST_API_KEY')); // qt_test_… (sandbox) or qt_live_…

foreach ($qt->tests->list(['status' => 'published']) as $test) {
    echo $test['test_id'], ' ', $test['name'], PHP_EOL;
}

$launch = $qt->launches->create([
    'test_id' => 'tst_…',
    'external_user_id' => 'user-42',     // your id for the student
    'name' => 'Asha Verma',
    'email' => 'asha@example.com',
]);
header('Location: ' . $launch['launch_url']); // single use, valid about 2 minutes
```

Make a key on **Developers → API keys** in your Qwiktest workspace. Sandbox keys (`qt_test_…`) work on every plan and
see only the sample tests; live keys need Pro or above. Keep the key on your server, never in a browser or app.

## Sell a test on your own site

Your site takes the payment; Qwiktest enrols the buyer, runs the test and sends the result back.

```php
// 1. After YOU verified the payment: put the buyer on the test. The order id as the idempotency key means a
//    retried call (or a double webhook from your gateway) never enrols twice.
$qt->enrollments->create([
    'test_id' => 'tst_…',              // or 'series_id' => 'ser_…' for a private test series
    'students' => [[
        'external_user_id' => 'user-42',
        'name' => 'Asha Verma',
        'email' => 'asha@example.com',
    ]],
    'metadata' => ['order_id' => (string) $orderId],   // echoed in every webhook
], ['idempotency_key' => 'order-' . $orderId]);

// 2. "Start test" button: launch with no test_id opens the student's own My tests page.
$launch = $qt->launches->create(['external_user_id' => 'user-42', 'name' => 'Asha Verma', 'email' => 'asha@example.com']);
header('Location: ' . $launch['launch_url']);
```

## Webhooks

Add an address on **Developers → Webhooks** and copy its signing secret (`whsec_…`). Verify the RAW body:

```php
try {
    $event = Qwiktest\Webhook::verify(
        file_get_contents('php://input'),
        $_SERVER['HTTP_QWIKTEST_SIGNATURE'] ?? null,
        getenv('QWIKTEST_WEBHOOK_SECRET'),   // or [$new, $old] while you switch
    );
} catch (Qwiktest\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}
if ($event['type'] === 'attempt.submitted') {
    $attempt = $event['data']; // external_user_id, test_id, score, max_score, percentile, rank, metadata …
    // Deliveries can repeat: key your write on $event['id'].
}
http_response_code(200);
```

Signatures older than 5 minutes are refused (pass `tolerance:` to change it). During a secret roll both secrets sign.

## Reference

- Every endpoint is a method: `$qt->tests`, `->tests->sections`, `->tests->questions`, `->sections`, `->questions`,
  `->questionBanks`, `->series` (`->series->tests`), `->exports`, `->launches`, `->attempts`, `->enrollments`,
  `->students`, `->groups` (`->groups->members`) and `$qt->me()`. Path ids come first, then the query (GET / DELETE)
  or body (POST / PATCH), then options. Replies are arrays, exactly the JSON in the [docs](https://qwiktest.in/developers).
- Lists (`tests->list`, `attempts->list`, `enrollments->list`, `students->list`, `tests->leaderboard`) return a
  `Paginator`: `foreach` walks every page; `->page()` gives one (`$page->data`, `$page->nextCursor`, `$page->nextPage()`);
  `->toArray(max: 500)`.
- Options per call: `['idempotency_key' => '…', 'timeout' => 10.0, 'max_retries' => 0, 'headers' => [...]]`.
- Retries: network errors, 429 and 5xx are retried twice (0.5 s, 1 s … with jitter, or the API's `Retry-After` up to
  60 s) with the SAME `Idempotency-Key`, so a write never happens twice. The monthly cap and other 4xx are not retried.
- Errors: `Qwiktest\Exception\QwiktestException` and subclasses by status: `AuthenticationException` (401),
  `PermissionException` (402 / 403), `NotFoundException` (404), `ValidationException` (400…), `ConflictException`
  (409), `RateLimitException` (429), `ServerException` (5xx), `ConnectionException` (no reply). Each carries
  `errorCode`, `status`, `requestId` (quote it to support@qwiktest.in), `reason`, `field`, `docUrl`, `retryAfter`, `rateLimit`.
- `$qt->lastResponse` holds the last reply's status, request id and `RateLimit-*` numbers; `$qt->mode` is `test` / `live`.
- Client options: `base_url`, `timeout` (30 s), `max_retries` (2), `transport`
  (`new Qwiktest\Transport\Psr18Transport($psrClient, $requestFactory, $streamFactory)`), `app_info`, `api_version`.
- The key is never printed: `var_dump($qt)` shows only the mode and base URL, and a client cannot be serialised.
- Not covered by a method yet? `$qt->request('GET', '/v1/…', $query, $body, $options)`.

## Development

The classes in `src/Resources` and `src/Generated` are generated from the Qwiktest OpenAPI document, so please open an
issue rather than a pull request for them. Run the tests (PHP 8.1+):

```sh
composer install
vendor/bin/phpunit
```

MIT licence.

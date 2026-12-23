# qwiktest/qwiktest-php

[![Packagist](https://img.shields.io/packagist/v/qwiktest/qwiktest-php.svg)](https://packagist.org/packages/qwiktest/qwiktest-php)
[![PHP](https://img.shields.io/packagist/php-v/qwiktest/qwiktest-php.svg)](https://packagist.org/packages/qwiktest/qwiktest-php)
[![licence: MIT](https://img.shields.io/badge/licence-MIT-blue.svg)](./LICENSE)

The official PHP library for the [Qwiktest API](https://qwiktest.in/developers). Use it to list and build tests,
enrol students, sign them straight into a test (SSO launch links), read their results and verify webhooks.

PHP 8.1+. No required dependencies: it uses curl when present, else PHP streams, or any PSR-18 client you pass.

Full docs: [Quickstart](https://qwiktest.in/developers/quickstart) ·
[Guides](https://qwiktest.in/developers) · [API reference](https://qwiktest.in/developers/reference) ·
[Errors](https://qwiktest.in/developers/errors) · [Rate limits](https://qwiktest.in/developers/rate-limits) ·
[Changelog](./CHANGELOG.md)

## Contents

- [Install](#install)
- [API keys](#api-keys)
- [Quickstart](#quickstart)
- [How calls look](#how-calls-look)
- [SSO launch links](#sso-launch-links)
- [Enrolments](#enrolments)
- [Sell a test on your own site](#sell-a-test-on-your-own-site)
- [Students and groups](#students-and-groups)
- [Test series](#test-series)
- [Build tests and questions](#build-tests-and-questions)
- [Attempts and results](#attempts-and-results)
- [Exports, offline results and recurring tests](#exports-offline-results-and-recurring-tests)
- [Forms and store](#forms-and-store)
- [Embed a test in your page](#embed-a-test-in-your-page)
- [Webhooks](#webhooks)
- [Errors](#errors)
- [Retries, timeouts and idempotency](#retries-timeouts-and-idempotency)
- [Pagination](#pagination)
- [Configuration](#configuration)
- [API version](#api-version)
- [Rate limits](#rate-limits)
- [AI agents and MCP](#ai-agents-and-mcp)
- [Support](#support)

## Install

```sh
composer require qwiktest/qwiktest-php
```

Requirements: PHP 8.1 or newer with `ext-json`. `ext-curl` is used when installed; without it the library uses PHP
streams. On WordPress, the Qwiktest WordPress plugin does this for you (shortcodes, WooCommerce, webhooks).

## API keys

Make a key in the Qwiktest app: **Developers → API keys → New key**. The key is shown once. Keep it in an
environment variable (`QWIKTEST_API_KEY`) or your framework's secrets, never in code.

| | Sandbox `qt_test_…` | Live `qt_live_…` |
| --- | --- | --- |
| Plans | every plan | Pro and above (or a grant from Qwiktest) |
| Sees | the workspace's sample tests, plus tests the key builds itself (max 10) | your real tests, never the samples |
| Limits | separate sandbox limits | your plan's limits |
| Webhooks and events | sandbox ones only | live ones only |

Build against a sandbox key, then swap in a live key. `$qt->mode` is `'test'` or `'live'`; `$qt->isSandbox()` is
`true` for sandbox keys.

**Scopes.** A key carries a list of scopes and every endpoint needs one. Tick only what your code uses.

| Scope | Lets the key |
| --- | --- |
| `tests:read` | read tests, sections and questions |
| `tests:write` | create, change, publish and delete tests |
| `questions:write` | add and change questions and sections |
| `launch:write` | create launch links that sign students in |
| `enrollments:write` | enrol students in tests and test series, and remove them |
| `attempts:read` | read attempts and results |
| `results:write` | import offline (paper / OMR) results |
| `candidates:read` / `candidates:write` / `candidates:delete` | read, change and erase students; manage groups |
| `series:read` / `series:write` | read and change test series |
| `analytics:read` | test analytics and rank lists |
| `exports:write` | results downloads (Excel, CSV, PDF) |
| `forms:read` | registration forms and submissions |
| `orders:read` | store products, orders and buyers |
| `webhooks:manage` | add and remove webhook endpoints, read and resend events |
| `results:answers` (opt-in) | chosen and correct answers in results and webhooks |
| `students:contact` (opt-in) | students' names and emails in results, enrolments and webhooks |

The two opt-in scopes are never ticked by a preset: the workspace owner ticks them one by one.

**Never put a key in JavaScript, HTML or a mobile app.** Anyone can read it there. Call Qwiktest from PHP on your
server only.

## Quickstart

```php
require __DIR__ . '/vendor/autoload.php';

$qt = new Qwiktest\Client(getenv('QWIKTEST_API_KEY')); // new Qwiktest\Client() also reads QWIKTEST_API_KEY

$me = $qt->me();
echo $me['workspace']['name'], ' (', $me['key']['mode'], ')', PHP_EOL;

foreach ($qt->tests->list(['status' => 'published']) as $test) {
    echo $test['test_id'], ' ', $test['name'], PHP_EOL;
}
```

## How calls look

- Path ids come first: `$qt->tests->get('tst_…')`, `$qt->groups->members->add('grp_…', [...])`.
- Then the query (GET / DELETE) or the body (POST / PATCH) as an array: `$qt->attempts->list(['test_id' => 'tst_…'])`.
- Then the options: `['idempotency_key' => '…', 'timeout' => 10.0, 'max_retries' => 0, 'headers' => [...]]`.
- Replies are arrays, exactly the JSON in the [API reference](https://qwiktest.in/developers/reference).

## SSO launch links

A launch link signs a student into your Qwiktest student site with no sign-in screen. Your server already knows who
the student is, so it asks Qwiktest for a link and sends the student there.

```php
$launch = $qt->launches->create([
    'external_user_id' => 'user_42',          // your id for the student: the same id is always the same student
    'name' => 'Asha Verma',
    'email' => 'asha@example.com',
    'phone' => '+91 98765 43210',             // optional; Indian mobiles are saved on the student
    'test_id' => 'tst_…',                     // or 'series_id' => 'ser_…'; leave both out for the student's My tests
    'return_url' => 'https://yoursite.com/my-tests', // optional "Back to your site" address
    'redirect_after_submit' => true,          // optional: after submit, back to return_url?attempt_id=att_…&status=submitted
    'external_ref' => 'order_1001',           // optional: your reference, comes back on the attempt
    'metadata' => ['batch' => '2027'],        // optional: comes back in webhooks
]);
echo $launch['launch_url'], ' ', $launch['launch_id'], ' ', $launch['expires_at'], PHP_EOL;
```

| Field | Required | Rules |
| --- | --- | --- |
| `external_user_id` | yes | 1–128 of letters, digits, `_ . : @ -` |
| `name` | yes | 1–120 characters |
| `email` | yes | a valid email |
| `phone` | no | up to 20 characters |
| `test_id` / `series_id` | no | one or none (none = My tests: every test the student is enrolled in) |
| `return_url` | no | https, on one of your allowed domains |
| `redirect_after_submit` | no | needs `return_url` |
| `external_ref` | no | 1–100 of letters, digits, `_ . : -` |
| `expires_in_seconds` | no | 30 to 604,800 (7 days); default 120 |
| `metadata` | no | up to 20 keys (1–40 characters), string values up to 500 characters |

What to know:

- **Single use, short life.** A link works once and lasts 2 minutes by default. Make a new one for every click on
  your "Start test" button; never store or reuse one. Longer links (up to 7 days) are for WhatsApp, SMS or email.
- **Allowed domains.** `return_url` (and every webhook address) must be https on a domain listed under
  **Developers → Allowed domains**, or the call fails with `RETURN_URL_NOT_ALLOWED`.
- **Who may start.** A launch signs the student in; it does not give access to an exclusive test. Enrol the student
  first (below) for exclusive tests and private series. Live keys launch any published test, or only the tests the
  owner picked under **Developers → Tests open to launch** (`LAUNCH_NOT_ALLOWED` otherwise). Sandbox keys launch
  only sample tests.
- **Idempotency.** Each call gets a fresh random `Idempotency-Key`, so each click gets a new link. If you pass your
  own key, the same key returns the same link for 24 hours: do that only for retries of one click.
- **Status.** `$qt->launches->get($launch['launch_id'])['status']` is `pending`, `used` or `expired`.

### Plain PHP

```php
// start.php: the "Start test" button points here.
require __DIR__ . '/vendor/autoload.php';
session_start();

$user = $_SESSION['user'] ?? null;
if ($user === null) {
    header('Location: /login.php');
    exit;
}

$body = ['external_user_id' => (string) $user['id'], 'name' => $user['name'], 'email' => $user['email']];
if (isset($_GET['test']) && in_array($_GET['test'], $user['test_ids'], true)) { // only tests this user may take
    $body['test_id'] = $_GET['test'];
} // no test_id = My tests

$qt = new Qwiktest\Client(getenv('QWIKTEST_API_KEY'));
$launch = $qt->launches->create($body + ['return_url' => 'https://yoursite.com/my-tests']);
header('Cache-Control: no-store');
header('Location: ' . $launch['launch_url'], true, 302);
exit;
```

### Laravel

```php
// routes/web.php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/tests/{testId}/start', function (Request $request, string $testId) {
    $user = $request->user();
    $launch = app(Qwiktest\Client::class)->launches->create([
        'external_user_id' => (string) $user->id,
        'name' => $user->name,
        'email' => $user->email,
        'test_id' => $testId,
        'return_url' => url('/my-tests'),
    ]);

    return redirect()->away($launch['launch_url'])->header('Cache-Control', 'no-store');
})->middleware('auth');
```

Bind the client once, for example in `AppServiceProvider::register()`:
`$this->app->singleton(Qwiktest\Client::class, fn () => new Qwiktest\Client(config('services.qwiktest.key')));`.

## Enrolments

Enrolling gives a student a place on a test (exclusive tests let them in; open tests just list them) or makes them a
member of a **private** test series (which puts them on every test of the series). A student is created if new,
matched by `external_user_id`, then by email.

```php
$result = $qt->enrollments->create([
    'test_id' => 'tst_…',                  // or 'series_id' => 'ser_…' (one of them)
    'students' => [
        ['external_user_id' => 'user_42', 'name' => 'Asha Verma', 'email' => 'asha@example.com', 'phone' => '+91 98765 43210'],
        ['external_user_id' => 'user_43', 'name' => 'Ravi Kumar', 'email' => 'ravi@example.com'],
    ],
    'notify' => false,                     // true emails each new student an invite (uses email credits)
    'metadata' => ['order_id' => '1001'],  // saved on every enrolment this call makes
]);
echo $result['created'], ' created, ', $result['existing'], ' existing, ', $result['failed'], ' failed', PHP_EOL;
foreach ($result['data'] as $row) {
    if ($row['status'] === 'failed') {
        echo $row['index'], ' ', $row['error']['code'], ': ', $row['error']['message'], PHP_EOL;
    }
}
```

- `name` and `email` are required for each student; `external_user_id`, `phone`, `metadata` and `consent`
  (`['at' => …, 'source' => …]`) are optional.
- Up to **500 students a call**. Each row succeeds or fails on its own: check `failed` and each row's `status`.
- Enrol a whole group: `$qt->enrollments->create(['test_id' => 'tst_…', 'group_id' => 'grp_…'])`.
- A series open to every student cannot take enrolments (`SERIES_NOT_PRIVATE`): make it private on the dashboard.

List and remove:

```php
foreach ($qt->enrollments->list(['test_id' => 'tst_…', 'external_user_id' => 'user_42']) as $e) {
    echo $e['enrollment_id'], ' ', $e['progress'], PHP_EOL; // not_started | started | finished
}
$qt->enrollments->delete('enr_…');
```

`enrollments->list` needs `test_id` or `series_id` (one of them). A student who already started cannot be removed
(`ENROLLMENT_STARTED`); their attempt stays. Names and emails show in enrolments only with `students:contact`.

## Sell a test on your own site

Your site takes the payment. Qwiktest enrols the buyer, runs the test and sends the result back:

1. the payment is confirmed on your site (you verify it);
2. `$qt->enrollments->create`, with the order id as the idempotency key;
3. the "Start" button calls `$qt->launches->create` and redirects;
4. the `attempt.submitted` webhook brings the score (see [Webhooks](#webhooks)).

```php
// 1 + 2. After YOU verified the payment (your gateway's webhook or success page).
// The order id as the idempotency key means a retried call (or a double webhook from your gateway) never enrols twice.
function enrolBuyer(Qwiktest\Client $qt, string $orderId, array $user): void
{
    $result = $qt->enrollments->create([
        'test_id' => 'tst_…',              // or 'series_id' => 'ser_…' for a private test series
        'students' => [[
            'external_user_id' => (string) $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
        ]],
        'metadata' => ['order_id' => $orderId],   // comes back on the attempt and in webhooks
    ], ['idempotency_key' => 'order-' . $orderId]);

    if ($result['failed'] > 0) {
        throw new RuntimeException('Could not enrol; try again later.');
    }
}

// 3. "Start test" button: no test_id opens the student's own My tests page.
function startTests(Qwiktest\Client $qt, array $user): void
{
    $launch = $qt->launches->create([
        'external_user_id' => (string) $user['id'],
        'name' => $user['name'],
        'email' => $user['email'],
        'return_url' => 'https://yoursite.com/my-tests', // must be on Developers → Allowed domains
        'redirect_after_submit' => true,
    ]);
    header('Location: ' . $launch['launch_url'], true, 303);
}
```

- Each start uses a sitting from your plan.
- Refund: find the enrolment with `$qt->enrollments->list(['test_id' => …, 'external_user_id' => …])`, then
  `$qt->enrollments->delete($enrollmentId)`.
- Make the test exclusive (or the series private) on Qwiktest so only enrolled students get in.
- Recipes: [Razorpay / Cashfree payment to enrolment](https://qwiktest.in/developers/recipes/razorpay-cashfree-payment-to-enrolment),
  [Sell tests on your website](https://qwiktest.in/developers/guides/sell-tests-on-your-website).

## Students and groups

```php
foreach ($qt->students->list(['external_user_id' => 'user_42']) as $s) {
    echo $s['student_id'], PHP_EOL;
}
$student = $qt->students->get('cnd_…');
$qt->students->update('cnd_…', ['metadata' => ['batch' => '2027']]);
$qt->students->eraseByExternalId('user_42'); // removes the student and their results (data deletion requests)

$group = $qt->groups->create(['name' => 'Batch A']);
$qt->groups->members->add($group['group_id'], ['external_user_ids' => ['user_42', 'user_43']]);
$qt->groups->members->remove($group['group_id'], 'cnd_…');
$groups = $qt->groups->list()['data'];
$qt->enrollments->create(['test_id' => 'tst_…', 'group_id' => $group['group_id']]); // a whole group at once
```

Student ids start with `cnd_`. Names, emails and phones are `null` unless the key has `students:contact`; searching
by `email` needs it too.

## Test series

```php
$series = $qt->series->create(['name' => 'SSC 2027', 'order' => 'in_order', 'access' => 'private', 'test_ids' => ['tst_…']]);
$qt->series->tests->add($series['series_id'], ['test_ids' => ['tst_…']]);
$qt->series->tests->remove($series['series_id'], 'tst_…');
$qt->series->setStatus($series['series_id'], ['status' => 'live']);
$board = $qt->series->leaderboard($series['series_id'], ['page' => 1]);
$progress = $qt->series->progress($series['series_id'], 'cnd_…');
```

Enrol students in a private series with `$qt->enrollments->create(['series_id' => …, 'students' => […]])` and launch
them into it with `$qt->launches->create(['series_id' => …, …])`. Series need live keys. Guide:
[Test series](https://qwiktest.in/developers/guides/test-series).

## Build tests and questions

```php
// A draft with two sections (the second gives each student 20 of its questions).
$test = $qt->tests->create([
    'name' => 'Weekly mock 12',
    'duration_minutes' => 60,
    'access' => 'exclusive',
    'sections' => [['name' => 'Maths'], ['name' => 'GK', 'pick' => ['count' => 20]]],
]);
$sections = $qt->tests->sections->list($test['test_id'])['data'];

$added = $qt->tests->questions->batch($test['test_id'], [
    'questions' => [
        ['type' => 'single_mcq', 'text' => '2 + 2 = ?', 'options' => [['text' => '3'], ['text' => '4', 'correct' => true]], 'section_id' => $sections[0]['section_id']],
        ['type' => 'true_false', 'text' => 'Water boils at 100 °C at sea level', 'answer' => true],
    ],
]); // up to 200; each saved or refused on its own
foreach ($added['data'] as $row) {
    if ($row['error'] !== null) {
        echo $row['index'], ' ', $row['error']['reason'], ' ', $row['error']['field'], PHP_EOL;
    }
}

$qt->tests->publish($test['test_id'], ['expected_students' => '100_500']); // 402 PLAN_LIMIT past the plan's live tests
```

- Copy a test: `$qt->tests->create(['name' => …, 'copy_from' => 'tst_…', 'publish' => true])`.
- Questions: `$qt->tests->questions->list / create / batch / fromBank / reorder`, `$qt->questions->update / delete`.
- Sections: `$qt->tests->sections->list / create / reorder`, `$qt->sections->update / delete`.
- Tests: `$qt->tests->get / update / delete` (drafts only), `$qt->tests->releaseResults($id, ['results' => 'full_review'])`,
  `$qt->tests->retest($id, ['external_user_ids' => ['user_42']])`.
- Question banks: `$qt->questionBanks->list()['data']`.

Sandbox keys build only sandbox tests (at most 10, never seen by live keys). Refusals carry a fixed `reason`, for
example `CHANGE_REFUSED` with the reason `SANDBOX_TEST_LIMIT`.

## Attempts and results

```php
// Needs at least one of external_user_id, test_id or series_id.
foreach ($qt->attempts->list(['test_id' => 'tst_…', 'status' => 'finished', 'since' => '2026-12-01T00:00:00Z']) as $attempt) {
    echo $attempt['external_user_id'], ' ', $attempt['score'], '/', $attempt['max_score'], ' rank ', $attempt['rank'], PHP_EOL;
}
$attempt = $qt->attempts->get('att_…');          // sections, questions, rank, metadata
$cert = $qt->attempts->certificate('att_…');     // status, verify_url, pdf_url
$qt->attempts->extraTime('att_…', ['minutes' => 10]);
$qt->attempts->reopen('att_…', ['minutes' => 15, 'notify' => true]);

foreach ($qt->tests->leaderboard('tst_…') as $row) {
    echo $row['rank'], ' ', $row['score'], PHP_EOL;
}
$report = $qt->tests->analytics('tst_…');
```

Filters for `attempts->list`: `external_user_id`, `test_id`, `series_id` (at least one), `status` (`finished` by
default, `in_progress`, `all`), `since` (a string or `DateTimeInterface`), `group_id`, `sort` (`newest` by default,
`oldest`), `limit` (1–100). Attempts carry only your `external_user_id`; the student's name and email come only with
`students:contact`, chosen and correct answers only with `results:answers`.

## Exports, offline results and recurring tests

```php
// Results downloads: create, then poll until download_url is set.
$file = $qt->exports->create(['test_id' => 'tst_…', 'format' => 'xlsx', 'scope' => 'results']);
while (in_array($file['status'], ['queued', 'processing'], true)) {
    sleep(2);
    $file = $qt->exports->get($file['export_id']);
}
echo $file['download_url'], PHP_EOL;

// A test marked "taken on paper": marks or answer sheets (scored by Qwiktest), up to 500 rows.
$qt->tests->offlineResults('tst_…', [
    'mode' => 'responses',
    'rows' => [['email' => 'ravi@example.com', 'name' => 'Ravi', 'responses' => 'B,A,—,C']],
    'add_missing' => true,
]);

// A new test every weekday at 6 am from a question bank (live keys only).
$banks = $qt->questionBanks->list()['data'];
$daily = $qt->recurringTests->create([
    'name' => 'Daily GK',
    'bank_id' => $banks[0]['bank_id'],
    'sections' => [['title' => 'GK', 'pick' => ['mode' => 'random', 'count' => 25]]],
    'recurrence' => ['kind' => 'weekdays', 'time' => '06:00', 'starts_on' => '2027-01-01'],
]);
$qt->recurringTests->runNow($daily['recurring_id']);
```

## Forms and store

Read only.

```php
foreach ($qt->forms->list() as $form) {
    echo $form['form_id'], PHP_EOL;
}
foreach ($qt->forms->submissions->list('frm_…', ['updated_since' => '2026-12-01T00:00:00Z']) as $s) {
    echo $s['submission_id'], PHP_EOL;
}
foreach ($qt->orders->list(['status' => 'paid']) as $order) { // orders:read, live keys
    echo $order['order_id'], PHP_EOL;
}
$order = $qt->orders->get('ord_…');
foreach ($qt->products->list() as $product) {
    echo $product['product_id'], PHP_EOL;
}
foreach ($qt->buyers->list() as $buyer) {
    echo $buyer['buyer_id'], PHP_EOL;
}
```

## Embed a test in your page

An embed shows a launched test inside your own page. Your server makes the launch link (as above) and your page loads
it with `embed.js`. Add your site under **Developers → Allowed domains** first (Pro and above).

```html
<?php $launch = $qt->launches->create(['external_user_id' => 'user_42', 'name' => 'Asha Verma', 'email' => 'asha@example.com', 'test_id' => 'tst_…']); ?>
<div data-qwiktest-launch="<?= htmlspecialchars($launch['launch_url'], ENT_QUOTES) ?>" data-height="auto"></div>
<script src="https://qwiktest.in/embed.js" async></script>
```

Make a new launch for every page view. The frame sends `qt:ready`, `qt:started`, `qt:submitted`, `qt:resize` and
`qt:closed` to your page; use them for your screen only and trust results from the API or a signed webhook. Guide:
[Embed tests](https://qwiktest.in/developers/guides/embed-tests).

## Webhooks

### Add an endpoint

On **Developers → Webhooks** (pick the events, copy the secret `whsec_…`), or from code with `webhooks:manage`:

```php
$hook = $qt->webhookEndpoints->create([
    'url' => 'https://yoursite.com/webhooks/qwiktest',       // https on an allowed domain
    'events' => ['attempt.submitted', 'enrollment.created'], // or ['*'] (the default)
]);
echo $hook['secret'], PHP_EOL; // shown once: store it
$qt->webhookEndpoints->test($hook['endpoint_id']);       // sends a ping
$qt->webhookEndpoints->rollSecret($hook['endpoint_id']); // the old secret keeps signing for 24 hours
$qt->webhookEndpoints->update($hook['endpoint_id'], ['events' => ['*']]);
$qt->webhookEndpoints->delete($hook['endpoint_id']);     // also fine when already gone
```

Endpoints and events belong to the key's mode: a sandbox key sees only sandbox ones.

### Events

| Event | When |
| --- | --- |
| `attempt.started` | a student started a test |
| `attempt.submitted` | a student finished (pressed Submit, time ran out, or the server closed it) |
| `attempt.rescored` | marks changed after an answer key fix |
| `attempt.graded` | a teacher released the marks for written answers |
| `enrollment.created` / `enrollment.removed` | a place on a test or private series was given / taken back |
| `test.published` / `test.closed` | a test went live (again) / was closed or archived |
| `results.released` | a test's results were shown to its students |
| `certificate.issued` | a student's certificate was made |
| `form.submitted` | someone registered through a registration form |
| `order.paid` / `order.refunded` | a store order was paid / refunded |
| `student.erased` | a student was erased |
| `ping` | the Test button or `webhookEndpoints->test` |

Every delivery is `{ id, type, created, mode, livemode, data }`. For `attempt.*` events `data` is the same attempt
`$qt->attempts->get()` returns.

### Verify the signature

Every delivery carries `Qwiktest-Signature: t=…,v1=…` (HMAC-SHA256 over `"<t>.<raw body>"`). Verify it on the
**raw** body (`php://input`, never re-encoded JSON), answer 2xx within 10 seconds, and dedupe by `$event['id']`.

```php
// webhook.php
require __DIR__ . '/vendor/autoload.php';

try {
    $event = Qwiktest\Webhook::verify(
        (string) file_get_contents('php://input'),
        $_SERVER['HTTP_QWIKTEST_SIGNATURE'] ?? null,
        (string) getenv('QWIKTEST_WEBHOOK_SECRET'), // or [$new, $old] while you switch secrets
    );
} catch (Qwiktest\Exception\SignatureVerificationException $e) {
    http_response_code(400);
    exit;
}

if ($event['type'] === 'attempt.submitted') {
    $attempt = $event['data']; // external_user_id, external_ref, test_id, score, max_score, rank, metadata …
    // Deliveries can repeat: key your write on $event['id'].
}
http_response_code(200);
```

Laravel (put the route in `routes/api.php`, which has no CSRF check):

```php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Qwiktest\Exception\SignatureVerificationException;
use Qwiktest\Webhook;

Route::post('/webhooks/qwiktest', function (Request $request) {
    try {
        $event = Webhook::verify(
            $request->getContent(),
            $request->header('Qwiktest-Signature'),
            (string) config('services.qwiktest.webhook_secret'),
        );
    } catch (SignatureVerificationException $e) {
        return response()->json(['error' => 'bad signature'], 400);
    }
    // Dispatch a job keyed on $event['id'] …
    return response()->json(['received' => true]);
});
```

A timestamp more than 5 minutes off is refused (pass `tolerance: 600` to change it, in seconds).
`Webhook::constructEvent()` does the same as `Webhook::verify()`.

### Retries, resend and sandbox

- A delivery that fails (no 2xx within 10 seconds) is retried after 1 min, 5 min, 30 min, 2 h, 6 h and 12 h (about
  21 hours), then marked failed. Deliveries are at least once and not in order.
- Events are kept 90 days. Poll, resend, preview or simulate them:

```php
foreach ($qt->events->list(['type' => 'attempt.submitted', 'since' => '2026-12-01T00:00:00Z']) as $event) {
    echo $event['id'], PHP_EOL;
}
$event = $qt->events->get('evt_…');
$qt->events->resend('evt_…');                  // same event id, so your handler can skip repeats
$sample = $qt->events->sample('order.paid');   // what the data looks like
$sandbox = new Qwiktest\Client('qt_test_…');
$sandbox->events->simulate(['type' => 'attempt.submitted']); // sandbox keys only: a real signed delivery
```

Guide: [Webhooks](https://qwiktest.in/developers/guides/webhooks).

## Errors

Every failure throws `Qwiktest\Exception\QwiktestException` (or a subclass) with these read-only properties:

| Property | |
| --- | --- |
| `errorCode` | the API's code (`NOT_FOUND`, `RATE_LIMITED`…), or `CONNECTION_ERROR` / `TIMEOUT` / `INVALID_RESPONSE` from the library |
| `status` | HTTP status; `null` when no reply arrived |
| `getMessage()` | a plain sentence |
| `requestId` | quote it to support |
| `reason` | the rule that refused the call (with `PLAN_LIMIT`, `CHANGE_REFUSED`, `QUESTION_INVALID`), e.g. `SANDBOX_TEST_LIMIT` |
| `field` | the field to fix: the API's `param` (with `INVALID_REQUEST`, `UNKNOWN_FIELD`), e.g. `students.0.email` |
| `docUrl` | the docs page for this code (`https://qwiktest.in/developers/errors#<CODE>`) |
| `limit` | which limit was hit: a rate limit, or a plan limit such as `live_tests` |
| `used`, `allowed` | plan refusals (402): how much the account uses and what the plan allows (`-1` unlimited, `0` not on the plan) |
| `upgradeUrl` | plan refusals (402): where the account owner upgrades |
| `retryAfter` | seconds the API asked to wait |
| `rateLimit` | `['limit' => …, 'remaining' => …, 'reset' => …]` from the `RateLimit-*` headers |
| `headers` | the reply's headers (lower-case names) |

```php
use Qwiktest\Exception\NotFoundException;
use Qwiktest\Exception\QwiktestException;
use Qwiktest\Exception\ValidationException;

try {
    $qt->tests->get('tst_…');
} catch (NotFoundException $e) {
    echo 'Wrong id, or another workspace\'s', PHP_EOL;
} catch (ValidationException $e) {
    echo $e->errorCode, ' ', $e->field, ' ', $e->docUrl, PHP_EOL;
} catch (QwiktestException $e) {
    echo $e->errorCode, ' ', $e->reason, ' ', $e->requestId, PHP_EOL;
}
```

| Class (`Qwiktest\Exception\…`) | Status | Examples |
| --- | --- | --- |
| `ValidationException` | 400, 405, 413, 415 | `INVALID_REQUEST`, `UNKNOWN_FIELD`, `RETURN_URL_NOT_ALLOWED`, `QUESTION_INVALID` |
| `AuthenticationException` | 401 | missing, wrong, revoked or expired key |
| `PermissionException` | 402, 403 | `PLAN_REQUIRED`, `PLAN_LIMIT`, `FORBIDDEN_SCOPE`, `IP_NOT_ALLOWED`, `LAUNCH_NOT_ALLOWED` |
| `NotFoundException` | 404 | unknown id (sandbox keys see only sample tests) |
| `ConflictException` | 409 | `CANDIDATE_CONFLICT`, `TEST_NOT_AVAILABLE`, `ENROLLMENT_STARTED`, `IDEMPOTENCY_CONFLICT` |
| `RateLimitException` | 429 | `RATE_LIMITED` (retried for you) or `MONTHLY_CAP_REACHED` |
| `ServerException` | 5xx | after the retries ran out |
| `ConnectionException` | – | network error or timeout (`CONNECTION_ERROR`, `TIMEOUT`) |
| `SignatureVerificationException` | – | a webhook did not verify |

## Retries, timeouts and idempotency

- Network errors, timeouts, 429 and 5xx (not 501) are retried twice with jittered backoff (0.5 s, 1 s, …), waiting
  for the API's `Retry-After` when it sends one (up to 60 seconds; a longer wait throws at once). Other 4xx errors and
  `MONTHLY_CAP_REACHED` are never retried.
- Every POST, PATCH and DELETE carries an `Idempotency-Key`, the same one on each retry, so a retry never acts twice.
  Pass your own (8–100 of `A–Z a–z 0–9 _ . : -`) when an action must never happen twice even across restarts, such as
  an enrolment for an order.
- Each try times out after 30 seconds.

```php
$patient = new Qwiktest\Client(getenv('QWIKTEST_API_KEY'), ['max_retries' => 3, 'timeout' => 10.0]);
$patient->tests->get('tst_…', ['timeout' => 5.0, 'max_retries' => 0]);
$patient->enrollments->create(
    ['test_id' => 'tst_…', 'students' => [['name' => 'Asha Verma', 'email' => 'asha@example.com']]],
    ['idempotency_key' => 'order-1001'],
);
echo $patient->lastResponse['request_id'], ' ', var_export($patient->lastResponse['idempotent_replayed'], true), PHP_EOL;
```

`$qt->lastResponse` holds the last reply's `status`, `headers`, `request_id`, `rate_limit`, `idempotent_replayed`
and `retries`.

## Pagination

List methods return a `Qwiktest\Paginator`. Nothing is fetched until you use it.

```php
foreach ($qt->tests->list() as $test) { // every item, page after page
    echo $test['name'], PHP_EOL;
}

$page = $qt->tests->list(['limit' => 20])->page(); // one page: ->data, ->nextCursor, ->hasMore(), ->nextPage()
$next = $page->nextPage();                          // null on the last page
if ($page->nextCursor !== null) {
    $resumed = $qt->tests->list(['cursor' => $page->nextCursor])->page(); // resume from a saved cursor
}
$all = $qt->tests->list()->toArray(max: 500);
```

Paged lists: `tests->list`, `tests->leaderboard`, `attempts->list`, `enrollments->list`, `students->list`,
`events->list`, `forms->list`, `forms->submissions->list`, `orders->list`, `products->list`, `buyers->list`. Other
lists (`groups->list`, `series->list`, `questionBanks->list`, `webhookEndpoints->list`, `tests->sections->list`…)
return everything in one reply (`['data' => [...]]`).

## Configuration

```php
$configured = new Qwiktest\Client(getenv('QWIKTEST_API_KEY'), [
    'base_url' => 'https://open.qwiktest.in', // default: QWIKTEST_BASE_URL, else this
    'timeout' => 30.0,                        // seconds per try
    'max_retries' => 2,                       // retries after the first try
    'app_info' => 'my-lms/2.1',               // added to the User-Agent
    'api_version' => '2026-12-22',            // sent as Qwiktest-Version
]);
```

| Option | Default | |
| --- | --- | --- |
| `$apiKey` (first argument) | `QWIKTEST_API_KEY` | |
| `base_url` | `QWIKTEST_BASE_URL`, else `https://open.qwiktest.in` | |
| `timeout` | `30.0` | seconds per try |
| `max_retries` | `2` | |
| `transport` | curl, else PHP streams | any `Qwiktest\Transport\TransportInterface` |
| `app_info` | | added to the User-Agent |
| `api_version` | none (the API's current version) | sent as `Qwiktest-Version` |

Bring your own HTTP client (Guzzle, Symfony HttpClient…) through PSR-18:

```php
$psr17 = new Nyholm\Psr7\Factory\Psr17Factory(); // any PSR-17 request and stream factory
$viaGuzzle = new Qwiktest\Client(getenv('QWIKTEST_API_KEY'), [
    'transport' => new Qwiktest\Transport\Psr18Transport(new GuzzleHttp\Client(), $psr17, $psr17),
]);
```

The key is never printed: `var_dump($qt)` shows only the mode, base URL, timeout and retries, and a client cannot be
serialised. An endpoint with no method in this version: `$qt->request('GET', '/v1/…', $query, $body, $options)`.

## API version

Every reply carries `Qwiktest-Version` (today `2026-12-22`). Pass `'api_version' => '2026-12-22'` to pin the behaviour
you built against. An unknown version answers 400 `VERSION_NOT_SUPPORTED`. New fields can appear at any time;
removing or renaming anything gets a new version ([API changelog](https://qwiktest.in/developers/changelog)).

## Rate limits

Limits are per billing account: requests per minute, launches per minute and requests per month (sandbox keys count
apart). `$qt->me()['limits']` returns the key's limits and `$qt->lastResponse['rate_limit']` the live numbers. A 429
`RATE_LIMITED` is retried for you; `MONTHLY_CAP_REACHED` is not. Details and higher limits:
[qwiktest.in/developers/rate-limits](https://qwiktest.in/developers/rate-limits).

## AI agents and MCP

The same keys work for AI agents. Connect an MCP client (Claude Code, Claude Desktop, Cursor, VS Code) to
`https://open.qwiktest.in/mcp` with `Authorization: Bearer <key>`, or give the agent
[llms-api.txt](https://qwiktest.in/llms-api.txt) or the OpenAPI file (`https://open.qwiktest.in/v1/openapi.json`).
Use a sandbox key while you try it. Guide: [AI agents and MCP](https://qwiktest.in/developers/guides/ai-agents-mcp).

## Support

- Docs: [qwiktest.in/developers](https://qwiktest.in/developers) · [API reference](https://qwiktest.in/developers/reference) ·
  [Errors](https://qwiktest.in/developers/errors) · [SDKs](https://qwiktest.in/developers/sdks)
- Email: support@qwiktest.in (send the `requestId` from the exception)
- Changes: [CHANGELOG.md](./CHANGELOG.md) for this library, the [API changelog](https://qwiktest.in/developers/changelog)
  for the API

## Development

The classes in `src/Resources` and `src/Generated` are generated from the Qwiktest OpenAPI document, so please open an
issue rather than a pull request for them. Run the tests (PHP 8.1+):

```sh
composer install
vendor/bin/phpunit
```

MIT licence.

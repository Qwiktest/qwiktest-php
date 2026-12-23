# Changelog

All notable changes to `qwiktest/qwiktest-php`. The API itself has its own changelog at
[qwiktest.in/developers/changelog](https://qwiktest.in/developers/changelog).

## 0.1.3 (2026-12-23)

- Pictures, audio and video for questions: `$qt->media->create` (then PUT the bytes to `upload.url` with your key and
  the signed Content-Type) and `$qt->media->fromUrl` (Qwiktest downloads a public https link). Send the reply's
  `media_id` (`med_…`) on a question or an option.
- Coding (DSA) and SQL questions: `$qt->tests->codingQuestions->create`, `$qt->codingQuestions->get` / `update` /
  `addCases` / `check` (async: pass `wait_seconds` up to 25, then poll `get`). Hidden cases, the reference and
  must-fail answers are write-only.
- AI-written coding / SQL questions: `$qt->tests->codingGenerations->create` (live keys, AI credits),
  `$qt->codingGenerations->get` and `regenerate`.

## 0.1.2 (2026-12-23)

- Plan refusals (402) carry `used`, `allowed` and `upgradeUrl`, so an app can say "1 of 1 live tests used" and link to the upgrade page.
- `DateTimeInterface` values in a request body are sent as UTC ISO 8601 strings (as in a query); `json_encode` wrote
  their internals before. A body that cannot be JSON (e.g. text that is not UTF-8) throws `ValidationException`
  instead of a bare `JsonException`.

## 0.1.1 (2026-12-23)

- PHP 8.5: no deprecation notices from the curl transport (`curl_close` is no longer called).
- `QwiktestException::$field` is now filled from the API's `param` too, so `INVALID_REQUEST` and `UNKNOWN_FIELD`
  errors name the field to fix (e.g. `students.0.email`). `$reason` names the rule that refused the call.
- A detailed README: keys and scopes, SSO launch links in depth (fields, single use, allowed domains, idempotency,
  plain PHP and Laravel), enrolments and the "sell on your site" flow, students and groups, test series, authoring,
  attempts and results, exports, offline results, recurring tests, forms and store, embeds, webhooks (events,
  signatures, retries, resend, simulate), errors, retries, pagination, configuration, API version and MCP.

## 0.1.0 (2026-12-22)

- First release: every public API endpoint as a method, auto-pagination, retries with the same `Idempotency-Key`,
  typed exceptions, `Webhook::verify`, and transports for curl, PHP streams and any PSR-18 client. PHP 8.1+, no
  required dependencies.

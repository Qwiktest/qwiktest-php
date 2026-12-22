# Changelog

All notable changes to `qwiktest/qwiktest-php`. The API itself has its own changelog at
[qwiktest.in/developers/changelog](https://qwiktest.in/developers/changelog).

## 0.1.1 (2026-12-23)

- `QwiktestException::$field` is now filled from the API's `param` too, so `INVALID_REQUEST` and `UNKNOWN_FIELD`
  errors name the field to fix (e.g. `students.0.email`). `$reason` names the rule that refused the call.
- A detailed README: keys and scopes, SSO launch links in depth (fields, single use, allowed domains, idempotency,
  plain PHP and Laravel), enrolments and the "sell on your site" flow, students and groups, test series, authoring,
  attempts and results, exports, offline results, recurring tests, forms and store, embeds, webhooks (events,
  signatures, retries, resend, simulate), errors, retries, pagination, configuration, API version and MCP.
- PHP 8.5: no deprecation notices from the curl transport (`curl_close` is no longer called).

## 0.1.0 (2026-12-22)

- First release: every public API endpoint as a method, auto-pagination, retries with the same `Idempotency-Key`,
  typed exceptions, `Webhook::verify`, and transports for curl, PHP streams and any PSR-18 client. PHP 8.1+, no
  required dependencies.

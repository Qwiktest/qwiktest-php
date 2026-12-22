<?php

declare(strict_types=1);

namespace Qwiktest;

use Qwiktest\Exception\SignatureVerificationException;

/**
 * Webhook signatures (the same rules as the Qwiktest server uses to sign them):
 *
 *     Qwiktest-Signature: t=<unix seconds>,v1=<hex HMAC-SHA256(secret, "<t>.<raw body>")>[,v1=<…>]
 *
 * A second v1 appears for 24 hours after the endpoint's secret is rolled, so any matching v1 is enough.
 *
 *     $event = Qwiktest\Webhook::verify(file_get_contents('php://input'), $_SERVER['HTTP_QWIKTEST_SIGNATURE'] ?? null, $secret);
 */
final class Webhook
{
    public const SIGNATURE_HEADER = 'Qwiktest-Signature';
    public const DEFAULT_TOLERANCE = 300;

    /**
     * Checks the signature over the RAW body (never re-encoded JSON) and returns the decoded event.
     *
     * @param string|list<string> $secret one secret, or several while you switch (any one matching is enough)
     * @param int $tolerance seconds either side of now (0 turns the check off: not recommended)
     * @param int|null $now unix seconds (for tests)
     * @return array<string, mixed>
     * @throws SignatureVerificationException
     */
    public static function verify(string $payload, ?string $signatureHeader, string|array $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): array
    {
        $secrets = array_values(array_filter(is_array($secret) ? $secret : [$secret], static fn ($s): bool => is_string($s) && $s !== ''));
        if ($secrets === []) {
            throw new SignatureVerificationException('No webhook secret given. Copy it (whsec_…) from Developers → Webhooks.');
        }
        if ($signatureHeader === null || $signatureHeader === '') {
            throw new SignatureVerificationException('Missing ' . self::SIGNATURE_HEADER . ' header.');
        }
        $timestamp = null;
        $signatures = [];
        foreach (explode(',', $signatureHeader) as $part) {
            $at = strpos($part, '=');
            if ($at === false) {
                continue;
            }
            $name = trim(substr($part, 0, $at));
            $value = trim(substr($part, $at + 1));
            if ($name === 't' && preg_match('/^\d{1,12}$/', $value)) {
                $timestamp = (int) $value;
            } elseif ($name === 'v1' && preg_match('/^[0-9a-fA-F]{64}$/', $value)) {
                $signatures[] = strtolower($value);
            }
        }
        if ($timestamp === null || $signatures === []) {
            throw new SignatureVerificationException('Malformed ' . self::SIGNATURE_HEADER . ' header.');
        }
        $now ??= time();
        if ($tolerance > 0 && abs($now - $timestamp) > $tolerance) {
            throw new SignatureVerificationException('Webhook timestamp is outside the tolerance (possible replay). Check your server clock.');
        }
        $matched = false;
        foreach ($secrets as $candidate) {
            $expected = hash_hmac('sha256', $timestamp . '.' . $payload, $candidate);
            foreach ($signatures as $signature) {
                if (hash_equals($expected, $signature)) {
                    $matched = true;
                }
            }
        }
        if (!$matched) {
            throw new SignatureVerificationException('Webhook signature does not match. Check the secret and that the body is the raw bytes received.');
        }
        try {
            $event = json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new SignatureVerificationException('Webhook body is not valid JSON.');
        }
        if (!is_array($event)) {
            throw new SignatureVerificationException('Webhook body is not a JSON object.');
        }
        return $event;
    }

    /**
     * Same as verify().
     *
     * @param string|list<string> $secret
     * @return array<string, mixed>
     */
    public static function constructEvent(string $payload, ?string $signatureHeader, string|array $secret, int $tolerance = self::DEFAULT_TOLERANCE, ?int $now = null): array
    {
        return self::verify($payload, $signatureHeader, $secret, $tolerance, $now);
    }
}

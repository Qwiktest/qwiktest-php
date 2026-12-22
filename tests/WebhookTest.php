<?php

declare(strict_types=1);

namespace Qwiktest\Tests;

use PHPUnit\Framework\TestCase;
use Qwiktest\Exception\SignatureVerificationException;
use Qwiktest\Webhook;

/** The cases were signed by the server's own signWebhook (tests/fixtures/webhook-signatures.json). */
final class WebhookTest extends TestCase
{
    /** @return iterable<string, array{0: array<string, mixed>}> */
    public static function cases(): iterable
    {
        $file = json_decode((string) file_get_contents(__DIR__ . '/fixtures/webhook-signatures.json'), true, 512, JSON_THROW_ON_ERROR);
        foreach ($file['cases'] as $case) {
            yield $case['name'] => [$case];
        }
    }

    /**
     * @dataProvider cases
     * @param array<string, mixed> $case
     */
    public function testAgreesWithTheServerSigner(array $case): void
    {
        $call = fn () => Webhook::verify($case['body'], $case['header'], $case['secrets'], $case['tolerance'] ?? Webhook::DEFAULT_TOLERANCE, $case['now']);
        if ($case['valid']) {
            $event = $call();
            $this->assertSame(json_decode($case['body'], true), $event);
            $this->assertStringStartsWith('evt_', $event['id']);
            return;
        }
        try {
            $call();
            $this->fail('accepted: ' . $case['name']);
        } catch (SignatureVerificationException $error) {
            $this->assertSame('SIGNATURE_INVALID', $error->errorCode);
            $expected = ['timestamp' => '/tolerance/', 'signature' => '/does not match/', 'header' => '/(Missing|Malformed)/', 'secret' => '/No webhook secret/'][$case['reason']];
            $this->assertMatchesRegularExpression($expected, $error->getMessage());
        }
    }

    public function testFixturesCoverBothOutcomes(): void
    {
        $cases = array_column(iterator_to_array(self::cases(), false), 0);
        $this->assertGreaterThan(5, count(array_filter($cases, fn ($c) => $c['valid'])));
        $this->assertGreaterThan(5, count(array_filter($cases, fn ($c) => !$c['valid'])));
    }

    public function testDefaultClockRefusesOldSignaturesAndNonJson(): void
    {
        $header = 't=1766400000,v1=' . hash_hmac('sha256', '1766400000.{}', 'whsec_x');
        try {
            Webhook::verify('{}', $header, 'whsec_x');
            $this->fail('stale accepted');
        } catch (SignatureVerificationException $error) {
            $this->assertStringContainsString('tolerance', $error->getMessage());
        }
        $now = time();
        $this->assertSame([], Webhook::constructEvent('{}', 't=' . $now . ',v1=' . hash_hmac('sha256', $now . '.{}', 'whsec_x'), 'whsec_x'));
        $this->expectException(SignatureVerificationException::class);
        Webhook::verify('nope', 't=' . $now . ',v1=' . hash_hmac('sha256', $now . '.nope', 'whsec_x'), 'whsec_x');
    }
}

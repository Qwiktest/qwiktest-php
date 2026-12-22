<?php

declare(strict_types=1);

namespace Qwiktest\Transport;

/** The default transport (ext-curl). */
final class CurlTransport implements TransportInterface
{
    public function send(string $method, string $url, array $headers, ?string $body, float $timeoutSeconds): HttpResponse
    {
        $handle = curl_init();
        if ($handle === false) {
            throw new TransportException('Could not start curl.');
        }
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        $received = [];
        $timeoutMs = max(1, (int) round($timeoutSeconds * 1000));
        curl_setopt_array($handle, [
            CURLOPT_URL => $url,
            CURLOPT_CUSTOMREQUEST => $method,
            CURLOPT_HTTPHEADER => $lines,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_TIMEOUT_MS => $timeoutMs,
            CURLOPT_CONNECTTIMEOUT_MS => min($timeoutMs, 10_000),
            CURLOPT_PROTOCOLS => CURLPROTO_HTTPS | CURLPROTO_HTTP,
            CURLOPT_HEADERFUNCTION => static function ($curl, string $line) use (&$received): int {
                $at = strpos($line, ':');
                if ($at !== false) {
                    $received[strtolower(trim(substr($line, 0, $at)))] = trim(substr($line, $at + 1));
                } elseif (str_starts_with($line, 'HTTP/')) {
                    $received = []; // a 100 Continue (or proxy) block came first
                }
                return strlen($line);
            },
        ]);
        if ($body !== null) {
            curl_setopt($handle, CURLOPT_POSTFIELDS, $body);
        }
        $text = curl_exec($handle);
        if ($text === false) {
            $errno = curl_errno($handle);
            $error = curl_error($handle);
            throw new TransportException('curl error ' . $errno . ': ' . $error, $errno === CURLE_OPERATION_TIMEDOUT);
        }
        $status = (int) curl_getinfo($handle, CURLINFO_RESPONSE_CODE);
        // No curl_close(): a no-op since PHP 8.0 (the handle is freed when it goes out of scope) and deprecated in 8.5,
        // where it printed a notice on every call (found 2026-12-23 against the local API).
        return new HttpResponse($status, $received, (string) $text);
    }
}

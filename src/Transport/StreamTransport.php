<?php

declare(strict_types=1);

namespace Qwiktest\Transport;

/** Used when ext-curl is missing: PHP's own http:// stream wrapper (needs allow_url_fopen and ext-openssl for https). */
final class StreamTransport implements TransportInterface
{
    public function send(string $method, string $url, array $headers, ?string $body, float $timeoutSeconds): HttpResponse
    {
        $lines = [];
        foreach ($headers as $name => $value) {
            $lines[] = $name . ': ' . $value;
        }
        $http = [
            'method' => $method,
            'header' => implode("\r\n", $lines),
            'timeout' => $timeoutSeconds,
            'ignore_errors' => true,
            'follow_location' => 0,
            'protocol_version' => 1.1,
        ];
        if ($body !== null) {
            $http['content'] = $body;
        }
        $http['header'] .= "\r\nConnection: close";
        $context = stream_context_create(['http' => $http]);
        $error = null;
        set_error_handler(static function (int $no, string $message) use (&$error): bool {
            $error = $message;
            return true;
        });
        $started = microtime(true);
        try {
            $stream = fopen($url, 'rb', false, $context);
            if ($stream === false) {
                // PHP's wrapper reports a timeout only as "HTTP request failed", so the clock decides.
                $timedOut = ($error !== null && stripos($error, 'timed out') !== false) || microtime(true) - $started >= $timeoutSeconds * 0.95;
                throw new TransportException('Could not reach ' . (parse_url($url, PHP_URL_HOST) ?: 'the API') . ': ' . ($error ?? 'unknown error'), $timedOut);
            }
            $text = stream_get_contents($stream);
            $meta = stream_get_meta_data($stream);
            fclose($stream);
        } finally {
            restore_error_handler();
        }
        if (!empty($meta['timed_out'])) {
            throw new TransportException('Timed out reading the reply.', true);
        }
        $status = 0;
        $received = [];
        foreach ($meta['wrapper_data'] ?? [] as $line) {
            if (preg_match('#^HTTP/\S+\s+(\d{3})#', (string) $line, $match)) {
                $status = (int) $match[1];
                $received = [];
            } elseif (($at = strpos((string) $line, ':')) !== false) {
                $received[strtolower(trim(substr($line, 0, $at)))] = trim(substr($line, $at + 1));
            }
        }
        if ($status === 0) {
            throw new TransportException('No HTTP status in the reply.');
        }
        return new HttpResponse($status, $received, $text === false ? '' : $text);
    }
}

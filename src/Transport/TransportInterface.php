<?php

declare(strict_types=1);

namespace Qwiktest\Transport;

/**
 * Sends one HTTP request. Implementations must not retry (the client does) and must not log headers: they carry the key.
 */
interface TransportInterface
{
    /**
     * @param array<string, string> $headers
     * @throws TransportException when no reply arrived
     */
    public function send(string $method, string $url, array $headers, ?string $body, float $timeoutSeconds): HttpResponse;
}

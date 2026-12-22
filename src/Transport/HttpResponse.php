<?php

declare(strict_types=1);

namespace Qwiktest\Transport;

/** One HTTP reply as the client needs it. */
final class HttpResponse
{
    /** @var array<string, string> lower-case names */
    public readonly array $headers;

    /** @param array<string, string> $headers */
    public function __construct(public readonly int $status, array $headers, public readonly string $body)
    {
        $lower = [];
        foreach ($headers as $name => $value) {
            $lower[strtolower((string) $name)] = $value;
        }
        $this->headers = $lower;
    }

    public function header(string $name): ?string
    {
        return $this->headers[strtolower($name)] ?? null;
    }
}

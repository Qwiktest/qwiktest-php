<?php

declare(strict_types=1);

namespace Qwiktest\Transport;

use Psr\Http\Client\ClientInterface;
use Psr\Http\Client\NetworkExceptionInterface;
use Psr\Http\Message\RequestFactoryInterface;
use Psr\Http\Message\StreamFactoryInterface;

/**
 * Any PSR-18 client (Guzzle, Symfony HttpClient, …):
 *
 *     new Qwiktest\Client($key, ['transport' => new Psr18Transport($client, $factory, $factory)]);
 *
 * Timeouts are your PSR-18 client's own settings.
 */
final class Psr18Transport implements TransportInterface
{
    public function __construct(
        private readonly ClientInterface $client,
        private readonly RequestFactoryInterface $requestFactory,
        private readonly StreamFactoryInterface $streamFactory,
    ) {
    }

    public function send(string $method, string $url, array $headers, ?string $body, float $timeoutSeconds): HttpResponse
    {
        $request = $this->requestFactory->createRequest($method, $url);
        foreach ($headers as $name => $value) {
            $request = $request->withHeader($name, $value);
        }
        if ($body !== null) {
            $request = $request->withBody($this->streamFactory->createStream($body));
        }
        try {
            $response = $this->client->sendRequest($request);
        } catch (NetworkExceptionInterface $error) {
            throw new TransportException('Network error: ' . $error->getMessage(), stripos($error->getMessage(), 'timed out') !== false, $error);
        } catch (\Psr\Http\Client\ClientExceptionInterface $error) {
            throw new TransportException('HTTP client error: ' . $error->getMessage(), false, $error);
        }
        $received = [];
        foreach ($response->getHeaders() as $name => $values) {
            $received[strtolower((string) $name)] = implode(', ', $values);
        }
        return new HttpResponse($response->getStatusCode(), $received, (string) $response->getBody());
    }
}

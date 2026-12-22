<?php

declare(strict_types=1);

namespace Qwiktest;

/** Base of the generated resource classes (src/Resources). */
abstract class Resource
{
    public function __construct(protected readonly Client $client)
    {
    }

    /**
     * @param list<string> $ids
     * @param array<string, mixed> $query
     * @param array<string, mixed>|null $body
     * @param array<string, mixed> $options
     * @return array<string, mixed>
     */
    protected function request(string $operation, array $ids, array $query, ?array $body, array $options): array
    {
        return $this->client->call($operation, $ids, $query, $body, $options);
    }

    /**
     * @param list<string> $ids
     * @param array<string, mixed> $query
     * @param array<string, mixed> $options
     */
    protected function paginate(string $operation, array $ids, array $query, array $options): Paginator
    {
        return $this->client->paginate($operation, $ids, $query, $options);
    }
}

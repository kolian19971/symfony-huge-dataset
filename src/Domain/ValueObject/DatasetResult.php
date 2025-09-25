<?php

namespace App\Domain\ValueObject;

use JsonSerializable;

final class DatasetResult implements JsonSerializable
{
    /**
     * @param array<string,mixed> $payload
     * @param array<string,string|int> $headers
     */
    public function __construct(
        private readonly array $payload,
        private readonly int $status,
        private readonly array $headers = []
    ) {}

    /** @return array<string,mixed> */
    public function payload(): array
    {
        return $this->payload;
    }

    public function status(): int
    {
        return $this->status;
    }

    /** @return array<string,string|int> */
    public function headers(): array
    {
        return $this->headers;
    }

    public function jsonSerialize(): array
    {
        return $this->payload;
    }
}

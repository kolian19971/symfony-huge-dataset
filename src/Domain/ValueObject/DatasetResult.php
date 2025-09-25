<?php

namespace App\Domain\ValueObject;


final class DatasetResult
{
    public function __construct(
        private readonly array $payload,
        private readonly int $status,
        private readonly array $headers = []
    ) {}

    public function payload(): array { return $this->payload; }
    public function status(): int { return $this->status; }
    public function headers(): array { return $this->headers; }
}

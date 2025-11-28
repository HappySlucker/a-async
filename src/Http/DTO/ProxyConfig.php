<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http\DTO;

use HappySlucker\AAsync\Http\Enums\ProxyType;

final readonly class ProxyConfig
{
    public function __construct(
        public string $url,
        public ProxyType $type = ProxyType::HTTP,
        public ?string $username = null,
        public ?string $password = null,
    ) {}

    public function getAuthString(): ?string
    {
        return ($this->username !== null && $this->password !== null)
            ? "{$this->username}:{$this->password}"
            : null;
    }
}

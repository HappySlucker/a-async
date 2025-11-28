<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http\DTO;

final readonly class HttpResponse
{
    /**
     * @param array<string, string> $headers
     * @param array<string, mixed> $info
     */
    public function __construct(
        public int    $statusCode,
        public array  $headers,
        public string $body,
        public array  $info = []
    ) {}
}
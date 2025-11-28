<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http\DTO;

use HappySlucker\AAsync\Http\Enums\{HttpMethod, ContentType};

final readonly class HttpRequest
{
    /**
     * @param array<string, string> $headers
     * @param array<string, string> $queryParams
     * @param string|array<int|string, mixed>|null $body
     * @param array<string, mixed> $options
     */
    public function __construct(
        public HttpMethod $method,
        public string $url,
        public array $headers = [],
        public array $queryParams = [],
        public string|array|null $body = null,
        public ContentType $contentType = ContentType::JSON,
        public ?ProxyConfig $proxy = null,
        public array $options = []
    ) {
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            throw new \InvalidArgumentException("Invalid URL: $url");
        }
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $queryParams
     * @param string|array<int|string, mixed>|null $body
     * @param array<string, mixed> $options
     */
    public static function create(
        HttpMethod|string $method,
        string $url,
        array $headers = [],
        array $queryParams = [],
        string|array|null $body = null,
        ContentType $contentType = ContentType::JSON,
        ?ProxyConfig $proxy = null,
        array $options = []
    ): self {
        if (\is_string($method)) {
            $method = HttpMethod::from(strtoupper($method));
        }
        return new self($method, $url, $headers, $queryParams, $body, $contentType, $proxy, $options);
    }
}
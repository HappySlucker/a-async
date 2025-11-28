<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http;

use HappySlucker\AAsync\Http\Client\FiberHttpClient;
use HappySlucker\AAsync\Http\DTO\{HttpRequest, HttpResponse, ProxyConfig};
use HappySlucker\AAsync\Http\Enums\{HttpMethod, ContentType};
use HappySlucker\AAsync\Core\Future\FiberFuture;
use Fiber;

/**
 * @method FiberFuture<HttpResponse> get(string $url, array<string, string> $queryParams = [], array<string, string> $headers = [], ?ProxyConfig $proxy = null)
 * @method FiberFuture<HttpResponse> delete(string $url, array<string, string> $queryParams = [], array<string, string> $headers = [], ?ProxyConfig $proxy = null)
 * @method FiberFuture<HttpResponse> head(string $url, array<string, string> $queryParams = [], array<string, string> $headers = [], ?ProxyConfig $proxy = null)
 * @method FiberFuture<HttpResponse> options(string $url, array<string, string> $queryParams = [], array<string, string> $headers = [], ?ProxyConfig $proxy = null)
 *
 * @method FiberFuture<HttpResponse> post(string $url, mixed $body = null, array<string, string> $headers = [], ContentType $contentType = ContentType::JSON, ?ProxyConfig $proxy = null)
 * @method FiberFuture<HttpResponse> put(string $url, mixed $body = null, array<string, string> $headers = [], ContentType $contentType = ContentType::JSON, ?ProxyConfig $proxy = null)
 * @method FiberFuture<HttpResponse> patch(string $url, mixed $body = null, array<string, string> $headers = [], ContentType $contentType = ContentType::JSON, ?ProxyConfig $proxy = null)
 */
final class HttpFacade
{
    private ?FiberHttpClient $client = null;

    /**
     * @return FiberFuture<HttpResponse>
     */
    public function request(HttpRequest $request): FiberFuture
    {
        $this->client ??= new FiberHttpClient();
        return new FiberFuture(new Fiber(fn() => $this->client->send($request)));
    }

    /**
     * @param array<int, mixed> $arguments
     * @return FiberFuture<HttpResponse>
     */
    public function __call(string $name, array $arguments): FiberFuture
    {
        $methodName = strtoupper($name);
        $httpMethod = HttpMethod::tryFrom($methodName);

        if (!$httpMethod) {
            throw new \BadMethodCallException("Method $name is not supported or is not a valid HTTP method.");
        }

        return match ($httpMethod) {
            HttpMethod::GET, HttpMethod::DELETE, HttpMethod::HEAD, HttpMethod::OPTIONS
            => $this->handleQueryRequest($httpMethod, $arguments),

            HttpMethod::POST, HttpMethod::PUT, HttpMethod::PATCH
            => $this->handleBodyRequest($httpMethod, $arguments),
        };
    }

    /**
     * @param array<int, mixed> $args
     * @return FiberFuture<HttpResponse>
     */
    private function handleQueryRequest(HttpMethod $method, array $args): FiberFuture
    {
        $url     = $args[0] ?? throw new \InvalidArgumentException("URL is required");
        $params  = $args[1] ?? [];
        $headers = $args[2] ?? [];
        $proxy   = $args[3] ?? null;

        $this->validateType($url, 'string', 'url');
        $this->validateType($params, 'array', 'queryParams');
        $this->validateType($headers, 'array', 'headers');
        if ($proxy !== null) {
            $this->validateType($proxy, ProxyConfig::class, 'proxy');
        }

        $request = new HttpRequest(
            method: $method,
            url: $url,
            headers: $headers,
            queryParams: $params,
            proxy: $proxy
        );

        return $this->request($request);
    }

    /**
     * @param array<int, mixed> $args
     * @return FiberFuture<HttpResponse>
     */
    private function handleBodyRequest(HttpMethod $method, array $args): FiberFuture
    {
        $url         = $args[0] ?? throw new \InvalidArgumentException("URL is required");
        $body        = $args[1] ?? null;
        $headers     = $args[2] ?? [];
        $contentType = $args[3] ?? ContentType::JSON;
        $proxy       = $args[4] ?? null;

        $this->validateType($url, 'string', 'url');
        $this->validateType($headers, 'array', 'headers');
        $this->validateType($contentType, ContentType::class, 'contentType');
        if ($proxy !== null) {
            $this->validateType($proxy, ProxyConfig::class, 'proxy');
        }

        $request = new HttpRequest(
            method: $method,
            url: $url,
            headers: $headers,
            body: $body,
            contentType: $contentType,
            proxy: $proxy
        );

        return $this->request($request);
    }

    private function validateType(mixed $value, string $expectedType, string $paramName): void
    {
        if (class_exists($expectedType) || interface_exists($expectedType)) {
            if (!$value instanceof $expectedType) {
                throw new \InvalidArgumentException("Parameter '$paramName' must be instance of $expectedType");
            }
            return;
        }

        $actualType = get_debug_type($value);
        if ($actualType !== $expectedType) {
            throw new \InvalidArgumentException("Parameter '$paramName' must be type of $expectedType, $actualType given");
        }
    }
}
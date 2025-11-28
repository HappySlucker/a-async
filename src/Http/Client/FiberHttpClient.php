<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http\Client;

use HappySlucker\AAsync\Http\DTO\{HttpRequest, HttpResponse};
use HappySlucker\AAsync\Http\Enums\{HttpMethod, ContentType};
use Fiber;
use CurlHandle;

final class FiberHttpClient
{
    private const int DEFAULT_TIMEOUT = 30;

    /**
     * @param array<string, string> $defaultHeaders
     * @param array<string, mixed> $defaultOptions
     */
    public function __construct(
        private array $defaultHeaders = [],
        private array $defaultOptions = []
    ) {}

    public function send(HttpRequest $request): HttpResponse
    {
        $ch = curl_init();

        curl_setopt_array($ch, $this->defaultOptions + $request->options + [
            CURLOPT_URL => $this->buildUrl($request),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HEADER => true,
            CURLOPT_TIMEOUT => self::DEFAULT_TIMEOUT,
        ]);

        $this->applyMethodAndBody($ch, $request);

        $this->applyHeaders($ch, $request);

        if ($request->proxy) {
            curl_setopt($ch, CURLOPT_PROXY, $request->proxy->url);
            curl_setopt($ch, CURLOPT_PROXYTYPE, $request->proxy->type->value);
            if ($auth = $request->proxy->getAuthString()) {
                curl_setopt($ch, CURLOPT_PROXYUSERPWD, $auth);
            }
        }

        return $this->execute($ch);
    }

    /**
     * @param CurlHandle $ch
     */
    private function applyHeaders(CurlHandle $ch, HttpRequest $request): void
    {
        $headers = array_merge($this->defaultHeaders, $request->headers);

        foreach ($headers as $key => $value) {
            if (strtolower((string) $key) === 'content-type') {
                unset($headers[$key]);
            }
        }

        $headers['Content-Type'] = $request->contentType->value;

        $formatted = [];
        foreach ($headers as $name => $value) {
            $formatted[] = "$name: $value";
        }
        curl_setopt($ch, CURLOPT_HTTPHEADER, $formatted);
    }

    /**
     * @param CurlHandle $ch
     */
    private function applyMethodAndBody(CurlHandle $ch, HttpRequest $request): void
    {
        $method = $request->method;

        if ($method === HttpMethod::GET) {
            curl_setopt($ch, CURLOPT_HTTPGET, true);
            return;
        }

        $method === HttpMethod::POST
            ? curl_setopt($ch, CURLOPT_POST, true)
            : curl_setopt($ch, CURLOPT_CUSTOMREQUEST, $method->value);

        if ($request->body !== null) {
            $body = $request->body;
            if (\is_array($body) && $request->contentType === ContentType::JSON) {
                $body = json_encode($body, JSON_THROW_ON_ERROR);
            }
            curl_setopt($ch, CURLOPT_POSTFIELDS, $body);
        }
    }

    private function buildUrl(HttpRequest $request): string
    {
        if (empty($request->queryParams)) {
            return $request->url;
        }
        $sep = str_contains($request->url, '?') ? '&' : '?';
        return $request->url . $sep . http_build_query($request->queryParams);
    }

    /**
     * @param CurlHandle $ch
     */
    private function execute(CurlHandle $ch): HttpResponse
    {
        $mh = curl_multi_init();
        curl_multi_add_handle($mh, $ch);

        $active = null;
        do {
            $status = curl_multi_exec($mh, $active);
            if ($active && $status === CURLM_OK) {
                Fiber::getCurrent() ? Fiber::suspend() : usleep(100);
            }
        } while ($active && $status === CURLM_OK);

        $response = (string) curl_multi_getcontent($ch);
        /** @var array{http_code: int, header_size: int, ...} $info */
        $info = curl_getinfo($ch);

        curl_multi_remove_handle($mh, $ch);
        curl_multi_close($mh);

        return $this->parseResponse($response, $info);
    }

    /**
     * @param array{http_code: int, header_size: int, ...} $info
     */
    private function parseResponse(string $response, array $info): HttpResponse
    {
        $headerSize = $info['header_size'];
        $body = substr($response, $headerSize);
        return new HttpResponse($info['http_code'], [], $body, $info);
    }
}
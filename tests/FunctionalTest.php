<?php

declare(strict_types=1);

namespace Tests;

use HappySlucker\AAsync\Async;
use HappySlucker\AAsync\Http\DTO\HttpRequest;
use HappySlucker\AAsync\Http\Enums\HttpMethod;
use PHPUnit\Framework\TestCase;

class FunctionalTest extends TestCase
{
    public function testCpuForkExecution(): void
    {
        $parentPid = getmypid();

        $future = Async::cpu()->run(static fn() => getmypid());

        $childPid = $future->await();

        self::assertIsInt($childPid);
        self::assertNotSame($parentPid, $childPid, 'Task should run in a separate process');
    }

    public function testCpuTaskWithArgs(): void
    {
        $a = 10;
        $b = 20;

        $future = Async::cpu()->run(static fn($x, $y) => $x + $y, $a, $b);

        self::assertSame(30, $future->await());
    }

    public function testCpuExceptionHandling(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage("Boom in child!");

        $future = Async::cpu()->run(static function (): void {
            throw new \RuntimeException("Boom in child!");
        });

        $future->await();
    }

    public function testCpuParallelMap(): void
    {
        $items = [1, 2, 3, 4, 5];
        $results = Async::cpu()->parallel(static fn($i) => $i * 2, $items, concurrency: 5);

        self::assertSame([2, 4, 6, 8, 10], $results);
    }

    public function testHttpGetViaCall(): void
    {
        $url = 'https://httpbin.org/get';
        $future = Async::http()->get($url, ['foo' => 'bar']);

        $response = $future->await();

        self::assertSame(200, $response->statusCode);
        $json = json_decode($response->body, true);
        self::assertSame('bar', $json['args']['foo']);
    }

    public function testHttpPostViaCall(): void
    {
        $url = 'https://httpbin.org/post';
        $payload = ['name' => 'Slucker'];

        $future = Async::http()->post($url, $payload);
        $response = $future->await();

        self::assertSame(200, $response->statusCode);
        $json = json_decode($response->body, true);
        self::assertSame('Slucker', $json['json']['name']);
    }

    public function testManualRequestDto(): void
    {
        $req = new HttpRequest(
            method: HttpMethod::DELETE,
            url: 'https://httpbin.org/delete'
        );

        $response = Async::http()->request($req)->await();
        self::assertSame(200, $response->statusCode);
    }
}

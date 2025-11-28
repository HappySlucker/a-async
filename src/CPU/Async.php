<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\CPU;

use Closure;
use HappySlucker\AAsync\Core\Future\Future;
use HappySlucker\AAsync\Core\Task\CallableTask;
use HappySlucker\AAsync\CPU\Pool\ProcessPool;

final class Async
{
    private static ?ProcessPool $pool = null;

    /**
     * @template T
     * @param callable(mixed...): T $fn
     * @param array<int, mixed> $args
     * @return Future<T>
     */
    public static function run(callable $fn, array $args = []): Future
    {
        self::$pool ??= new ProcessPool();
        return self::$pool->submit(new CallableTask($fn instanceof Closure ? $fn : Closure::fromCallable($fn), $args));
    }

    public static function getPool(): ?ProcessPool
    {
        return self::$pool;
    }

    public static function shutdown(): void
    {
        if (self::$pool !== null) {
            self::$pool->shutdown();
            self::$pool = null;
        }
    }
}
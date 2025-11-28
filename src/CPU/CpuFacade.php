<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\CPU;

use HappySlucker\AAsync\Core\Future\Future;

final class CpuFacade
{
    /**
     * @template T
     * @param callable(mixed...): T $fn
     * @param array<int, mixed> $args
     * @return Future<T>
     */
    public function run(callable $fn, mixed ...$args): Future
    {
        /** @var array<int, mixed> $args */
        return Async::run($fn, $args);
    }

    /**
     * @template TValue
     * @template TResult
     * @param callable(TValue): TResult $callback
     * @param iterable<TValue> $items
     * @param int $concurrency
     * @return array<TResult>
     */
    public function parallel(callable $callback, iterable $items, int $concurrency = 4): array
    {
        return Parallel::map($callback, $items, $concurrency);
    }
}
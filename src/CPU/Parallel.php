<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\CPU;

use Closure;
use HappySlucker\AAsync\Core\Task\CallableTask;
use HappySlucker\AAsync\CPU\Pool\ProcessPool;

final readonly class Parallel
{
    /**
     * @template TValue
     * @template TResult
     * @param callable(TValue): TResult $callback
     * @param iterable<TValue> $items
     * @return array<TResult>
     */
    public static function map(callable $callback, iterable $items, int $concurrency = 4): array
    {
        $pool = new ProcessPool($concurrency);
        $futures = [];

        $closure = $callback instanceof Closure ? $callback : Closure::fromCallable($callback);
        
        foreach ($items as $key => $item) {
            $futures[$key] = $pool->submit(new CallableTask($closure, [$item]));
        }

        $results = [];
        foreach ($futures as $key => $future) {
            $results[$key] = $future->await();
        }

        return $results;
    }
}
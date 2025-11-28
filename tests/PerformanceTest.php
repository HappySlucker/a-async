<?php

declare(strict_types=1);

namespace Tests;

use HappySlucker\AAsync\Async;
use PHPUnit\Framework\TestCase;

class PerformanceTest extends TestCase
{
    public function testCpuPerformance(): void
    {
        $fib = static function ($n) use (&$fib) {
            if ($n <= 1) {
                return $n;
            }
            return $fib($n - 1) + $fib($n - 2);
        };

        $n = 32;
        $tasksCount = 4;

        echo "\n[CPU Benchmark] Calculating Fibonacci($n) $tasksCount times...\n";

        $startSync = microtime(true);
        for ($i = 0; $i < $tasksCount; $i++) {
            $fib($n);
        }
        $timeSync = microtime(true) - $startSync;
        echo "Sync Time: " . number_format($timeSync, 4) . " sec\n";

        $items = array_fill(0, $tasksCount, $n);
        $startAsync = microtime(true);

        Async::cpu()->parallel($fib, $items);

        $timeAsync = microtime(true) - $startAsync;
        echo "Async Time: " . number_format($timeAsync, 4) . " sec\n";

        self::assertLessThan($timeSync, $timeAsync, "Parallel execution should be faster than sequential for CPU bound tasks");

        $speedup = $timeSync / $timeAsync;
        echo "Speedup: " . number_format($speedup, 2) . "x\n";
    }

    public function testHttpConcurrencyPerformance(): void
    {
        $urls = [
            'https://httpbin.org/delay/1',
            'https://httpbin.org/delay/1',
            'https://httpbin.org/delay/1',
        ];

        echo "\n[HTTP Benchmark] Fetching 3 URLs with 1s delay...\n";

        $startSync = microtime(true);
        foreach ($urls as $url) {
            Async::http()->get($url)->await();
        }
        $timeSync = microtime(true) - $startSync;
        echo "Sequential Time: " . number_format($timeSync, 4) . " sec\n";

        $startAsync = microtime(true);

        $futures = [];
        foreach ($urls as $url) {
            $futures[] = Async::http()->get($url);
        }

        foreach ($futures as $f) {
            $f->await();
        }

        $timeAsync = microtime(true) - $startAsync;
        echo "Concurrent Time: " . number_format($timeAsync, 4) . " sec\n";

        self::assertGreaterThan(3.0, $timeSync, "Sequential should take at least 3 seconds");
        self::assertLessThan(2.5, $timeAsync, "Concurrent should take significantly less than 3 seconds (close to 1s)");

        echo "Time saved: " . number_format($timeSync - $timeAsync, 2) . " sec\n";
    }
}

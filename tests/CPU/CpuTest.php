<?php

declare(strict_types=1);

namespace Tests\CPU;

use HappySlucker\AAsync\Async;
use HappySlucker\AAsync\Core\Task\CallableTask;
use HappySlucker\AAsync\CPU\Parallel;
use PHPUnit\Framework\TestCase;

class CpuTest extends TestCase
{
    public function testRunWithSimpleClosure(): void
    {
        $future = Async::cpu()->run(static fn() => 42);
        $result = $future->await();
        
        self::assertSame(42, $result);
    }

    public function testRunWithArguments(): void
    {
        $future = Async::cpu()->run(
            static fn(int $a, int $b) => $a + $b,
            10,
            20
        );
        
        self::assertSame(30, $future->await());
    }

    public function testRunWithArrayArgument(): void
    {
        $data = [1, 2, 3];
        $future = Async::cpu()->run(
            static fn(array $arr) => array_sum($arr),
            $data
        );
        
        self::assertSame(6, $future->await());
    }

    public function testRunWithException(): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Test exception');
        
        $future = Async::cpu()->run(static function (): void {
            throw new \RuntimeException('Test exception');
        });
        
        $future->await();
    }

    public function testParallelMapWithSimpleCallback(): void
    {
        $items = [1, 2, 3];
        $results = Parallel::map(static fn(int $i) => $i * 2, $items, 2);
        
        self::assertSame([2, 4, 6], $results);
    }

    public function testParallelMapPreservesKeys(): void
    {
        $items = ['a' => 1, 'b' => 2];
        $results = Parallel::map(static fn(int $i) => $i * 3, $items, 2);
        
        self::assertSame(['a' => 3, 'b' => 6], $results);
    }

    public function testParallelMapWithEmptyArray(): void
    {
        $results = Parallel::map(static fn(int $i) => $i * 2, [], 2);
        
        self::assertSame([], $results);
    }

    public function testFutureIsReady(): void
    {
        $future = Async::cpu()->run(static fn() => 42);
        
        // Wait for completion
        $future->await();
        
        self::assertTrue($future->isResolved());
        self::assertSame(42, $future->getResult());
    }

    public function testFutureThenCallback(): void
    {
        $future = Async::cpu()->run(static fn() => 10);
        
        $nextFuture = $future->then(static fn(int $value) => $value * 2);
        $result = $nextFuture->await();
        
        self::assertSame(20, $result);
    }

    public function testFutureCatchCallback(): void
    {
        $future = Async::cpu()->run(static function (): void {
            throw new \RuntimeException('Error');
        });
        
        $nextFuture = $future->catch(static fn(\Throwable $e) => 'caught: ' . $e->getMessage());
        $result = $nextFuture->await();
        
        self::assertSame('caught: Error', $result);
    }

    public function testCallableTaskFromFunction(): void
    {
        $task = CallableTask::from('strlen', ['hello']);
        $result = $task->run();
        
        self::assertSame(5, $result);
    }

    public function testRunWithSmallDataset(): void
    {
        // Small dataset - only 5 items with 2 workers
        $items = [1, 2, 3, 4, 5];
        $results = Parallel::map(static fn(int $i) => $i + 1, $items, 2);
        
        self::assertSame([2, 3, 4, 5, 6], $results);
    }

    public function testRunWithStringReturn(): void
    {
        $future = Async::cpu()->run(static fn() => 'hello world');
        $result = $future->await();
        
        self::assertSame('hello world', $result);
    }

    public function testRunWithBooleanReturn(): void
    {
        $future = Async::cpu()->run(static fn() => true);
        $result = $future->await();
        
        self::assertTrue($result);
    }

    public function testRunWithNullReturn(): void
    {
        $future = Async::cpu()->run(static fn() => null);
        $result = $future->await();
        
        self::assertNull($result);
    }
}
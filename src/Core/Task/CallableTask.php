<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Core\Task;

use HappySlucker\AAsync\Contract\TaskInterface;
use Closure;

/**
 * @template-covariant T
 * @implements TaskInterface<T>
 */
readonly class CallableTask implements TaskInterface
{
    /**
     * @param Closure(mixed...): T $callable
     * @param array<int, mixed> $args
     */
    public function __construct(
        private Closure $callable,
        private array $args = []
    ) {}

    /**
     * @return T
     */
    public function run(): mixed
    {
        return ($this->callable)(...$this->args);
    }

    /**
     * @template U
     * @param callable(mixed...): U $cb
     * @param array<int, mixed> $args
     * @return self<U>
     */
    public static function from(callable $cb, array $args = []): self
    {
        if (!$cb instanceof Closure) {
            $cb = Closure::fromCallable($cb);
        }

        return new self($cb, $args);
    }
}
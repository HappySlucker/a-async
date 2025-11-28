<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Core\Future\Abstract;

use HappySlucker\AAsync\Core\Future\PendingFuture;

/**
 * @template T
 */
abstract class BaseFuture
{
    protected bool $isResolved = false;
    protected mixed $result = null;
    protected ?\Throwable $error = null;

    /** @var array<callable(): void> */
    protected array $onSuccess = [];
    
    /** @var array<callable(): void> */
    protected array $onFailure = [];

    /**
     * @return T
     */
    abstract public function await(): mixed;

    /**
     * @template U
     * @param callable(T): U|null $onFulfilled
     * @param callable(\Throwable): U|null $onRejected
     * @return PendingFuture<U>
     */
    public function then(?callable $onFulfilled = null, ?callable $onRejected = null): PendingFuture
    {
        /** @var PendingFuture<U> $next */
        $next = new PendingFuture($this);

        $handler = function () use ($onFulfilled, $onRejected, $next): void {
            try {
                if ($this->error) {
                    if ($onRejected) {
                        /** @var U $result */
                        $result = $onRejected($this->error);
                        $this->resolveNext($next, $result);
                    } else {
                        $next->reject($this->error);
                    }
                } else {
                    if ($onFulfilled) {
                        /** @var U $result */
                        $result = $onFulfilled($this->result);
                        $this->resolveNext($next, $result);
                    } else {
                        $next->resolve($this->result);
                    }
                }
            } catch (\Throwable $e) {
                $next->reject($e);
            }
        };

        if ($this->isResolved) {
            $handler();
        } else {
            $this->onSuccess[] = $handler;
            $this->onFailure[] = $handler;
        }

        return $next;
    }

    /**
     * @param callable(\Throwable): mixed $onRejected
     * @return PendingFuture<T>
     */
    public function catch(callable $onRejected): PendingFuture
    {
        return $this->then(null, $onRejected);
    }

    /**
     * @template U
     * @param PendingFuture<U> $next
     * @param U $result
     */
    protected function resolveNext(PendingFuture $next, mixed $result): void
    {
        if ($result instanceof BaseFuture) {
            $result->then(
                static fn(mixed $v) => $next->resolve($v),
                static fn(\Throwable $e) => $next->reject($e)
            );
        } else {
            $next->resolve($result);
        }
    }

    protected function triggerCallbacks(): void
    {
        $callbacks = $this->error ? $this->onFailure : $this->onSuccess;
        foreach ($callbacks as $callback) {
            $callback();
        }
        $this->onSuccess = [];
        $this->onFailure = [];
    }

    /**
     * @param T $result
     */
    public function resolve(mixed $result): void
    {
        if ($this->isResolved) {
            return;
        }
        $this->result = $result;
        $this->isResolved = true;
        $this->triggerCallbacks();
    }

    public function reject(\Throwable $e): void
    {
        if ($this->isResolved) {
            return;
        }
        $this->error = $e;
        $this->isResolved = true;
        $this->triggerCallbacks();
    }

    public function isResolved(): bool
    {
        return $this->isResolved;
    }

    /**
     * @return T|null
     */
    public function getResult(): mixed
    {
        return $this->result;
    }

    public function getError(): ?\Throwable
    {
        return $this->error;
    }
}
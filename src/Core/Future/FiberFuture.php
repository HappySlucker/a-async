<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Core\Future;

use HappySlucker\AAsync\Core\Future\Abstract\BaseFuture;
use HappySlucker\AAsync\Fiber\FiberManager;
use Fiber;

/**
 * @template T
 * @extends BaseFuture<T>
 */
final class FiberFuture extends BaseFuture
{
    /**
     * @param Fiber<mixed, mixed, T, mixed> $fiber
     * @param ?\Closure(Fiber<mixed, mixed, T, mixed>): void $executor
     */
    public function __construct(
        private readonly Fiber $fiber,
        ?\Closure $executor = null
    ) {
        if ($executor) {
            $executor($fiber);
        }
        FiberManager::getInstance()->schedule($fiber);
    }

    /**
     * @return T
     */
    public function await(): mixed
    {
        if ($this->isResolved) {
            return $this->error ? throw $this->error : $this->result;
        }

        try {
            FiberManager::getInstance()->waitFor($this->fiber);
            $result = $this->fiber->getReturn();
            $this->resolve($result);
            return $result;
        } catch (\Throwable $e) {
            $this->reject($e);
            throw $e;
        }
    }

    public function isReady(): bool
    {
        if ($this->isResolved) {
            return true;
        }
        if ($this->fiber->isTerminated()) {
            try {
                $this->await();
            } catch (\Throwable) {
            }
            return true;
        }
        return false;
    }

    /**
     * @param Fiber<mixed, mixed, mixed, mixed> $fiber
     * @return self<mixed>
     */
    public static function fromFiber(Fiber $fiber): self
    {
        return new self($fiber);
    }
}
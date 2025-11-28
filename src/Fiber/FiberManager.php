<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Fiber;

use Fiber;

final class FiberManager
{
    private static ?self $instance = null;

    /** @var array<string, Fiber<mixed, mixed, mixed, mixed>> */
    private array $fibers = [];

    public static function getInstance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * @param Fiber<mixed, mixed, mixed, mixed> $fiber
     */
    public function schedule(Fiber $fiber): void
    {
        $this->fibers[spl_object_hash($fiber)] = $fiber;

        if (!$fiber->isStarted()) {
            $fiber->start();
        }
    }

    /**
     * @param Fiber<mixed, mixed, mixed, mixed> $targetFiber
     */
    public function waitFor(Fiber $targetFiber): void
    {
        while (!$targetFiber->isTerminated()) {
            $hasActiveFibers = false;

            foreach ($this->fibers as $hash => $fiber) {
                if ($fiber->isTerminated()) {
                    unset($this->fibers[$hash]);
                    continue;
                }

                if ($fiber->isSuspended()) {
                    $fiber->resume();
                }

                $hasActiveFibers = true;
            }

            if ($hasActiveFibers) {
                usleep(1000);
            }
        }
    }
}
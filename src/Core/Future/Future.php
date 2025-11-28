<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Core\Future;

use HappySlucker\AAsync\Contract\ProcessInterface;
use HappySlucker\AAsync\Core\Future\Abstract\BaseFuture;
use HappySlucker\AAsync\CPU\Pool\ProcessPool;

/**
 * @template T
 * @extends BaseFuture<T>
 */
final class Future extends BaseFuture
{
    public function __construct(
        private readonly ProcessInterface $process,
        private readonly ?ProcessPool $pool = null
    ) {}

    /**
     * @return T
     */
    public function await(): mixed
    {
        if ($this->isResolved) {
            return $this->error ? throw $this->error : $this->result;
        }

        try {
            $maxWait = 5000;
            $waited = 0;
            while ($this->process->getPid() === null && $waited < $maxWait) {
                $this->pool?->processQueue();
                usleep(500);
                $waited += 500;
            }
            
            if ($this->process->getPid() === null) {
                throw new \RuntimeException('Process failed to start');
            }
            
            $result = $this->process->wait();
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
        if (!$this->process->isRunning()) {
            try {
                $this->await();
            } catch (\Throwable) {}

            return true;
        }
        return false;
    }

    public function isResolved(): bool
    {
        return $this->isResolved;
    }

    public function getProcess(): ProcessInterface
    {
        return $this->process;
    }
}
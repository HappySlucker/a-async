<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\CPU\Pool;

use HappySlucker\AAsync\Contract\{ProcessInterface, TaskInterface};
use HappySlucker\AAsync\Core\Future\Future;
use HappySlucker\AAsync\CPU\Process\ForkProcess;
use HappySlucker\AAsync\Serializer\NativeSerializer;
use SplQueue;

final class ProcessPool
{
    /** @var array<int, ProcessInterface> */
    private array $workers = [];
    
    /** @var SplQueue<array{task: TaskInterface<mixed>, process: ForkProcess}> */
    private SplQueue $queue;

    private bool $isShuttingDown = false;

    public function __construct(
        private readonly int $maxWorkers = 4,
        private readonly ?NativeSerializer $serializer = new NativeSerializer()
    ) {
        if ($this->maxWorkers < 1) {
            throw new \InvalidArgumentException('maxWorkers must be at least 1');
        }
        
        $this->queue = new SplQueue();

        register_shutdown_function([$this, 'shutdown']);
    }

    /**
     * @template T
     * @param TaskInterface<T> $task
     * @return Future<T>
     */
    public function submit(TaskInterface $task): Future
    {
        if ($this->isShuttingDown) {
            throw new \RuntimeException('Pool is shutting down, cannot submit new tasks');
        }

        $serializer = $this->serializer ?? new NativeSerializer();
        $process = new ForkProcess($serializer);
        $future = new Future($process, $this);

        $this->queue->enqueue(['task' => $task, 'process' => $process]);
        $this->processQueue();

        return $future;
    }

    public function processQueue(): void
    {
        $this->reap();

        while (!$this->queue->isEmpty() && \count($this->workers) < $this->maxWorkers) {
            $job = $this->queue->dequeue();
            /** @var ForkProcess $proc */
            $proc = $job['process'];
            
            try {
                $proc->start($job['task']);
                $pid = $proc->getPid();
                if ($pid !== null) {
                    $this->workers[$pid] = $proc;
                }
            } catch (\Throwable $e) {
                // The future will throw when await() is called
            }
        }
    }

    private function reap(): void
    {
        foreach ($this->workers as $pid => $proc) {
            if (!$proc->isRunning()) {
                unset($this->workers[$pid]);
            }
        }
    }

    public function wait(): void
    {
        while (!$this->queue->isEmpty() || \count($this->workers) > 0) {
            $this->processQueue();
            
            if (\count($this->workers) === 0) {
                if ($this->queue->isEmpty()) {
                    break;
                }
                usleep(1000);
                continue;
            }

            $readSockets = [];
            foreach ($this->workers as $proc) {
                $socket = $proc->getSocket();
                if (\is_resource($socket)) {
                    $readSockets[] = $socket;
                }
            }

            if (empty($readSockets)) {
                usleep(1000);
                $this->reap();
                continue;
            }

            $writeSockets = null;
            $exceptSockets = null;

            $read = $readSockets;
            $result = @stream_select($read, $writeSockets, $exceptSockets, 1, 0);
            
            if ($result > 0 || $result === false) {
                $this->reap();
            }
        }
    }

    public function getWorkerCount(): int
    {
        return \count($this->workers);
    }

    public function getQueueSize(): int
    {
        return $this->queue->count();
    }

    public function hasWork(): bool
    {
        return !$this->queue->isEmpty() || \count($this->workers) > 0;
    }

    public function shutdown(): void
    {
        $this->isShuttingDown = true;
        $this->wait();

        foreach ($this->workers as $proc) {
            if ($proc instanceof ForkProcess) {
                $proc->terminate();
            }
        }
        
        $this->workers = [];
    }

    public function getMaxWorkers(): int
    {
        return $this->maxWorkers;
    }

    public function __destruct()
    {
        $this->shutdown();
    }
}
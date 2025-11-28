<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Contract;

interface ProcessInterface
{
    /**
     * @param TaskInterface<mixed> $task
     */
    public function start(TaskInterface $task): void;
    public function isRunning(): bool;
    public function wait(): mixed;
    public function getPid(): ?int;
    
    /**
     * @return resource|null
     */
    public function getSocket(): mixed;
}
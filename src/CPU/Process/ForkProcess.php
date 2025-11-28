<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\CPU\Process;

use HappySlucker\AAsync\Contract\{ProcessInterface, TaskInterface};
use HappySlucker\AAsync\Contract\SerializerInterface;
use HappySlucker\AAsync\Core\Exception\AsyncException;

final class ForkProcess implements ProcessInterface
{
    private ?int $pid = null;
    /** @var resource|null */
    private mixed $socket = null;
    private bool $finished = false;

    public function __construct(
        private readonly SerializerInterface $serializer
    ) {}

    /**
     * @param TaskInterface<mixed> $task
     */
    public function start(TaskInterface $task): void
    {
        if ($this->pid !== null) {
            throw new AsyncException('Process already started');
        }

        $pair = stream_socket_pair(STREAM_PF_UNIX, STREAM_SOCK_STREAM, 0);
        if ($pair === false) {
            throw new AsyncException("Could not create socket pair");
        }

        [$parent, $child] = $pair;

        stream_set_blocking($parent, false);
        $this->socket = $parent;

        $this->pid = pcntl_fork();

        if ($this->pid === -1) {
            @fclose($parent);
            @fclose($child);
            throw new AsyncException("Fork failed");
        }

        if ($this->pid === 0) {
            @fclose($parent);
            $this->executeInChild($child, $task);
        }

        @fclose($child);
    }

    /**
     * @param resource $socket
     * @param TaskInterface<mixed> $task
     */
    private function executeInChild(mixed $socket, TaskInterface $task): never
    {
        pcntl_signal(SIGTERM, SIG_DFL);
        pcntl_signal(SIGINT, SIG_DFL);
        pcntl_signal(SIGUSR1, SIG_DFL);
        pcntl_signal(SIGUSR2, SIG_DFL);
        pcntl_signal(SIGHUP, SIG_DFL);

        $channel = new Channel($socket, $this->serializer);
        
        try {
            $result = $task->run();
            $channel->send(['ok' => true, 'data' => $result]);
        } catch (\Throwable $e) {
            $channel->send([
                'ok' => false,
                'error' => $e->getMessage(),
                'class' => $e::class,
                'code' => $e->getCode(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
        } finally {
            $channel->close();
            if (ob_get_level() > 0) {
                ob_end_flush();
            }

            for ($fd = 3; $fd <= 100; $fd++) {
                $fp = @fopen('php://fd/' . $fd, 'r');
                if ($fp !== false) {
                    @fclose($fp);
                }
            }
            exit(0);
        }
    }

    public function isRunning(): bool
    {
        if ($this->pid === null || $this->finished) {
            return false;
        }

        $status = -1;
        $result = pcntl_waitpid($this->pid, $status, WNOHANG);
        
        if ($result === 0) {
            return true;
        }

        $this->finished = true;

        if ($result === $this->pid) {
            $this->pid = null;
        }
        
        return false;
    }

    public function wait(): mixed
    {
        if ($this->finished && $this->socket === null) {
            throw new AsyncException('Cannot wait on a finished process without socket');
        }

        if (\is_resource($this->socket)) {
            stream_set_blocking($this->socket, true);
        }

        $channel = new Channel($this->socket, $this->serializer);
        
        try {
            $response = $channel->receive();
        } catch (\Throwable $e) {
            $this->reap();
            throw new AsyncException('Process terminated unexpectedly: ' . $e->getMessage(), 0, $e);
        } finally {
            $channel->close();
            $this->socket = null;
            $this->reap();
        }

        if (!\is_array($response) || !isset($response['ok'])) {
            throw new AsyncException('Invalid response from process');
        }

        if (!$response['ok']) {
            $class = $response['class'] ?? \RuntimeException::class;
            $message = $response['error'] ?? 'Unknown error';
            $code = $response['code'] ?? 0;
            
            if (class_exists($class) && is_a($class, \Throwable::class, true)) {
                throw new $class($message, $code);
            }
            
            throw new \RuntimeException($message, $code);
        }

        return $response['data'];
    }

    private function reap(): void
    {
        if ($this->pid !== null) {
            $status = -1;
            pcntl_waitpid($this->pid, $status, WNOHANG);
            $this->pid = null;
        }
        $this->finished = true;
    }

    public function getPid(): ?int
    {
        return $this->pid;
    }

    /**
     * @return resource|null
     */
    public function getSocket(): mixed
    {
        return $this->socket;
    }

    public function getExitCode(): ?int
    {
        if (!$this->finished) {
            return null;
        }

        $status = -1;
        pcntl_waitpid(-1, $status, WNOHANG);
        
        if (pcntl_wifexited($status)) {
            $exitCode = pcntl_wexitstatus($status);
            return \is_int($exitCode) ? $exitCode : null;
        }

        if (pcntl_wifsignaled($status)) {
            $signal = pcntl_wtermsig($status);
            return \is_int($signal) ? -$signal : null;
        }

        return null;
    }

    public function terminate(int $signal = SIGTERM): void
    {
        if ($this->pid !== null && $this->isRunning()) {
            posix_kill($this->pid, $signal);
            $this->reap();
        }
    }

    public function __destruct()
    {
        if (\is_resource($this->socket)) {
            @fclose($this->socket);
        }
        $this->reap();
    }
}
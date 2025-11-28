<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\CPU\Process;

use HappySlucker\AAsync\Contract\SerializerInterface;
use HappySlucker\AAsync\Core\Exception\AsyncException;

final readonly class Channel
{
    private const int HEADER_SIZE = 4;
    private const int MAX_CHUNK_SIZE = 8192;

    public function __construct(
        private mixed $socket,
        private SerializerInterface $serializer
    ) {}

    public function send(mixed $data): void
    {
        $payload = $this->serializer->serialize($data);
        $header = pack('N', \strlen($payload));
        
        $toWrite = $header . $payload;
        $totalLength = \strlen($toWrite);
        $written = 0;
        
        while ($written < $totalLength) {
            $chunk = substr($toWrite, $written, self::MAX_CHUNK_SIZE);
            $bytesWritten = @fwrite($this->socket, $chunk);
            
            if ($bytesWritten === false || $bytesWritten === 0) {
                throw new AsyncException('Failed to write to channel: connection closed or error');
            }
            
            $written += $bytesWritten;
        }
    }

    public function receive(): mixed
    {
        $header = $this->readExact(self::HEADER_SIZE);
        if ($header === null) {
            throw new AsyncException('Failed to read header from channel: connection closed');
        }

        $unpacked = unpack('Nlen', $header);
        if ($unpacked === false || !isset($unpacked['len'])) {
            throw new AsyncException('Failed to unpack header from channel');
        }

        $length = $unpacked['len'];

        $payload = $this->readExact($length);
        if ($payload === null) {
            throw new AsyncException('Failed to read payload from channel: connection closed');
        }

        return $this->serializer->unserialize($payload);
    }

    private function readExact(int $length): ?string
    {
        if ($length === 0) {
            return '';
        }

        $result = '';
        $remaining = $length;
        $maxAttempts = 100;
        $attempts = 0;

        while ($remaining > 0 && $attempts < $maxAttempts) {
            $chunk = @fread($this->socket, min($remaining, self::MAX_CHUNK_SIZE));
            
            if ($chunk === false || $chunk === '') {
                $meta = stream_get_meta_data($this->socket);
                if ($meta['eof'] || $meta['timed_out'] || $meta['blocked']) {
                    break;
                }
                usleep(1000);
                $attempts++;
                continue;
            }

            $result .= $chunk;
            $remaining -= \strlen($chunk);
            $attempts++;
        }

        return $remaining === 0 ? $result : null;
    }

    public function close(): void
    {
        if (\is_resource($this->socket)) {
            @fclose($this->socket);
        }
    }
}
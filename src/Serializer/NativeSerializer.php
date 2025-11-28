<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Serializer;

use HappySlucker\AAsync\Contract\SerializerInterface;

final readonly class NativeSerializer implements SerializerInterface
{
    private bool $hasMsgPack;

    public function __construct()
    {
        $this->hasMsgPack = \function_exists('msgpack_pack');
    }

    public function serialize(mixed $value): string
    {
        return $this->hasMsgPack
            ? msgpack_pack($value)
            : json_encode($value, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
    }

    public function unserialize(string $payload): mixed
    {
        return $this->hasMsgPack
            ? msgpack_unpack($payload)
            : json_decode($payload, true, 512, JSON_THROW_ON_ERROR);
    }
}

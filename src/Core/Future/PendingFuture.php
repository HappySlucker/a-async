<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Core\Future;

use HappySlucker\AAsync\Core\Future\Abstract\BaseFuture;

/**
 * @template T
 * @extends BaseFuture<T>
 */
final class PendingFuture extends BaseFuture
{
    /**
     * @param BaseFuture<T>|null $parent
     */
    public function __construct(
        private readonly ?BaseFuture $parent = null
    ) {}

    /**
     * @return T
     */
    public function await(): mixed
    {
        if (!$this->isResolved && $this->parent) {
            try {
                $this->parent->await();
            } catch (\Throwable) {
            }
        }

        if ($this->error) {
            throw $this->error;
        }

        return $this->result;
    }
}
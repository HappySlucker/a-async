<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Contract;

/**
 * @template-covariant T
 */
interface TaskInterface
{
    /**
     * @return T
     */
    public function run(): mixed;
}
<?php

declare(strict_types=1);

namespace HappySlucker\AAsync;

use HappySlucker\AAsync\Http\HttpFacade;
use HappySlucker\AAsync\CPU\CpuFacade;

final class Async
{
    private static ?HttpFacade $httpInstance = null;
    private static ?CpuFacade $cpuInstance = null;

    public static function http(): HttpFacade
    {
        return self::$httpInstance ??= new HttpFacade();
    }

    public static function cpu(): CpuFacade
    {
        return self::$cpuInstance ??= new CpuFacade();
    }
}

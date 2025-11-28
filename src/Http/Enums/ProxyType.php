<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http\Enums;

enum ProxyType: int
{
    case HTTP = 0;           // CURLPROXY_HTTP
    case SOCKS4 = 4;         // CURLPROXY_SOCKS4
    case SOCKS5 = 5;         // CURLPROXY_SOCKS5
    case SOCKS4A = 6;        // CURLPROXY_SOCKS4A
    case SOCKS5_HOSTNAME = 7; // CURLPROXY_SOCKS5_HOSTNAME
}

<?php

declare(strict_types=1);

namespace HappySlucker\AAsync\Http\Enums;

enum ContentType: string
{
    case JSON = 'application/json';
    case FORM = 'application/x-www-form-urlencoded';
    case MULTIPART = 'multipart/form-data';
    case XML = 'application/xml';
    case TEXT = 'text/plain';
}

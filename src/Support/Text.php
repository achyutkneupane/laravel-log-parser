<?php

declare(strict_types=1);

namespace Achyutn\LaravelLogParser\Support;

final class Text
{
    public static function trim(string $value): string
    {
        return preg_replace('/^[\p{Z}\s]+|[\p{Z}\s]+$/u', '', $value) ?? $value;
    }
}

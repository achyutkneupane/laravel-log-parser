<?php

declare(strict_types=1);

namespace AchyutN\LaravelLogParser\Support;

use Illuminate\Support\Str;

final class Text
{
    public static function trim(string $value): string
    {
        return Str::of($value)->trim()->toString();
    }
}

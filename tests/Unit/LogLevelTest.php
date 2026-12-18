<?php

declare(strict_types=1);

use Achyutn\LaravelLogParser\Enums\LogLevel;

it('exposes all supported log levels as string values', function () {
    $values = array_map(fn (LogLevel $level): string => $level->value, LogLevel::cases());

    expect($values)->toBe([
        'alert',
        'critical',
        'debug',
        'emergency',
        'error',
        'info',
        'notice',
        'warning',
        'mail',
    ]);
});

it('can be created from its string value', function () {
    expect(LogLevel::from('error'))->toBe(LogLevel::ERROR)
        ->and(LogLevel::from('mail'))->toBe(LogLevel::MAIL);
});

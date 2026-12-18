<?php

declare(strict_types=1);

use Achyutn\LaravelLogParser\Enums\LogLevel;
use Achyutn\LaravelLogParser\Parsers\FileLogParser;

it('parses logs with plain PHP construction and no framework container', function () {
    $parser = new FileLogParser;
    $rows = iterator_to_array($parser->parse(__DIR__.'/Fixtures/laravel.log', 'laravel.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['log_level'])->toBe(LogLevel::ERROR)
        ->and($rows[0]['message'])->toBe('Sample log');
});

it('uses the default mail parser with a configured timezone', function () {
    $parser = new FileLogParser(timezone: 'Asia/Kathmandu');
    $rows = iterator_to_array($parser->parse(__DIR__.'/Fixtures/mail.log', 'mail.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['log_level'])->toBe(LogLevel::MAIL)
        ->and($rows[0]['mail']['sent_date'] ?? null)->toBe('2025-08-09 12:18:13 AM');
});

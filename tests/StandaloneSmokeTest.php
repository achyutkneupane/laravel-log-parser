<?php

declare(strict_types=1);

use AchyutN\LaravelLogParser\Enums\LogLevel;
use AchyutN\LaravelLogParser\Parsers\FileLogParser;

it('parses logs with default parser construction', function () {
    $parser = new FileLogParser;
    $rows = iterator_to_array($parser->parse(__DIR__.'/Fixtures/laravel.log', 'laravel.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['log_level'])->toBe(LogLevel::ERROR)
        ->and($rows[0]['message'])->toBe('Sample log');
});

it('uses the configured Laravel timezone with the default mail parser', function () {
    config(['app.timezone' => 'Asia/Kathmandu']);

    $parser = new FileLogParser;
    $rows = iterator_to_array($parser->parse(__DIR__.'/Fixtures/mail.log', 'mail.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['log_level'])->toBe(LogLevel::MAIL)
        ->and($rows[0]['mail']['sent_date'] ?? null)->toBe('2025-08-09 12:18:13 AM');
});

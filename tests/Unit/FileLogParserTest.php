<?php

declare(strict_types=1);

use AchyutN\LaravelLogParser\Enums\LogLevel;
use AchyutN\LaravelLogParser\Parsers\DefaultMailParser;
use AchyutN\LaravelLogParser\Parsers\DefaultStackTraceParser;
use AchyutN\LaravelLogParser\Parsers\FileLogParser;

function fixturePath(string $file): string
{
    return __DIR__.'/../Fixtures/'.$file;
}

it('detects mail entries', function () {
    $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);

    expect($parser->isMailEntry("From: hello@example.com\nTo: someone@example.com\nSubject: Hi\nMIME-Version: 1.0\nMessage-ID: <abc@x.com>"))->toBeTrue()
        ->and($parser->isMailEntry('Sample log message'))->toBeFalse();
});

it('yields log rows from a file', function () {
    $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);

    $rows = iterator_to_array($parser->parse(fixturePath('laravel.log'), 'laravel.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['date'])->toBe('2024-08-06 20:15:00')
        ->and($rows[0]['env'])->toBe('local')
        ->and($rows[0]['log_level'])->toBe(LogLevel::ERROR)
        ->and($rows[0]['message'])->toBe('Sample log')
        ->and($rows[0]['file'])->toBe('laravel.log');
});

it('parses stack trace entries', function () {
    $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);

    $rows = iterator_to_array($parser->parse(fixturePath('stack-trace.log'), 'stack-trace.log'));

    expect($rows)->toHaveCount(2)
        ->and($rows[0]['has_stack'])->toBeTrue()
        ->and($rows[0]['raw_stack'])->toContain('[stacktrace]');
});

it('parses mail entries through the default mail parser', function () {
    $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);

    $rows = iterator_to_array($parser->parse(fixturePath('mail.log'), 'mail.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['log_level'])->toBe(LogLevel::MAIL)
        ->and($rows[0]['mail'])->not->toBeNull();
});

it('yields no rows for a nonexistent file', function () {
    $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);

    $rows = iterator_to_array($parser->parse(fixturePath('missing.log'), 'missing.log'));

    expect($rows)->toBeEmpty();
});

it('shortens exception paths relative to the Laravel base path', function () {
    $file = tempnam(sys_get_temp_dir(), 'log-parser-');
    expect($file)->toBeString();

    $basePath = base_path();

    file_put_contents($file, implode("\n", [
        "[2025-08-09 00:18:13] local.ERROR: Failure {\"exception\":\"[object] (RuntimeException(code: 0): Boom at {$basePath}/src/File.php:42)",
        '[stacktrace]',
        '#0 {main}',
        '"}',
    ]));

    try {
        $parser = new FileLogParser;
        $rows = iterator_to_array($parser->parse($file, 'test.log'));

        expect($rows[0]['description'] ?? null)->toBe('src/File.php:42');
    } finally {
        @unlink($file);
    }
});

it('shortens Windows-style exception paths', function () {
    $file = tempnam(sys_get_temp_dir(), 'log-parser-');
    expect($file)->toBeString();

    $basePath = str_replace('/', '\\', base_path());

    file_put_contents($file, implode("\n", [
        "[2025-08-09 00:18:13] local.ERROR: Failure {\"exception\":\"[object] (RuntimeException(code: 0): Boom at {$basePath}\\src\\File.php:42)",
        '[stacktrace]',
        '#0 {main}',
        '"}',
    ]));

    try {
        $parser = new FileLogParser;
        $rows = iterator_to_array($parser->parse($file, 'test.log'));

        expect($rows[0]['description'] ?? null)->toBe('src/File.php:42');
    } finally {
        @unlink($file);
    }
});

<?php

declare(strict_types=1);

use AchyutN\LaravelLogParser\Parsers\DefaultStackTraceParser;

it('detects stack traces by marker or frame', function () {
    $parser = new DefaultStackTraceParser;

    expect($parser->hasStack("message\n[stacktrace]\n#0 file.php(1): fn()"))->toBeTrue()
        ->and($parser->hasStack("message\n#0 file.php(1): fn()"))->toBeTrue()
        ->and($parser->hasStack('plain log message'))->toBeFalse();
});

it('extracts stack trace frames', function () {
    $parser = new DefaultStackTraceParser;
    $raw = implode("\n", [
        'message',
        '[stacktrace]',
        '#0 /path/to/another_file.php(456): someFunction()',
        '#1 /path/to/file.php(123): otherFunction()',
        '#2 {main}',
        '"}',
    ]);

    expect($parser->extract($raw))->toBe([
        ['trace' => '#0 /path/to/another_file.php(456): someFunction()'],
        ['trace' => '#1 /path/to/file.php(123): otherFunction()'],
        ['trace' => '#2 {main}'],
    ]);
});

it('returns no frames when there is no trace body', function () {
    $parser = new DefaultStackTraceParser;

    expect($parser->extract('message'))->toBe([])
        ->and($parser->extract("message\n0"))->toBe([])
        ->and($parser->extract("message\nsingle line"))->toBe([]);
});

<?php

declare(strict_types=1);

use Achyutn\LaravelLogParser\Enums\LogLevel;
use Achyutn\LaravelLogParser\Parsers\DefaultMailParser;
use Achyutn\LaravelLogParser\Parsers\DefaultStackTraceParser;
use Achyutn\LaravelLogParser\Parsers\FileLogParser;

it('parses logs with plain PHP construction and no framework container', function () {
    $parser = new FileLogParser(new DefaultMailParser, new DefaultStackTraceParser);
    $rows = iterator_to_array($parser->parse(__DIR__.'/Fixtures/laravel.log', 'laravel.log'));

    expect($rows)->toHaveCount(1)
        ->and($rows[0]['log_level'])->toBe(LogLevel::ERROR)
        ->and($rows[0]['message'])->toBe('Sample log');
});

<?php

declare(strict_types=1);

use AchyutN\LaravelLogParser\Enums\LogLevel;
use AchyutN\LaravelLogParser\Parsers\DefaultMailParser;

it('detects full mail stacks', function () {
    $parser = new DefaultMailParser;

    $raw = "From: hello@example.com\nTo: someone@example.com\nSubject: Hi\nMIME-Version: 1.0\nMessage-ID: <abc@x.com>";

    expect($parser->isMailStack($raw))->toBeTrue()
        ->and($parser->isMailStack("From: hello@example.com\nSubject: Hi"))->toBeFalse()
        ->and($parser->isMailStack(null))->toBeFalse();
});

it('extracts mail details from raw mail', function () {
    $parser = new DefaultMailParser;

    $raw = implode("\n", [
        'From: Achyut <achyut@example.com>',
        'To: Someone <someone@example.com>',
        'Subject: Test Subject',
        'MIME-Version: 1.0',
        'Date: Sat, 09 Aug 2025 00:18:13 +0545',
        'Message-ID: <abc@x.com>',
        'Content-Type: multipart/alternative; boundary=OcFZ3Fi3',
        '',
        '--OcFZ3Fi3',
        'Content-Type: text/plain; charset=UTF-8',
        '',
        'Body text',
        '',
        '--OcFZ3Fi3--',
    ]);

    $details = $parser->parseRaw($raw);

    expect($details)->not->toBeNull()
        ->and($details['sender']['email'])->toBe('achyut@example.com')
        ->and($details['receiver']['email'])->toBe('someone@example.com')
        ->and($details['subject'])->toBe('Test Subject')
        ->and($details['plain'])->toContain('Body text');
});

it('builds a mail log row', function () {
    $parser = new DefaultMailParser;

    $mailLine = [
        'date' => '2025-08-09 00:18:13',
        'env' => 'local',
        'message' => implode("\n", [
            'From: hello@example.com',
            'To: someone@example.com',
            'Subject: Hello',
            'MIME-Version: 1.0',
            'Message-ID: <abc@x.com>',
            'Content-Type: multipart/alternative; boundary=OcFZ3Fi3',
            '',
            '--OcFZ3Fi3',
            'Content-Type: text/plain; charset=UTF-8',
            '',
            'This is the body',
            '',
            '--OcFZ3Fi3--',
        ]),
    ];

    $row = $parser->parse($mailLine, 'laravel.log');

    expect($row)->not->toBeNull()
        ->and($row['log_level'])->toBe(LogLevel::MAIL)
        ->and($row['message'])->toBe('Hello')
        ->and($row['file'])->toBe('laravel.log')
        ->and($row['mail']['plain'])->toContain('This is the body');
});

it('uses the configured Laravel timezone when formatting mail dates', function () {
    config(['app.timezone' => 'Asia/Kathmandu']);

    $parser = new DefaultMailParser;

    $raw = implode("\n", [
        'From: Achyut <achyut@example.com>',
        'To: Someone <someone@example.com>',
        'Subject: Test Subject',
        'MIME-Version: 1.0',
        'Date: Sat, 09 Aug 2025 12:00:00 +0000',
        'Message-ID: <abc@x.com>',
    ]);

    $details = $parser->parseRaw($raw);

    expect($details['sent_date'] ?? null)->toBe('2025-08-09 05:45:00 PM');
});

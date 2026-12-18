# achyutn/laravel-log-parser

A plain PHP package that parses Laravel/Monolog log files into associative arrays. It has no runtime framework dependencies and can be used outside Laravel.

## Why this package exists

[filament-log-viewer](https://github.com/achyutkneupane/filament-log-viewer) supports three versions of Filament. v1 has no updates nowadays, and maintaining those branches is hectic. Changing logic in the parser previously resulted in multiple rollouts. The parser is therefore separated into this package, and filament-log-viewer is now coupled to the parser package.

## Requirements

- PHP 8.2 or newer

## Installation

```bash
composer require achyutn/laravel-log-parser
```

## Usage

```php
<?php

use Achyutn\LaravelLogParser\Parsers\DefaultMailParser;
use Achyutn\LaravelLogParser\Parsers\DefaultStackTraceParser;
use Achyutn\LaravelLogParser\Parsers\FileLogParser;

$parser = new FileLogParser(
    new DefaultMailParser(),
    new DefaultStackTraceParser(),
    basePath: '/path/to/your/app',
);

foreach ($parser->parse('/path/to/your/app/storage/logs/laravel.log', 'laravel.log') as $row) {
    echo $row['log_level']->value.': '.$row['message'].PHP_EOL;
}
```

Each row contains:

```php
[
    'date' => string,
    'env' => string,
    'log_level' => \Achyutn\LaravelLogParser\Enums\LogLevel,
    'message' => string,
    'description' => ?string,
    'mail' => ?array,
    'context' => ?array,
    'raw_stack' => string,
    'has_stack' => bool,
    'file' => string,
]
```

### Mail date timezone

`DefaultMailParser` formats mail dates using the system timezone by default. Pass a timezone explicitly when constructing the parser and use it through `FileLogParser`:

```php
<?php

use Achyutn\LaravelLogParser\Parsers\DefaultMailParser;
use Achyutn\LaravelLogParser\Parsers\DefaultStackTraceParser;
use Achyutn\LaravelLogParser\Parsers\FileLogParser;

$mailParser = new DefaultMailParser('Asia/Kathmandu');

$parser = new FileLogParser(
    $mailParser,
    new DefaultStackTraceParser(),
);

$rows = iterator_to_array(
    $parser->parse('/path/to/logs/mail.log', 'mail.log')
);

foreach ($rows as $row) {
    $sentDate = $row['mail']['sent_date'] ?? null;

    if ($sentDate !== null) {
        echo $sentDate.PHP_EOL;
    }
}
```

### Contracts

- `Achyutn\LaravelLogParser\Contracts\LogParser`
- `Achyutn\LaravelLogParser\Contracts\MailParser`
- `Achyutn\LaravelLogParser\Contracts\StackTraceParser`

### Log levels

The parser package exposes a plain string-backed `Achyutn\LaravelLogParser\Enums\LogLevel` enum with `alert`, `critical`, `debug`, `emergency`, `error`, `info`, `notice`, `warning`, and `mail` cases.

## Testing

```bash
composer validate --strict
vendor/bin/pest
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=2G
vendor/bin/rector process --dry-run --config=rector.php
```

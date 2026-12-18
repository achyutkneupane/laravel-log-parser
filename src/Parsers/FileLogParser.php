<?php

declare(strict_types=1);

namespace Achyutn\LaravelLogParser\Parsers;

use Achyutn\LaravelLogParser\Contracts\LogParser;
use Achyutn\LaravelLogParser\Contracts\MailParser;
use Achyutn\LaravelLogParser\Contracts\StackTraceParser;
use Achyutn\LaravelLogParser\Enums\LogLevel;
use Achyutn\LaravelLogParser\Support\Text;
use Generator;

/**
 * @phpstan-import-type LogRow from LogParser
 */
class FileLogParser implements LogParser
{
    private readonly MailParser $mailParser;

    private readonly StackTraceParser $stackTraceParser;

    public function __construct(
        ?MailParser $mailParser = null,
        ?StackTraceParser $stackTraceParser = null,
        private readonly ?string $basePath = null,
        ?string $timezone = null,
    ) {
        $this->mailParser = $mailParser ?? new DefaultMailParser($timezone);
        $this->stackTraceParser = $stackTraceParser ?? new DefaultStackTraceParser;
    }

    /**
     * @return Generator<int, LogRow>
     */
    public function parse(string $filePath, string $fileName): Generator
    {
        if (! is_file($filePath) || ! is_readable($filePath)) {
            return;
        }

        $handle = @fopen($filePath, 'r');
        if ($handle === false) {
            return;
        }

        $entryLines = [];

        while (($line = fgets($handle)) !== false) {
            $line = rtrim($line, "\r\n");

            if (($line[0] ?? '') === '[' && ($line[20] ?? '') === ']' && $entryLines !== []) {
                $parsed = $this->parseLogEntry($entryLines, $fileName);
                if ($parsed) {
                    yield $parsed;
                }
                $entryLines = [];
            }
            $entryLines[] = $line;
        }

        if ($entryLines !== []) {
            $parsed = $this->parseLogEntry($entryLines, $fileName);
            if ($parsed) {
                yield $parsed;
            }
        }

        fclose($handle);
    }

    public function isMailEntry(string $message): bool
    {
        return $this->mailParser->isMailStack($message);
    }

    /**
     * @param  array<int, string>  $lines
     * @return LogRow|null
     */
    protected function parseLogEntry(array $lines, string $file): ?array
    {
        $entry = implode("\n", $lines);

        preg_match('/\[(?<date>[\d\-:\s]+)\]\s(?<env>\w+)\.(?<level>\w+):\s(?<message>.*)/s', $entry, $matches);

        if (! isset($matches['level']) || ! isset($matches['message']) || ! isset($matches['date']) || ! isset($matches['env'])) {
            return null;
        }

        if ($this->mailParser->isMailStack($matches['message'])) {
            $mailLine = [
                'date' => $matches['date'],
                'env' => $matches['env'],
                'message' => $matches['message'],
            ];

            return $this->mailParser->parse($mailLine, $file);
        }

        $messagePart = Text::trim($matches['message']);

        [$message, $description, $context] = $this->splitMessagesAndContext($messagePart);

        return [
            'date' => Text::trim($matches['date']),
            'env' => Text::trim($matches['env']),
            'log_level' => LogLevel::from(mb_strtolower(Text::trim($matches['level']))),
            'message' => $message,
            'description' => $description,
            'context' => $context,
            'mail' => null,
            'has_stack' => $this->stackTraceParser->hasStack($matches['message']),
            'raw_stack' => $matches['message'],
            'file' => $file,
        ];
    }

    /**
     * @return array{0: string, 1: string|null, 2: array<string, mixed>|null}
     */
    protected function splitMessagesAndContext(string $raw): array
    {
        $pattern = '/^(?<message>.*?)(?<json>\{.*\})$/s';

        if (preg_match($pattern, $raw, $matches)) {
            $message = Text::trim($matches['message']);
            $json = Text::trim($matches['json']);
            $decoded = json_decode($json, true);

            $jsonFirstLine = (string) strtok($json, "\n");

            $regex = '/"exception":"\[object\] \(.*?\(code: \d+\): (?<real_msg>.*?) (?<loc>at\s\/.*?)\)$/s';

            if (preg_match($regex, $jsonFirstLine, $stackMatches)) {
                $description = $this->shortenPath(Text::trim($stackMatches['loc']));
                $message = Text::trim($stackMatches['real_msg']);
            } else {
                $description = null;
            }

            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($decoded)) {
                $context = null;
            } else {
                /** @var array<string, mixed> $context */
                $context = array_map(fn ($value): mixed => is_string($value) && $this->looksLikeJson($value)
                    ? json_decode($value, true) ?? $value
                    : $value,
                    $decoded
                );
            }

            return [$message, $description, $context];
        }

        return [Text::trim($raw), null, null];
    }

    protected function looksLikeJson(string $value): bool
    {
        $value = Text::trim($value);

        return
            (str_starts_with($value, '{') && str_ends_with($value, '}')) ||
            (str_starts_with($value, '[') && str_ends_with($value, ']'));
    }

    protected function shortenPath(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if ($this->basePath !== null) {
            $prefix = rtrim($this->basePath, DIRECTORY_SEPARATOR).DIRECTORY_SEPARATOR;
            $position = mb_strpos($path, $prefix);
            if ($position !== false) {
                return mb_substr($path, $position + mb_strlen($prefix));
            }
        }

        return $path;
    }
}

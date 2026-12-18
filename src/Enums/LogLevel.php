<?php

declare(strict_types=1);

namespace AchyutN\LaravelLogParser\Enums;

enum LogLevel: string
{
    case ALERT = 'alert';
    case CRITICAL = 'critical';
    case DEBUG = 'debug';
    case EMERGENCY = 'emergency';
    case ERROR = 'error';
    case INFO = 'info';
    case NOTICE = 'notice';
    case WARNING = 'warning';
    case MAIL = 'mail';
}

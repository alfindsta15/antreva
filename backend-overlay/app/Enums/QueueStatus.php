<?php

namespace App\Enums;

enum QueueStatus: string
{
    case Waiting = 'waiting';
    case Called = 'called';
    case Serving = 'serving';
    case Completed = 'completed';
    case Skipped = 'skipped';
    case Cancelled = 'cancelled';

    /** @return string[] */
    public static function active(): array
    {
        return [self::Waiting->value, self::Called->value, self::Serving->value];
    }

    public function canTransitionTo(self $to): bool
    {
        $allowed = match ($this) {
            self::Waiting => [self::Called, self::Cancelled],
            self::Called => [self::Serving, self::Skipped, self::Cancelled],
            self::Serving => [self::Completed],
            default => [],
        };

        return in_array($to, $allowed, true);
    }
}

<?php

namespace App\Enums;

enum BugSeverity: string
{
    case S1 = 's1';
    case S2 = 's2';
    case S3 = 's3';
    case S4 = 's4';

    public function label(): string
    {
        return match ($this) {
            self::S1 => 'S1 – Critical',
            self::S2 => 'S2 – High',
            self::S3 => 'S3 – Medium',
            self::S4 => 'S4 – Low',
        };
    }

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    /** Whether this severity requires PM + PO notification ("plan within 1 working day"). */
    public function requiresPmPoFlag(): bool
    {
        return $this === self::S2;
    }

    /** Whether this severity goes into the active sprint. */
    public function goesToActiveSprint(): bool
    {
        return $this === self::S1;
    }

    /** Whether this severity goes to the top of the backlog with "Needs triage" label. */
    public function goesToBacklogTop(): bool
    {
        return in_array($this, [self::S3, self::S4], true);
    }
}

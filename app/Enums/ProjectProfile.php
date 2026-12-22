<?php

namespace App\Enums;

enum ProjectProfile: string
{
    case Lite = 'lite';
    case Standard = 'standard';
    case Formal = 'formal';

    public function label(): string
    {
        return match ($this) {
            self::Lite => 'Lite',
            self::Standard => 'Standard',
            self::Formal => 'Formal',
        };
    }

    public function description(): string
    {
        return match ($this) {
            self::Lite => 'Small, short internal projects (Sprints page hidden).',
            self::Standard => 'Default workflow with backlog, board, and sprints.',
            self::Formal => 'External customer, contract, or high-criticality governance.',
        };
    }

    public function usesSprints(): bool
    {
        return $this !== self::Lite;
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

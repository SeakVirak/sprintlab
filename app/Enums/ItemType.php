<?php

namespace App\Enums;

enum ItemType: string
{
    case Epic = 'epic';
    case Story = 'story';
    case Task = 'task';
    case Bug = 'bug';

    public function label(): string
    {
        return match ($this) {
            self::Epic => 'Epic',
            self::Story => 'Story',
            self::Task => 'Task',
            self::Bug => 'Bug',
        };
    }

    /**
     * @return list<string>
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}

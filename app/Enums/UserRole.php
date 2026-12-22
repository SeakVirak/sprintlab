<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case PM = 'pm';
    case ProductOwner = 'product_owner';
    case Developer = 'developer';
    case QA = 'qa';

    public function label(): string
    {
        return match ($this) {
            self::Admin => 'Admin',
            self::PM => 'PM',
            self::ProductOwner => 'Product Owner',
            self::Developer => 'Developer',
            self::QA => 'QA',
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

<?php

namespace App\Enums;

enum SessionType: string
{
    case Regular = 'regular';
    case Makeup = 'makeup';

    public function label(): string
    {
        return match ($this) {
            self::Regular => 'Régulière',
            self::Makeup => 'Rattrapage',
        };
    }
}

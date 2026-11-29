<?php

namespace App\Enums;

enum StatLevel
{
    case Low;
    case Medium;
    case High;

    /**
     * Get the CSS class that colors a value button on the PADD.
     */
    public function cssClass(): string
    {
        return match ($this) {
            self::Low => 'stat-low',
            self::Medium => 'stat-medium',
            self::High => 'stat-high',
        };
    }
}

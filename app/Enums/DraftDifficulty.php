<?php

namespace App\Enums;

enum DraftDifficulty: string
{
    case Easy = 'easy';
    case Normal = 'normal';
    case Hard = 'hard';
    case Expert = 'expert';
    case Legend = 'legend';

    public function rerolls(): int
    {
        return match ($this) {
            self::Easy => 8,
            self::Normal => 5,
            self::Hard => 3,
            self::Expert => 1,
            self::Legend => 0,
        };
    }

    public function includesTier2(): bool
    {
        return match ($this) {
            self::Easy,
            self::Normal => false,

            self::Hard,
            self::Expert,
            self::Legend => true,
        };
    }
}
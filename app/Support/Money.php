<?php

namespace App\Support;

class Money
{
    public static function format(float|int|string|null $amount, int $decimals = 2): string
    {
        $value = (float) ($amount ?? 0);
        $formatted = number_format(abs($value), $decimals, '.', ',');

        return ($value < 0 ? '-' : '').'RM'.$formatted;
    }
}

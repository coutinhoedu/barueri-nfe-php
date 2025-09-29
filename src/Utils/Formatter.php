<?php

namespace BarueriNfe\Utils;

class Formatter
{
    /**
     * Formata um campo de texto (alfanumérico).
     * @param string|null $value
     * @param int $length
     * @return string
     */
    public static function texto(?string $value, int $length): string
    {
        return str_pad(substr($value ?? '', 0, $length), $length, ' ', STR_PAD_RIGHT);
    }

    /**
     * Formata um campo numérico.
     * @param int|float|string|null $value
     * @param int $length
     * @param int $decimals
     * @return string
     */
    public static function numero($value, int $length, int $decimals = 0): string
    {
        $number = (float)($value ?? 0);
        $formatted = number_format($number, $decimals, '', '');
        return str_pad($formatted, $length, '0', STR_PAD_LEFT);
    }
}
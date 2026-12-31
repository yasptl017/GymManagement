<?php

namespace App\Support;

/**
 * An amount of rupees written out in words with the Indian grouping (thousand, lakh, crore), as printed on receipts,
 * e.g. 4500 gives "Rupees Four Thousand Five Hundred Only".
 */
class AmountInWords
{
    private const array ONES = [
        '', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten',
        'Eleven', 'Twelve', 'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen',
    ];

    private const array TENS = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

    public static function rupees(float $amount): string
    {
        $paise = (int) round(abs($amount) * 100);
        $rupees = intdiv($paise, 100);
        $paise %= 100;

        $words = 'Rupees '.($rupees === 0 ? 'Zero' : self::number($rupees));
        if ($paise > 0) {
            $words .= ' and '.self::number($paise).' Paise';
        }

        return ($amount < 0 ? 'Minus ' : '').$words.' Only';
    }

    private static function number(int $number): string
    {
        $parts = [];
        foreach ([10000000 => 'Crore', 100000 => 'Lakh', 1000 => 'Thousand', 100 => 'Hundred'] as $size => $name) {
            if ($number >= $size) {
                $count = intdiv($number, $size);
                $parts[] = ($size === 10000000 ? self::number($count) : self::belowHundred($count)).' '.$name;
                $number %= $size;
            }
        }
        if ($number > 0) {
            $parts[] = self::belowHundred($number);
        }

        return implode(' ', $parts);
    }

    private static function belowHundred(int $number): string
    {
        if ($number < 20) {
            return self::ONES[$number];
        }

        return trim(self::TENS[intdiv($number, 10)].' '.self::ONES[$number % 10]);
    }
}

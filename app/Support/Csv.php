<?php

namespace App\Support;

class Csv
{
    /**
     * Stop spreadsheet apps from treating customer-entered text as a formula. Plain numbers, such as a
     * negative amount, cannot be formulas and are left as they are.
     */
    public static function safeCell(mixed $value): string
    {
        $value = (string) $value;

        if (preg_match('/^-?\d+(\.\d+)?$/', $value) === 1) {
            return $value;
        }

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}

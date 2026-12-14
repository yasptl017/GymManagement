<?php

namespace App\Support;

class Csv
{
    /**
     * Stop spreadsheet apps from treating customer-entered text as a formula.
     */
    public static function safeCell(mixed $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'".$value : $value;
    }
}

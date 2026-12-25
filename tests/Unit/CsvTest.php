<?php

use App\Support\Csv;

test('text that could run as a formula is quoted', function (string $value) {
    expect(Csv::safeCell($value))->toBe("'".$value);
})->with(['=SUM(1,1)', '+1+1', '-1-1', '-2+3', '@cmd', "\tTab"]);

test('plain numbers, negative ones included, are kept as they are', function (string $value) {
    expect(Csv::safeCell($value))->toBe($value);
})->with(['42', '-3.5', '-200.00', '0.75']);

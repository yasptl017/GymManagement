<?php

use App\Support\AmountInWords;

test('amounts are written in words with the indian grouping', function (float $amount, string $words) {
    expect(AmountInWords::rupees($amount))->toBe($words);
})->with([
    'zero' => [0, 'Rupees Zero Only'],
    'teens' => [15, 'Rupees Fifteen Only'],
    'tens and ones' => [99, 'Rupees Ninety Nine Only'],
    'thousands' => [4500, 'Rupees Four Thousand Five Hundred Only'],
    'lakhs' => [125050, 'Rupees One Lakh Twenty Five Thousand Fifty Only'],
    'crores' => [23456789, 'Rupees Two Crore Thirty Four Lakh Fifty Six Thousand Seven Hundred Eighty Nine Only'],
    'paise' => [10.5, 'Rupees Ten and Fifty Paise Only'],
    'refunds' => [-200, 'Minus Rupees Two Hundred Only'],
]);

<?php

declare(strict_types=1);

use App\Services\Order\PhoneNormalizer;

it('menyeragamkan berbagai cara menulis nomor yang sama', function (string $input) {
    // Satu orang bisa menulis nomornya dengan lima cara berbeda; semuanya
    // harus bermuara ke satu baris pelanggan yang sama.
    expect(PhoneNormalizer::normalize($input))->toBe('6281234567890');
})->with([
    '081234567890',
    '+6281234567890',
    '6281234567890',
    '0812-3456-7890',
    '+62 812 3456 7890',
    '(0812) 3456-7890',
    '81234567890',
]);

it('menolak yang bukan nomor Indonesia yang masuk akal', function (string $input) {
    expect(PhoneNormalizer::normalize($input))->toBeNull();
})->with([
    '',
    'bukan nomor',
    '0812',
    '08123456789012345',
]);

it('menampilkan kembali dalam bentuk yang enak dibaca', function () {
    expect(PhoneNormalizer::display('6281234567890'))->toBe('0812-3456-7890');
});

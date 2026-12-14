<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Support\Validator;
use PHPUnit\Framework\TestCase;

final class ValidatorTest extends TestCase
{
    public function testPassesForValidRegistrationData(): void
    {
        $validator = new Validator([
            'name' => 'Budi Santoso',
            'email' => 'budi@example.test',
            'phone' => '081234567890',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            'terms' => '1',
        ]);

        $validator
            ->required('name', 'Nama')
            ->email('email')
            ->phone('phone')
            ->min('password', 8, 'Password')
            ->confirmed('password', 'password_confirmation', 'Konfirmasi password')
            ->accepted('terms', 'Syarat & ketentuan');

        self::assertFalse($validator->fails());
        self::assertSame([], $validator->errors());
    }

    public function testReportsInvalidFields(): void
    {
        $validator = new Validator([
            'name' => '   ',
            'email' => 'bukan-email',
            'phone' => '12345',
            'password' => 'abc',
            'password_confirmation' => 'xyz',
            'terms' => '0',
        ]);

        $validator
            ->required('name', 'Nama')
            ->email('email')
            ->phone('phone')
            ->min('password', 8, 'Password')
            ->confirmed('password', 'password_confirmation', 'Konfirmasi password')
            ->accepted('terms', 'Syarat & ketentuan');

        self::assertTrue($validator->fails());
        self::assertArrayHasKey('name', $validator->errors());
        self::assertArrayHasKey('email', $validator->errors());
        self::assertArrayHasKey('phone', $validator->errors());
        self::assertArrayHasKey('password', $validator->errors());
        self::assertArrayHasKey('terms', $validator->errors());
    }

    public function testDateAndNumericValidation(): void
    {
        $validator = new Validator([
            'due_date' => '2026-02-30',
            'price' => 'seratus ribu',
            'amount' => '50000',
        ]);

        $validator->date('due_date', 'Tanggal')->numeric('price', 'Harga')->minValue('amount', 100000, 'Nominal');

        self::assertArrayHasKey('due_date', $validator->errors());
        self::assertArrayHasKey('price', $validator->errors());
        self::assertArrayHasKey('amount', $validator->errors());
    }

    public function testSafeOldHidesSensitiveFields(): void
    {
        $validator = new Validator([
            'name' => 'Budi',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
            '_token' => 'token-csrf',
        ]);

        self::assertSame(['name' => 'Budi'], $validator->safeOld());
    }
}

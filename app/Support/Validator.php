<?php

declare(strict_types=1);

namespace App\Support;

use DateTimeImmutable;

/**
 * Validator form sederhana dengan pesan bahasa Indonesia.
 */
final class Validator
{
    /** @var array<string, string> */
    private array $errors = [];

    /** @var array<string, mixed> */
    private array $data;

    /**
     * @param array<string, mixed> $data
     */
    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public function required(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if (is_string($value) ? trim($value) === '' : $value === null) {
            $this->errors[$field] ??= $label . ' wajib diisi.';
        }

        return $this;
    }

    public function email(string $field, string $label = 'Email'): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if ($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
            $this->errors[$field] ??= $label . ' tidak valid.';
        }

        return $this;
    }

    public function phone(string $field, string $label = 'Nomor WhatsApp'): self
    {
        $value = preg_replace('/[\s\-()]+/', '', (string) ($this->data[$field] ?? '')) ?? '';

        if ($value !== '' && !preg_match('/^(?:\+?62|0)8[1-9][0-9]{6,11}$/', $value)) {
            $this->errors[$field] ??= $label . ' tidak valid (contoh: 081234567890).';
        }

        return $this;
    }

    public function min(string $field, int $length, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if ($value !== '' && mb_strlen($value) < $length) {
            $this->errors[$field] ??= $label . ' minimal ' . $length . ' karakter.';
        }

        return $this;
    }

    public function max(string $field, int $length, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if (mb_strlen($value) > $length) {
            $this->errors[$field] ??= $label . ' maksimal ' . $length . ' karakter.';
        }

        return $this;
    }

    public function confirmed(string $field, string $confirmationField, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');
        $confirmation = (string) ($this->data[$confirmationField] ?? '');

        if ($value !== '' && $value !== $confirmation) {
            $this->errors[$field] ??= $label . ' tidak sama.';
        }

        return $this;
    }

    public function numeric(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if ($value !== null && $value !== '' && !is_numeric($value)) {
            $this->errors[$field] ??= $label . ' harus berupa angka.';
        }

        return $this;
    }

    public function minValue(string $field, float $minimum, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if ($value !== null && $value !== '' && (!is_numeric($value) || (float) $value < $minimum)) {
            $this->errors[$field] ??= $label . ' minimal ' . money($minimum) . '.';
        }

        return $this;
    }

    public function date(string $field, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if ($value === '') {
            return $this;
        }

        $parsed = DateTimeImmutable::createFromFormat('Y-m-d', $value);

        if ($parsed === false || $parsed->format('Y-m-d') !== $value) {
            $this->errors[$field] ??= $label . ' tidak valid.';
        }

        return $this;
    }

    public function in(string $field, array $allowed, string $label): self
    {
        $value = (string) ($this->data[$field] ?? '');

        if ($value !== '' && !in_array($value, $allowed, true)) {
            $this->errors[$field] ??= $label . ' tidak valid.';
        }

        return $this;
    }

    public function accepted(string $field, string $label): self
    {
        $value = $this->data[$field] ?? null;

        if (!in_array($value, ['1', 1, true, 'on', 'yes'], true)) {
            $this->errors[$field] ??= $label . ' harus disetujui.';
        }

        return $this;
    }

    public function add(string $field, string $message): self
    {
        $this->errors[$field] ??= $message;

        return $this;
    }

    public function fails(): bool
    {
        return $this->errors !== [];
    }

    /**
     * @return array<string, string>
     */
    public function errors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function safeOld(): array
    {
        $hidden = ['password', 'password_confirmation', 'mikrotik_password', '_token'];
        $old = $this->data;

        foreach ($hidden as $field) {
            unset($old[$field]);
        }

        return $old;
    }
}

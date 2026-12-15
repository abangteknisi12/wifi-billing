<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Operasi router yang dibutuhkan aplikasi untuk PPPoE dan hotspot.
 */
interface MikrotikClient
{
    /**
     * @return array{name: string, version: string}
     */
    public function identity(): array;

    /**
     * @return array{id: string, name: string, profile: string, disabled: bool, service: string}|null
     */
    public function findUser(string $serviceType, string $username): ?array;

    /**
     * @return array{id: string, name: string, profile: string, disabled: bool, service: string}
     */
    public function createUser(
        string $serviceType,
        string $username,
        string $password,
        string $profile,
        bool $disabled = false,
    ): array;

    /**
     * @param array{name?: string, password?: string, profile?: string, disabled?: bool} $fields
     */
    public function updateUser(string $serviceType, string $id, array $fields): void;

    public function removeUser(string $serviceType, string $id): void;

    /**
     * Putuskan sesi aktif pelanggan. Mengembalikan jumlah sesi yang diputus.
     */
    public function kickActive(string $serviceType, string $username): int;
}

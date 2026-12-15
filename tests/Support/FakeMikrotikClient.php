<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Services\MikrotikClient;
use Throwable;

/**
 * Klien MikroTik palsu untuk pengujian tanpa router sungguhan.
 */
final class FakeMikrotikClient implements MikrotikClient
{
    /** @var array<int, array<string, mixed>> */
    public array $calls = [];

    /** @var array<string, array{id: string, name: string, profile: string, disabled: bool, service: string}> */
    public array $users = [];

    /** @var array{name: string, version: string} */
    public array $identity = ['name' => 'Router Uji', 'version' => '7.16'];

    public ?Throwable $exception = null;

    public function identity(): array
    {
        $this->record('identity', []);
        $this->throwIfNeeded();

        return $this->identity;
    }

    public function findUser(string $serviceType, string $username): ?array
    {
        $this->record('findUser', ['service_type' => $serviceType, 'username' => $username]);
        $this->throwIfNeeded();

        return $this->users[$this->key($serviceType, $username)] ?? null;
    }

    public function createUser(
        string $serviceType,
        string $username,
        string $password,
        string $profile,
        bool $disabled = false,
    ): array {
        $this->record('createUser', [
            'service_type' => $serviceType,
            'username' => $username,
            'password' => $password,
            'profile' => $profile,
            'disabled' => $disabled,
        ]);
        $this->throwIfNeeded();

        $user = [
            'id' => '*1',
            'name' => $username,
            'profile' => $profile,
            'disabled' => $disabled,
            'service' => $serviceType,
        ];
        $this->users[$this->key($serviceType, $username)] = $user;

        return $user;
    }

    public function updateUser(string $serviceType, string $id, array $fields): void
    {
        $this->record('updateUser', [
            'service_type' => $serviceType,
            'id' => $id,
            'fields' => $fields,
        ]);
        $this->throwIfNeeded();

        foreach ($this->users as $key => $user) {
            if ($user['id'] !== $id) {
                continue;
            }

            if (array_key_exists('name', $fields)) {
                $user['name'] = (string) $fields['name'];
            }

            if (array_key_exists('profile', $fields)) {
                $user['profile'] = (string) $fields['profile'];
            }

            if (array_key_exists('disabled', $fields)) {
                $user['disabled'] = (bool) $fields['disabled'];
            }

            $this->users[$key] = $user;
        }
    }

    public function removeUser(string $serviceType, string $id): void
    {
        $this->record('removeUser', ['service_type' => $serviceType, 'id' => $id]);
        $this->throwIfNeeded();

        foreach ($this->users as $key => $user) {
            if ($user['id'] === $id) {
                unset($this->users[$key]);
            }
        }
    }

    public function kickActive(string $serviceType, string $username): int
    {
        $this->record('kickActive', ['service_type' => $serviceType, 'username' => $username]);
        $this->throwIfNeeded();

        return 1;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function callsOf(string $method): array
    {
        return array_values(array_filter(
            $this->calls,
            static fn (array $call): bool => $call['method'] === $method,
        ));
    }

    /**
     * @param array<string, mixed> $arguments
     */
    private function record(string $method, array $arguments): void
    {
        $this->calls[] = ['method' => $method] + $arguments;
    }

    private function key(string $serviceType, string $username): string
    {
        return $serviceType . ':' . $username;
    }

    private function throwIfNeeded(): void
    {
        if ($this->exception !== null) {
            throw $this->exception;
        }
    }
}

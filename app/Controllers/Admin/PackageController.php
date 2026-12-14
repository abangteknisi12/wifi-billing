<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Http\HttpException;
use App\Repositories\PackageRepository;
use App\Support\Flash;
use App\Support\Validator;

final class PackageController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();

        $this->render('admin/packages/index', [
            'pageTitle' => 'Paket Internet',
            'packages' => (new PackageRepository($this->pdo))->all(),
        ], 'admin');
    }

    public function create(): void
    {
        $this->requireAdmin();

        $this->render('admin/packages/form', [
            'pageTitle' => 'Tambah Paket',
            'package' => null,
        ], 'admin');
    }

    public function store(): void
    {
        $admin = $this->requireAdmin();
        $data = $this->validatedData('/admin/paket/baru');
        $id = (new PackageRepository($this->pdo))->create($data);

        $this->logActivity('package_created', 'Menambah paket ' . $data['name'], (int) $admin['id']);
        Flash::success('Paket berhasil ditambahkan.');
        $this->redirect('/admin/paket');
    }

    public function edit(string $id): void
    {
        $this->requireAdmin();
        $package = (new PackageRepository($this->pdo))->find((int) $id);

        if ($package === null) {
            throw new HttpException(404, 'Paket tidak ditemukan.');
        }

        $this->render('admin/packages/form', [
            'pageTitle' => 'Edit Paket',
            'package' => $package,
        ], 'admin');
    }

    public function update(string $id): void
    {
        $admin = $this->requireAdmin();
        $repository = new PackageRepository($this->pdo);
        $package = $repository->find((int) $id);

        if ($package === null) {
            throw new HttpException(404, 'Paket tidak ditemukan.');
        }

        $data = $this->validatedData('/admin/paket/' . $package['id'] . '/edit');
        $repository->update((int) $package['id'], $data);

        $this->logActivity('package_updated', 'Memperbarui paket ' . $data['name'], (int) $admin['id']);
        Flash::success('Paket berhasil diperbarui.');
        $this->redirect('/admin/paket');
    }

    public function toggle(string $id): void
    {
        $admin = $this->requireAdmin();
        $repository = new PackageRepository($this->pdo);
        $package = $repository->find((int) $id);

        if ($package === null) {
            throw new HttpException(404, 'Paket tidak ditemukan.');
        }

        $active = (int) $package['is_active'] !== 1;
        $repository->setActive((int) $package['id'], $active);

        $this->logActivity('package_toggled', ($active ? 'Mengaktifkan' : 'Menonaktifkan') . ' paket ' . (string) $package['name'], (int) $admin['id']);
        Flash::success('Paket ' . (string) $package['name'] . ' ' . ($active ? 'diaktifkan' : 'dinonaktifkan') . '.');
        $this->redirect('/admin/paket');
    }

    /**
     * @return array{name: string, speed_mbps: int, price: float, description: ?string, features: ?string, is_active: int, sort_order: int}
     */
    private function validatedData(string $redirect): array
    {
        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('name', 'Nama paket')
            ->max('name', 100, 'Nama paket')
            ->required('speed_mbps', 'Kecepatan')
            ->numeric('speed_mbps', 'Kecepatan')
            ->required('price', 'Harga')
            ->numeric('price', 'Harga')
            ->minValue('price', 0, 'Harga')
            ->max('description', 255, 'Deskripsi')
            ->max('features', 2000, 'Fitur')
            ->numeric('sort_order', 'Urutan');
        $this->validate($validator, $redirect);

        $speed = (int) ($input['speed_mbps'] ?? 0);
        if ($speed < 1 || $speed > 10000) {
            $this->fail($redirect, 'Kecepatan paket harus antara 1 sampai 10.000 Mbps.');
        }

        return [
            'name' => trim((string) $input['name']),
            'speed_mbps' => $speed,
            'price' => (float) $input['price'],
            'description' => trim((string) ($input['description'] ?? '')) ?: null,
            'features' => trim((string) ($input['features'] ?? '')) ?: null,
            'is_active' => isset($input['is_active']) ? 1 : 0,
            'sort_order' => (int) ($input['sort_order'] ?? 0),
        ];
    }
}

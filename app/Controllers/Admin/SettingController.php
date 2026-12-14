<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Services\MidtransClient;
use App\Support\Flash;
use App\Support\Validator;

final class SettingController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();
        $client = new MidtransClient(
            (string) config('midtrans.server_key', ''),
            (string) config('midtrans.client_key', ''),
            (bool) config('midtrans.production', false),
        );

        $this->render('admin/settings/index', [
            'pageTitle' => 'Pengaturan',
            'values' => $this->settings->all(),
            'midtransConfigured' => $client->isConfigured(),
            'midtransProduction' => (bool) config('midtrans.production', false),
        ], 'admin');
    }

    public function update(): void
    {
        $admin = $this->requireAdmin();
        $input = $this->inputAll();
        $validator = new Validator($input);
        $validator
            ->required('company_name', 'Nama perusahaan')
            ->max('company_name', 120, 'Nama perusahaan')
            ->max('company_tagline', 190, 'Tagline')
            ->required('company_phone', 'Telepon')
            ->max('company_phone', 32, 'Telepon')
            ->required('company_email', 'Email perusahaan')
            ->email('company_email')
            ->max('company_email', 190, 'Email perusahaan')
            ->required('company_address', 'Alamat')
            ->max('company_address', 255, 'Alamat')
            ->required('bank_name', 'Nama bank')
            ->max('bank_name', 60, 'Nama bank')
            ->required('bank_account_number', 'Nomor rekening')
            ->max('bank_account_number', 60, 'Nomor rekening')
            ->required('bank_account_name', 'Nama pemilik rekening')
            ->max('bank_account_name', 120, 'Nama pemilik rekening')
            ->required('installation_fee', 'Biaya instalasi')
            ->numeric('installation_fee', 'Biaya instalasi')
            ->minValue('installation_fee', 0, 'Biaya instalasi')
            ->required('installation_due_days', 'Jatuh tempo instalasi')
            ->numeric('installation_due_days', 'Jatuh tempo instalasi')
            ->required('grace_days', 'Masa tenggang')
            ->numeric('grace_days', 'Masa tenggang')
            ->required('invoice_lead_days', 'Batas awal penagihan')
            ->numeric('invoice_lead_days', 'Batas awal penagihan');
        $this->validate($validator, '/admin/pengaturan');

        foreach (['installation_due_days' => 0, 'grace_days' => 0, 'invoice_lead_days' => 0] as $field => $min) {
            $value = (int) $input[$field];
            if ($value < $min || $value > 30) {
                $this->fail('/admin/pengaturan', 'Nilai hari harus antara 0 sampai 30.');
            }
        }

        $midtransEnabled = isset($input['midtrans_enabled']) ? '1' : '0';
        $client = new MidtransClient(
            (string) config('midtrans.server_key', ''),
            (string) config('midtrans.client_key', ''),
            (bool) config('midtrans.production', false),
        );

        if ($midtransEnabled === '1' && !$client->isConfigured()) {
            $this->fail('/admin/pengaturan', 'Isi MIDTRANS_SERVER_KEY dan MIDTRANS_CLIENT_KEY di .env sebelum mengaktifkan pembayaran online.');
        }

        $this->settings->setMany([
            'company_name' => trim((string) $input['company_name']),
            'company_tagline' => trim((string) ($input['company_tagline'] ?? '')),
            'company_phone' => trim((string) $input['company_phone']),
            'company_email' => trim((string) $input['company_email']),
            'company_address' => trim((string) $input['company_address']),
            'bank_name' => trim((string) $input['bank_name']),
            'bank_account_number' => trim((string) $input['bank_account_number']),
            'bank_account_name' => trim((string) $input['bank_account_name']),
            'installation_fee' => (string) max(0, (float) $input['installation_fee']),
            'installation_due_days' => (string) (int) $input['installation_due_days'],
            'grace_days' => (string) (int) $input['grace_days'],
            'invoice_lead_days' => (string) (int) $input['invoice_lead_days'],
            'midtrans_enabled' => $midtransEnabled,
        ]);

        $this->logActivity('settings_updated', 'Memperbarui pengaturan aplikasi', (int) $admin['id']);
        Flash::success('Pengaturan berhasil disimpan.');
        $this->redirect('/admin/pengaturan');
    }
}

<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Services\MidtransClient;
use App\Services\MikrotikConfig;
use App\Services\MikrotikService;
use App\Services\WhatsAppClient;
use App\Services\WhatsAppNotificationService;
use App\Support\Flash;
use App\Support\PaymentAccounts;
use App\Support\Validator;
use RuntimeException;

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
        $mikrotikConfig = MikrotikConfig::fromConfig();
        $values = $this->settings->all();

        $this->render('admin/settings/index', [
            'pageTitle' => 'Pengaturan',
            'values' => $values,
            'accounts' => PaymentAccounts::fromSettings($values),
            'qrUrl' => payment_qr_url($values),
            'midtransConfigured' => $client->isConfigured(),
            'midtransProduction' => (bool) config('midtrans.production', false),
            'mikrotikConfigured' => $mikrotikConfig->isConfigured(),
            'mikrotikSummary' => [
                'mode' => $mikrotikConfig->mode,
                'host' => $mikrotikConfig->host,
                'port' => $mikrotikConfig->effectivePort(),
            ],
            'whatsappConfigured' => WhatsAppClient::fromConfig()->isConfigured(),
            'whatsappUrl' => (string) config('whatsapp.api_url', ''),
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
            ->max('payment_note', 1000, 'Catatan pembayaran')
            ->max('support_website', 190, 'Website bantuan')
            ->max('support_whatsapp', 32, 'WhatsApp bantuan')
            ->max('support_cs', 32, 'Nomor CS')
            ->phone('support_whatsapp', 'WhatsApp bantuan')
            ->phone('support_cs', 'Nomor CS')
            ->required('installation_fee', 'Biaya instalasi')
            ->numeric('installation_fee', 'Biaya instalasi')
            ->minValue('installation_fee', 0, 'Biaya instalasi')
            ->required('installation_due_days', 'Jatuh tempo instalasi')
            ->numeric('installation_due_days', 'Jatuh tempo instalasi')
            ->required('grace_days', 'Masa tenggang')
            ->numeric('grace_days', 'Masa tenggang')
            ->required('invoice_lead_days', 'Batas awal penagihan')
            ->numeric('invoice_lead_days', 'Batas awal penagihan')
            ->max('mikrotik_default_profile', 64, 'Profil default MikroTik')
            ->max('mikrotik_isolir_profile', 64, 'Profil isolir MikroTik');
        $supportWebsite = trim((string) ($input['support_website'] ?? ''));

        if ($supportWebsite !== '' && !preg_match('~^https?://~i', $supportWebsite)) {
            $validator->add('support_website', 'Website bantuan harus diawali http:// atau https://.');
        }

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

        $mikrotikEnabled = isset($input['mikrotik_enabled']) ? '1' : '0';
        $mikrotikConfig = MikrotikConfig::fromConfig();

        if ($mikrotikEnabled === '1' && !$mikrotikConfig->isConfigured()) {
            $this->fail('/admin/pengaturan', 'Isi MIKROTIK_HOST, MIKROTIK_USERNAME, dan MIKROTIK_PASSWORD di .env sebelum mengaktifkan integrasi MikroTik.');
        }

        $whatsappEnabled = isset($input['whatsapp_notify_enabled']) ? '1' : '0';

        if ($whatsappEnabled === '1' && !WhatsAppClient::fromConfig()->isConfigured()) {
            $this->fail('/admin/pengaturan', 'Isi WA_API_URL dan WA_API_KEY di .env sebelum mengaktifkan notifikasi WhatsApp.');
        }

        $suspendMode = (string) ($input['mikrotik_suspend_mode'] ?? 'disable');
        if (!in_array($suspendMode, ['disable', 'profile'], true)) {
            $suspendMode = 'disable';
        }

        $defaultProfile = trim((string) ($input['mikrotik_default_profile'] ?? ''));
        $isolirProfile = trim((string) ($input['mikrotik_isolir_profile'] ?? ''));

        $accounts = $this->paymentAccountsFromInput($input);
        $primaryAccount = PaymentAccounts::primary($accounts);
        $oldQrFile = basename((string) $this->settings->get('payment_qr_file'));
        $newQrFile = null;

        try {
            $newQrFile = $this->storeQrUpload(is_array($_FILES['payment_qr'] ?? null) ? $_FILES['payment_qr'] : []);
        } catch (RuntimeException $exception) {
            $this->fail('/admin/pengaturan', $exception->getMessage(), $input);
        }

        $settings = [
            'company_name' => trim((string) $input['company_name']),
            'company_tagline' => trim((string) ($input['company_tagline'] ?? '')),
            'company_phone' => trim((string) $input['company_phone']),
            'company_email' => trim((string) $input['company_email']),
            'company_address' => trim((string) $input['company_address']),
            'bank_name' => (string) ($primaryAccount['label'] ?? ''),
            'bank_account_number' => (string) ($primaryAccount['number'] ?? ''),
            'bank_account_name' => (string) ($primaryAccount['holder'] ?? ''),
            'payment_accounts' => PaymentAccounts::toJson($accounts),
            'payment_note' => trim((string) ($input['payment_note'] ?? '')),
            'support_website' => $supportWebsite,
            'support_whatsapp' => trim((string) ($input['support_whatsapp'] ?? '')),
            'support_cs' => trim((string) ($input['support_cs'] ?? '')),
            'installation_fee' => (string) max(0, (float) $input['installation_fee']),
            'installation_due_days' => (string) (int) $input['installation_due_days'],
            'grace_days' => (string) (int) $input['grace_days'],
            'invoice_lead_days' => (string) (int) $input['invoice_lead_days'],
            'midtrans_enabled' => $midtransEnabled,
            'whatsapp_notify_enabled' => $whatsappEnabled,
            'mikrotik_enabled' => $mikrotikEnabled,
            'mikrotik_default_profile' => $defaultProfile !== '' ? $defaultProfile : 'default',
            'mikrotik_isolir_profile' => $isolirProfile !== '' ? $isolirProfile : 'isolir',
            'mikrotik_suspend_mode' => $suspendMode,
            'mikrotik_kick_active' => isset($input['mikrotik_kick_active']) ? '1' : '0',
        ];

        if ($newQrFile !== null) {
            $settings['payment_qr_file'] = $newQrFile;
        }

        try {
            $this->settings->setMany($settings);
        } catch (\Throwable $exception) {
            if ($newQrFile !== null) {
                @unlink(dirname(__DIR__, 3) . '/storage/payment/' . $newQrFile);
            }

            throw $exception;
        }

        if ($newQrFile !== null && $oldQrFile !== '' && $oldQrFile !== $newQrFile) {
            @unlink(dirname(__DIR__, 3) . '/storage/payment/' . $oldQrFile);
        }

        $this->logActivity('settings_updated', 'Memperbarui pengaturan aplikasi', (int) $admin['id']);
        Flash::success('Pengaturan berhasil disimpan.');
        $this->redirect('/admin/pengaturan');
    }

    /**
     * @param array<string, mixed> $input
     * @return array<int, array{label: string, number: string, holder: string, type: string}>
     */
    private function paymentAccountsFromInput(array $input): array
    {
        $rows = $input['accounts'] ?? [];

        if (!is_array($rows)) {
            $rows = [];
        }

        $accounts = [];

        foreach ($rows as $row) {
            if (!is_array($row)) {
                continue;
            }

            $label = trim((string) ($row['label'] ?? ''));
            $number = trim((string) ($row['number'] ?? ''));
            $holder = trim((string) ($row['holder'] ?? ''));
            $type = (string) ($row['type'] ?? 'bank');

            if ($label === '' && $number === '' && $holder === '') {
                continue;
            }

            if ($label === '' || $number === '') {
                $this->fail('/admin/pengaturan', 'Nama bank/e-wallet dan nomor rekening wajib diisi.', $input);
            }

            if (mb_strlen($label) > 40) {
                $this->fail('/admin/pengaturan', 'Nama bank/e-wallet maksimal 40 karakter.', $input);
            }

            if (mb_strlen($number) > 40) {
                $this->fail('/admin/pengaturan', 'Nomor rekening maksimal 40 karakter.', $input);
            }

            if (mb_strlen($holder) > 120) {
                $this->fail('/admin/pengaturan', 'Nama pemilik rekening maksimal 120 karakter.', $input);
            }

            if (!preg_match('/^[0-9+\-\s]+$/', $number)) {
                $this->fail('/admin/pengaturan', 'Nomor rekening hanya boleh berisi angka, spasi, tanda hubung, atau +.', $input);
            }

            $accounts[] = [
                'label' => $label,
                'number' => $number,
                'holder' => $holder,
                'type' => in_array($type, PaymentAccounts::TYPES, true) ? $type : 'bank',
            ];
        }

        if ($accounts === []) {
            $this->fail('/admin/pengaturan', 'Minimal satu rekening pembayaran harus diisi.', $input);
        }

        return $accounts;
    }

    /**
     * @param array<string, mixed> $file
     */
    private function storeQrUpload(array $file): ?string
    {
        $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($error === UPLOAD_ERR_NO_FILE) {
            return null;
        }

        if ($error !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Gambar QR gagal diunggah. Silakan coba lagi.');
        }

        $tmp = (string) ($file['tmp_name'] ?? '');
        $size = (int) ($file['size'] ?? 0);
        $maxBytes = (int) config('uploads.max_bytes', 4 * 1024 * 1024);

        if ($tmp === '' || !is_uploaded_file($tmp)) {
            throw new RuntimeException('Berkas gambar QR tidak valid.');
        }

        if ($size <= 0 || $size > $maxBytes) {
            throw new RuntimeException('Ukuran gambar QR maksimal ' . max(1, (int) round($maxBytes / 1048576)) . ' MB.');
        }

        $info = @getimagesize($tmp);

        if ($info === false || !in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Gambar QR harus berformat JPG, PNG, atau WEBP.');
        }

        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $extension = match ($mime) {
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            default => throw new RuntimeException('Format gambar QR tidak didukung.'),
        };

        $directory = dirname(__DIR__, 3) . '/storage/payment';

        if (!is_dir($directory) && !mkdir($directory, 0775, true) && !is_dir($directory)) {
            throw new RuntimeException('Folder penyimpanan QR tidak dapat dibuat.');
        }

        $filename = 'qr-' . bin2hex(random_bytes(8)) . '.' . $extension;

        if (!move_uploaded_file($tmp, $directory . '/' . $filename)) {
            throw new RuntimeException('Gambar QR gagal disimpan.');
        }

        return $filename;
    }

    public function testMikrotik(): void
    {
        $admin = $this->requireAdmin();
        $service = new MikrotikService(
            $this->pdo,
            $this->settings,
            new \App\Repositories\ActivityLogRepository($this->pdo),
        );
        $result = $service->testConnection((int) $admin['id']);

        if ($result['ok']) {
            Flash::success('Koneksi MikroTik berhasil. ' . $result['message']);
        } else {
            Flash::error('Koneksi MikroTik gagal. ' . $result['message']);
        }

        $this->redirect('/admin/pengaturan');
    }

    public function testWhatsapp(): void
    {
        $admin = $this->requireAdmin();

        $input = $this->inputAll();
        $action = (string) ($input['action'] ?? 'status');

        if ($action === 'send') {
            $phone = trim((string) ($input['test_phone'] ?? ''));
            $message = trim((string) ($input['test_message'] ?? ''));
            $validator = new Validator([
                'test_phone' => $phone,
                'test_message' => $message,
            ]);
            $validator
                ->required('test_phone', 'Nomor WhatsApp tes')
                ->max('test_phone', 32, 'Nomor WhatsApp tes')
                ->phone('test_phone', 'Nomor WhatsApp tes')
                ->max('test_message', 500, 'Pesan tes');

            if ($validator->fails()) {
                $this->fail(
                    '/admin/pengaturan',
                    (string) array_values($validator->errors())[0],
                    ['test_phone' => $phone, 'test_message' => $message],
                );
            }

            $result = (new WhatsAppNotificationService($this->pdo, $this->settings))->sendTestMessage($phone, $message);

            if ($result['ok']) {
                Flash::success($result['message']);
            } else {
                Flash::error($result['message']);
            }

            $this->logActivity(
                'whatsapp_test',
                ($result['ok'] ? 'Mengirim' : 'Gagal mengirim') . ' pesan tes WhatsApp ke ' . $phone,
                (int) $admin['id'],
            );
            $this->redirect('/admin/pengaturan');
        }

        try {
            $status = WhatsAppClient::fromConfig()->status();
            $connected = (bool) ($status['connected'] ?? false);
            $user = is_array($status['user'] ?? null) ? $status['user'] : [];
            $name = trim((string) ($user['name'] ?? ''));
            $number = trim((string) ($user['phone'] ?? $user['number'] ?? ''));

            if ($connected) {
                $label = trim($name . ($number !== '' ? ' (' . $number . ')' : ''));
                $message = 'Gateway WhatsApp terhubung' . ($label !== '' ? ' sebagai ' . $label : '') . '.';
                Flash::success($message);
            } else {
                $state = (string) ($status['state'] ?? 'tidak diketahui');
                Flash::warning('Gateway WhatsApp belum terhubung (status: ' . $state . '). Buka sesi QR atau pairing di server.');
            }

            $this->logActivity('whatsapp_test', 'Tes koneksi gateway WhatsApp: ' . ($connected ? 'terhubung' : 'belum terhubung'), (int) $admin['id']);
        } catch (\Throwable $exception) {
            Flash::error('Koneksi ke gateway WhatsApp gagal. ' . $exception->getMessage());
        }

        $this->redirect('/admin/pengaturan');
    }
}

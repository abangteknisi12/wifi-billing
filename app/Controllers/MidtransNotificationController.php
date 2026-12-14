<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Http\Controller;
use App\Services\PaymentService;
use JsonException;
use RuntimeException;

final class MidtransNotificationController extends Controller
{
    public function handle(): void
    {
        $contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);

        if ($contentLength > 65536) {
            $this->json(['status' => 'error', 'message' => 'Payload terlalu besar.'], 413);
            return;
        }

        $raw = file_get_contents('php://input');

        try {
            $payload = json_decode((string) $raw, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException) {
            $this->json(['status' => 'error', 'message' => 'JSON tidak valid.'], 400);
            return;
        }

        if (!is_array($payload)) {
            $this->json(['status' => 'error', 'message' => 'Payload tidak valid.'], 400);
            return;
        }

        try {
            (new PaymentService(
                $this->pdo,
                $this->settings,
                new \App\Repositories\ActivityLogRepository($this->pdo),
            ))->handleMidtransNotification($payload);

            $this->json(['status' => 'ok']);
        } catch (RuntimeException $exception) {
            $status = str_contains(strtolower($exception->getMessage()), 'signature') ? 403 : 400;
            $this->json(['status' => 'error', 'message' => $exception->getMessage()], $status);
        }
    }
}

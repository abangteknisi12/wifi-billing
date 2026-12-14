<?php

declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Http\Controller;
use App\Repositories\ActivityLogRepository;

final class ActivityController extends Controller
{
    public function index(): void
    {
        $this->requireAdmin();

        $this->render('admin/activities/index', [
            'pageTitle' => 'Log Aktivitas',
            'activities' => (new ActivityLogRepository($this->pdo))->paginate($this->page(), 20),
        ], 'admin');
    }
}

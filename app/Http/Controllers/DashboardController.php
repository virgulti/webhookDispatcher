<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Infrastructure\Webhook\Models\DeliveryAttemptModel;
use App\Infrastructure\Webhook\Models\WebhookModel;
use Illuminate\Contracts\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $webhooks = WebhookModel::withCount([
            'deliveryAttempts',
            'deliveryAttempts as success_count' => fn ($query) => $query->where('status', 'success'),
            'deliveryAttempts as failed_count' => fn ($query) => $query->where('status', 'failed'),
            'deliveryAttempts as pending_count' => fn ($query) => $query->whereIn('status', ['pending', 'retrying']),
        ])->orderByDesc('created_at')->get();

        $recentDeliveries = DeliveryAttemptModel::with('webhook')
            ->orderByDesc('created_at')
            ->limit(25)
            ->get();

        return view('dashboard', [
            'webhooks' => $webhooks,
            'recentDeliveries' => $recentDeliveries,
        ]);
    }
}

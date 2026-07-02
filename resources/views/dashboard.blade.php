<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Webhook Dashboard</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-gray-50 text-gray-900 antialiased">
        <div class="max-w-6xl mx-auto px-6 py-10">
            <div class="flex items-center justify-between mb-8">
                <h1 class="text-2xl font-semibold">Webhook Dashboard</h1>
                <a href="{{ route('dashboard') }}" class="text-sm text-blue-600 hover:underline">Refresh</a>
            </div>

            <section class="mb-10">
                <h2 class="text-lg font-medium mb-3">Webhooks ({{ $webhooks->count() }})</h2>
                <div class="overflow-x-auto bg-white rounded-lg shadow-sm border border-gray-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2">Name</th>
                                <th class="px-4 py-2">URL</th>
                                <th class="px-4 py-2">Events</th>
                                <th class="px-4 py-2">Active</th>
                                <th class="px-4 py-2 text-right">Total</th>
                                <th class="px-4 py-2 text-right">Success</th>
                                <th class="px-4 py-2 text-right">Failed</th>
                                <th class="px-4 py-2 text-right">Pending</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($webhooks as $webhook)
                                <tr>
                                    <td class="px-4 py-2 font-medium">{{ $webhook->name }}</td>
                                    <td class="px-4 py-2 text-gray-500 truncate max-w-xs">{{ $webhook->url }}</td>
                                    <td class="px-4 py-2 text-gray-500">{{ implode(', ', $webhook->events ?? []) }}</td>
                                    <td class="px-4 py-2">
                                        @if ($webhook->is_active)
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-green-100 text-green-700">active</span>
                                        @else
                                            <span class="inline-block px-2 py-0.5 rounded-full text-xs bg-gray-200 text-gray-600">inactive</span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-2 text-right">{{ $webhook->delivery_attempts_count }}</td>
                                    <td class="px-4 py-2 text-right text-green-700">{{ $webhook->success_count }}</td>
                                    <td class="px-4 py-2 text-right text-red-700">{{ $webhook->failed_count }}</td>
                                    <td class="px-4 py-2 text-right text-yellow-700">{{ $webhook->pending_count }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="px-4 py-6 text-center text-gray-400">No webhooks registered yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>

            <section>
                <h2 class="text-lg font-medium mb-3">Recent Triggers</h2>
                <div class="overflow-x-auto bg-white rounded-lg shadow-sm border border-gray-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2">Webhook</th>
                                <th class="px-4 py-2">Event</th>
                                <th class="px-4 py-2">Status</th>
                                <th class="px-4 py-2 text-right">HTTP</th>
                                <th class="px-4 py-2 text-right">Attempt</th>
                                <th class="px-4 py-2">When</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse ($recentDeliveries as $delivery)
                                <tr>
                                    <td class="px-4 py-2 font-medium">{{ $delivery->webhook?->name ?? '—' }}</td>
                                    <td class="px-4 py-2 text-gray-500">{{ $delivery->event_type }}</td>
                                    <td class="px-4 py-2">
                                        @php
                                            $color = match ($delivery->status) {
                                                'success' => 'bg-green-100 text-green-700',
                                                'failed' => 'bg-red-100 text-red-700',
                                                'retrying' => 'bg-yellow-100 text-yellow-700',
                                                default => 'bg-gray-200 text-gray-600',
                                            };
                                        @endphp
                                        <span class="inline-block px-2 py-0.5 rounded-full text-xs {{ $color }}">{{ $delivery->status }}</span>
                                    </td>
                                    <td class="px-4 py-2 text-right">{{ $delivery->http_status ?? '—' }}</td>
                                    <td class="px-4 py-2 text-right">{{ $delivery->attempt_number }}</td>
                                    <td class="px-4 py-2 text-gray-500">{{ $delivery->created_at?->diffForHumans() }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-6 text-center text-gray-400">No triggers yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </body>
</html>

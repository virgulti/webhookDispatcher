<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>PHP Webhook Dispatcher</title>
        @vite(['resources/css/app.css'])
    </head>
    <body class="bg-gray-50 text-gray-900 antialiased">
        <div class="max-w-4xl mx-auto px-6 py-10">
            <div class="flex items-center justify-between mb-2">
                <h1 class="text-2xl font-semibold">PHP Webhook Dispatcher</h1>
                <a href="{{ route('dashboard') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700">
                    Open Dashboard →
                </a>
            </div>
            <p class="text-gray-600 mb-10">
                A Laravel service for reliable webhook delivery: async dispatch via queues, exponential-backoff retries, and HMAC-signed requests.
            </p>

            <section class="mb-10">
                <h2 class="text-lg font-medium mb-3">1. Start the queue worker</h2>
                <p class="text-gray-600 mb-3 text-sm">Required for deliveries to actually go out. Run in a separate terminal:</p>
                <pre class="bg-gray-900 text-gray-100 text-sm rounded-lg p-4 overflow-x-auto"><code>php artisan queue:work --queue=webhooks</code></pre>
            </section>

            <section class="mb-10">
                <h2 class="text-lg font-medium mb-3">2. Register a webhook</h2>
                <p class="text-gray-600 mb-3 text-sm">
                    Point it at a URL that echoes requests, e.g. <a href="https://webhook.site" class="text-blue-600 hover:underline" target="_blank" rel="noopener">webhook.site</a>.
                    The <code class="bg-gray-100 px-1 rounded">secret</code> must be at least 16 characters.
                </p>
                <pre class="bg-gray-900 text-gray-100 text-sm rounded-lg p-4 overflow-x-auto"><code>curl -X POST http://php-webhook-dispatcher.test/api/webhooks \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test Webhook",
    "url": "https://webhook.site/your-unique-id",
    "events": ["order.created"],
    "secret": "test-secret-123456"
  }'</code></pre>
                <p class="text-gray-500 text-xs mt-2">Note the returned webhook <code class="bg-gray-100 px-1 rounded">id</code> for the next steps.</p>
            </section>

            <section class="mb-10">
                <h2 class="text-lg font-medium mb-3">3. Trigger an event</h2>
                <pre class="bg-gray-900 text-gray-100 text-sm rounded-lg p-4 overflow-x-auto"><code>curl -X POST http://php-webhook-dispatcher.test/api/webhooks/{id}/trigger \
  -H "Content-Type: application/json" \
  -d '{
    "event_type": "order.created",
    "payload": {
      "order_id": "ORD-123",
      "amount": 99.99,
      "currency": "EUR"
    }
  }'</code></pre>
            </section>

            <section class="mb-10">
                <h2 class="text-lg font-medium mb-3">4. Check the delivery status</h2>
                <pre class="bg-gray-900 text-gray-100 text-sm rounded-lg p-4 overflow-x-auto"><code>curl http://php-webhook-dispatcher.test/api/webhooks/{id}/deliveries</code></pre>
                <p class="text-gray-500 text-xs mt-2">A successful run reports <code class="bg-gray-100 px-1 rounded">"status": "success"</code> and <code class="bg-gray-100 px-1 rounded">"http_status": 200</code>. Inspect the received request (including the HMAC signature headers) on the webhook.site page, or watch it live on the dashboard below.</p>
            </section>

            <section class="mb-10 bg-white rounded-lg shadow-sm border border-gray-200 p-5">
                <h2 class="text-lg font-medium mb-1">Windows / PowerShell?</h2>
                <p class="text-gray-600 text-sm">
                    PowerShell's <code class="bg-gray-100 px-1 rounded">curl</code> alias doesn't understand <code class="bg-gray-100 px-1 rounded">-X</code>/<code class="bg-gray-100 px-1 rounded">-H</code>/<code class="bg-gray-100 px-1 rounded">-d</code>.
                    Use <code class="bg-gray-100 px-1 rounded">curl.exe</code> explicitly or, better, <code class="bg-gray-100 px-1 rounded">Invoke-RestMethod</code> — see the
                    "Windows / PowerShell" section of the project <code class="bg-gray-100 px-1 rounded">README.md</code> for ready-to-paste examples.
                </p>
            </section>

            <section>
                <h2 class="text-lg font-medium mb-3">API reference</h2>
                <div class="overflow-x-auto bg-white rounded-lg shadow-sm border border-gray-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-gray-100 text-left text-gray-600">
                            <tr>
                                <th class="px-4 py-2">Method</th>
                                <th class="px-4 py-2">Path</th>
                                <th class="px-4 py-2">Description</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            <tr><td class="px-4 py-2 font-mono text-xs">POST</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks</td><td class="px-4 py-2 text-gray-500">Create a new webhook subscription</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">GET</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks</td><td class="px-4 py-2 text-gray-500">List all configured webhooks</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">GET</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks/{id}</td><td class="px-4 py-2 text-gray-500">Get details of a specific webhook</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">PUT</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks/{id}</td><td class="px-4 py-2 text-gray-500">Update an existing webhook</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">DELETE</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks/{id}</td><td class="px-4 py-2 text-gray-500">Delete a webhook subscription</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">POST</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks/{id}/trigger</td><td class="px-4 py-2 text-gray-500">Trigger a manual event for a webhook</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">GET</td><td class="px-4 py-2 font-mono text-xs">/api/webhooks/{id}/deliveries</td><td class="px-4 py-2 text-gray-500">List delivery attempts for a webhook</td></tr>
                            <tr><td class="px-4 py-2 font-mono text-xs">POST</td><td class="px-4 py-2 font-mono text-xs">/api/deliveries/{id}/retry</td><td class="px-4 py-2 text-gray-500">Manually retry a failed delivery attempt</td></tr>
                        </tbody>
                    </table>
                </div>
                <p class="text-gray-500 text-xs mt-2">Full OpenAPI 3.1 spec: <code class="bg-gray-100 px-1 rounded">docs/openapi.yaml</code></p>
            </section>
        </div>
    </body>
</html>

<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api;

use App\Application\Webhook\Commands\CreateWebhookCommand;
use App\Application\Webhook\Commands\TriggerWebhookCommand;
use App\Application\Webhook\Commands\UpdateWebhookCommand;
use App\Application\Webhook\Handlers\CreateWebhookHandler;
use App\Application\Webhook\Handlers\TriggerWebhookHandler;
use App\Application\Webhook\Handlers\UpdateWebhookHandler;
use App\Domain\Webhook\Repositories\WebhookRepositoryInterface;
use App\Http\Requests\CreateWebhookRequest;
use App\Http\Requests\TriggerWebhookRequest;
use App\Http\Requests\UpdateWebhookRequest;
use App\Http\Resources\WebhookResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Routing\Controller;

class WebhookController extends Controller
{
    public function __construct(
        private readonly WebhookRepositoryInterface $repository,
        private readonly CreateWebhookHandler       $createHandler,
        private readonly TriggerWebhookHandler      $triggerHandler,
        private readonly UpdateWebhookHandler       $updateHandler,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        $webhooks = $this->repository->findAll();
        return WebhookResource::collection($webhooks);
    }

    public function store(CreateWebhookRequest $request): JsonResponse
    {
        $command = new CreateWebhookCommand(
            name:   $request->validated('name'),
            url:    $request->validated('url'),
            events: $request->validated('events'),
            secret: $request->validated('secret'),
        );

        $webhook = $this->createHandler->handle($command);

        return response()->json(
            data:   ['data' => new WebhookResource($webhook)],
            status: 201,
        );
    }

    public function show(string $id): WebhookResource
    {
        $webhook = $this->repository->findByIdOrFail($id);
        return new WebhookResource($webhook);
    }

    public function update(UpdateWebhookRequest $request, string $id): WebhookResource
    {
        $command = new UpdateWebhookCommand(
            webhookId: $id,
            name:      $request->validated('name'),
            url:       $request->validated('url'),
            events:    $request->validated('events'),
            isActive:  $request->validated('is_active'),
        );

        $webhook = $this->updateHandler->handle($command);

        return new WebhookResource($webhook);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->repository->delete($id);
        return response()->json(status: 204);
    }

    public function trigger(TriggerWebhookRequest $request, string $id): JsonResponse
    {
        $command = new TriggerWebhookCommand(
            webhookId: $id,
            eventType: $request->validated('event_type'),
            payload:   $request->validated('payload'),
        );

        $attempt = $this->triggerHandler->handle($command);

        return response()->json([
            'message'    => 'Webhook delivery queued.',
            'attempt_id' => $attempt->id,
        ]);
    }
}

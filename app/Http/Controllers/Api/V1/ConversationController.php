<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\WhatsApp\SendWhatsAppMessageAction;
use App\Http\Resources\ConversationResource;
use App\Http\Resources\MessageResource;
use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ConversationController
{
    public function index(Request $request): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('inbox.view'), 403);

        $query = Conversation::query()->with('contact');

        if ($status = (string) $request->query('status')) {
            $query->where('status', $status);
        }

        return ConversationResource::collection($query->orderByDesc('last_message_at')->paginate(25));
    }

    public function show(Request $request, Conversation $conversation): ConversationResource
    {
        abort_unless($request->user()?->can('inbox.view'), 403);

        return new ConversationResource($conversation->load(['contact', 'messages' => fn ($q) => $q->latest('id')->limit(50)]));
    }

    public function messages(Request $request, Conversation $conversation): AnonymousResourceCollection
    {
        abort_unless($request->user()?->can('inbox.view'), 403);

        return MessageResource::collection($conversation->messages()->latest('id')->paginate(50));
    }

    public function storeMessage(Request $request, Conversation $conversation, SendWhatsAppMessageAction $action): JsonResponse
    {
        abort_unless($request->user()?->can('inbox.reply'), 403);

        $data = $request->validate([
            'body' => ['nullable', 'string', 'max:4096'],
            'template_name' => ['nullable', 'string', 'max:120'],
            'language' => ['nullable', 'string', 'max:10'],
            'components' => ['nullable', 'array'],
        ]);

        $message = $action->execute($conversation, $request->user(), (string) ($data['body'] ?? ''), [
            'template_name' => $data['template_name'] ?? null,
            'language' => $data['language'] ?? 'ar',
            'components' => $data['components'] ?? [],
        ]);

        return (new MessageResource($message))->response()->setStatusCode(201);
    }
}

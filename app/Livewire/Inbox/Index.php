<?php

namespace App\Livewire\Inbox;

use App\Actions\WhatsApp\SendWhatsAppMessageAction;
use App\Enums\ConversationStatus;
use App\Models\Conversation;
use App\Models\Order;
use App\Models\User;
use App\Services\WhatsApp\MessagingWindowService;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Index extends Component
{
    use AuthorizesRequests;

    public ?int $selectedId = null;

    public string $search = '';

    public string $statusFilter = '';

    public string $assigneeFilter = '';

    public string $reply = '';

    public string $templateName = '';

    public string $templateLanguage = 'ar';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('inbox.view'), 403);

        if ($conversationId = request()->integer('conversation')) {
            $this->selectedId = $conversationId;
            $this->markRead();
        }
    }

    public function selectConversation(int $id): void
    {
        $conversation = Conversation::query()->findOrFail($id);

        $this->selectedId = $conversation->id;
        $this->reply = '';
        $this->templateName = '';
        $this->markRead();
    }

    public function markRead(): void
    {
        if (! $this->selectedId) {
            return;
        }

        Conversation::query()
            ->whereKey($this->selectedId)
            ->where('unread_count', '>', 0)
            ->update(['unread_count' => 0]);
    }

    public function sendReply(SendWhatsAppMessageAction $action): void
    {
        $conversation = $this->conversation();
        abort_unless(auth()->user()?->can('inbox.reply'), 403);

        try {
            $action->execute($conversation, auth()->user(), $this->reply);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->addError('reply', $messages[0]);
            }

            return;
        }

        $this->reply = '';
        $this->dispatch('toast', message: __('crm.inbox.sent'));
    }

    public function sendTemplate(SendWhatsAppMessageAction $action): void
    {
        $conversation = $this->conversation();
        abort_unless(auth()->user()?->can('inbox.reply'), 403);

        $this->validate([
            'templateName' => ['required', 'string', 'max:120'],
            'templateLanguage' => ['required', 'string', 'max:10'],
        ]);

        try {
            $action->execute($conversation, auth()->user(), '', [
                'template_name' => $this->templateName,
                'language' => $this->templateLanguage,
            ]);
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $messages) {
                $this->addError('templateName', $messages[0]);
            }

            return;
        }

        $this->templateName = '';
        $this->dispatch('toast', message: __('crm.inbox.template_queued'));
    }

    public function assign(int $userId): void
    {
        abort_unless(auth()->user()?->can('inbox.assign'), 403);

        $conversation = $this->conversation();

        $conversation->forceFill([
            'assigned_to' => $userId > 0 ? User::query()->findOrFail($userId)->id : null,
        ])->save();

        $this->dispatch('toast', message: __('crm.inbox.assigned'));
    }

    public function close(): void
    {
        abort_unless(auth()->user()?->can('inbox.close'), 403);

        $this->conversation()->forceFill(['status' => ConversationStatus::Closed])->save();

        $this->dispatch('toast', message: __('crm.inbox.closed'));
    }

    public function reopen(): void
    {
        abort_unless(auth()->user()?->can('inbox.close'), 403);

        $this->conversation()->forceFill(['status' => ConversationStatus::Open])->save();
    }

    protected function conversation(): Conversation
    {
        if (! $this->selectedId) {
            abort(404);
        }

        return Conversation::query()->findOrFail($this->selectedId);
    }

    public function render()
    {
        $conversations = Conversation::query()
            ->with(['contact', 'assignee', 'latestMessage'])
            ->when($this->search !== '', function ($query) {
                $term = '%'.$this->search.'%';
                $query->whereHas('contact', fn ($q) => $q->where('first_name', 'like', $term)
                    ->orWhere('last_name', 'like', $term)
                    ->orWhere('phone', 'like', $term)
                    ->orWhere('whatsapp', 'like', $term));
            })
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->assigneeFilter !== '', fn ($q) => $q->where('assigned_to', (int) $this->assigneeFilter))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(60)
            ->get();

        $selected = $this->selectedId
            ? Conversation::query()->with(['contact', 'assignee', 'channel'])->find($this->selectedId)
            : null;

        $messages = $selected
            ? $selected->messages()->with('sender')->orderBy('id')->get()
            : collect();

        $window = app(MessagingWindowService::class);

        return view('livewire.inbox.index', [
            'conversations' => $conversations,
            'selected' => $selected,
            'messages' => $messages,
            'agents' => User::query()->orderBy('name')->get(['id', 'name']),
            'canReply' => $selected ? $window->canSendFreeformReply($selected) : false,
            'windowExpiresAt' => $selected ? $window->windowExpiresAt($selected) : null,
            'contactOrders' => $selected?->contact
                ? Order::query()->where('contact_id', $selected->contact_id)->latest('id')->limit(5)->get()
                : collect(),
        ])->title(__('crm.inbox.title'));
    }
}

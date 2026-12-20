<div>
    <x-page-header :title="__('crm.inbox.title')" :subtitle="__('crm.inbox.subtitle')" />

    <div class="filter-bar mb-4 grid grid-cols-1 gap-3 md:grid-cols-3">
        <input type="search" wire:model.live.debounce.300ms="search" class="input md:col-span-1" placeholder="{{ __('crm.inbox.search_placeholder') }}">
        <select wire:model.live="statusFilter" class="input">
            <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
            <option value="open">{{ __('crm.inbox.statuses.open') }}</option>
            <option value="pending">{{ __('crm.inbox.statuses.pending') }}</option>
            <option value="closed">{{ __('crm.inbox.statuses.closed') }}</option>
        </select>
        <select wire:model.live="assigneeFilter" class="input">
            <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.owner') }}</option>
            @foreach ($agents as $agent)
                <option value="{{ $agent->id }}">{{ $agent->name }}</option>
            @endforeach
        </select>
    </div>

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-12">
        {{-- Conversation list --}}
        <div class="card overflow-hidden xl:col-span-3">
            <div class="card-header">
                <h2 class="card-title">{{ __('crm.inbox.conversations') }}</h2>
                <span class="badge-slate">{{ $conversations->count() }}</span>
            </div>
            <div class="max-h-[620px] divide-y divide-slate-100 overflow-y-auto">
                @forelse ($conversations as $conversation)
                    <button
                        type="button"
                        wire:key="conv-{{ $conversation->id }}"
                        wire:click="selectConversation({{ $conversation->id }})"
                        @class([
                            'block w-full px-4 py-3 text-start transition hover:bg-slate-50',
                            'bg-indigo-50/70' => $selected?->id === $conversation->id,
                        ])
                    >
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <p class="truncate text-sm font-semibold text-slate-800">{{ $conversation->displayName() }}</p>
                                <p class="mt-1 truncate text-xs text-slate-500">{{ $conversation->latestMessage?->body ?? '—' }}</p>
                            </div>
                            @if ($conversation->unread_count > 0)
                                <span class="badge-indigo">{{ $conversation->unread_count }}</span>
                            @endif
                        </div>
                        <div class="mt-2 flex items-center justify-between text-[11px] text-slate-400">
                            <span>{{ $conversation->assignee?->name ?? __('crm.inbox.unassigned') }}</span>
                            <span>{{ $conversation->last_message_at?->diffForHumans() }}</span>
                        </div>
                    </button>
                @empty
                    <x-empty :message="__('crm.inbox.no_conversations')" icon="phone" />
                @endforelse
            </div>
        </div>

        {{-- Thread --}}
        <div class="card flex flex-col overflow-hidden xl:col-span-6">
            @if ($selected)
                <div class="card-header">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold text-slate-800">{{ $selected->displayName() }}</p>
                        <p class="text-xs text-slate-500" dir="ltr">{{ $selected->contact?->whatsapp ?? $selected->contact?->phone }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge-{{ $selected->status->color() }}">{{ $selected->status->label() }}</span>
                        @can('inbox.assign')
                            <select class="input !w-auto !py-1 text-xs" wire:change="assign($event.target.value)">
                                <option value="0">{{ __('crm.inbox.unassigned') }}</option>
                                @foreach ($agents as $agent)
                                    <option value="{{ $agent->id }}" @selected($selected->assigned_to === $agent->id)>{{ $agent->name }}</option>
                                @endforeach
                            </select>
                        @endcan
                        @can('inbox.close')
                            @if ($selected->status->value === 'closed')
                                <button type="button" wire:click="reopen" class="btn-ghost btn-sm">{{ __('crm.inbox.reopen') }}</button>
                            @else
                                <button type="button" wire:click="close" class="btn-ghost btn-sm">{{ __('crm.inbox.close') }}</button>
                            @endif
                        @endcan
                        @can('orders.create')
                            <a href="{{ route('orders.create', ['conversation' => $selected->id]) }}" class="btn-secondary btn-sm">
                                <x-icon name="box" class="h-4 w-4" /> {{ __('crm.orders.new_from_chat') }}
                            </a>
                        @endcan
                    </div>
                </div>

                <div class="flex-1 space-y-3 overflow-y-auto bg-slate-50/60 p-4" style="max-height: 460px" wire:poll.15s>
                    @forelse ($messages as $message)
                        <div wire:key="msg-{{ $message->id }}" @class([
                            'flex',
                            $message->isInbound() ? 'justify-start' : 'justify-end',
                        ])>
                            <div @class([
                                'max-w-[80%] rounded-2xl px-4 py-2 text-sm shadow-sm',
                                $message->isInbound() ? 'bg-white text-slate-800' : 'bg-indigo-600 text-white',
                            ])>
                                <p class="whitespace-pre-line">{{ $message->body }}</p>
                                <div @class([
                                    'mt-1 flex items-center gap-1 text-[10px]',
                                    $message->isInbound() ? 'text-slate-400' : 'text-indigo-100',
                                ])>
                                    <span>{{ $message->created_at?->format('Y-m-d H:i') }}</span>
                                    @unless ($message->isInbound())
                                        <span>· {{ $message->status->label() }}</span>
                                    @endunless
                                    @if ($message->isTemplate())
                                        <span>· {{ __('crm.inbox.template') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @empty
                        <p class="py-8 text-center text-sm text-slate-400">{{ __('crm.inbox.no_messages') }}</p>
                    @endforelse
                </div>

                @can('inbox.reply')
                    <div class="border-t border-slate-100 p-4">
                        @if ($canReply)
                            <form wire:submit="sendReply" class="flex items-end gap-2">
                                <textarea wire:model="reply" rows="2" class="input flex-1" placeholder="{{ __('crm.inbox.reply_placeholder') }}"></textarea>
                                <button type="submit" class="btn-primary">{{ __('crm.inbox.send') }}</button>
                            </form>
                            @error('reply') <p class="error-text">{{ $message }}</p> @enderror
                            <p class="hint">{{ __('crm.inbox.window_open_until', ['time' => $windowExpiresAt?->format('Y-m-d H:i')]) }}</p>
                        @else
                            <div class="rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                                <p>{{ __('crm.inbox.messaging_window_closed') }}</p>
                                @if ($windowExpiresAt)
                                    <p class="mt-1 text-xs">{{ __('crm.inbox.window_closed_at', ['time' => $windowExpiresAt->format('Y-m-d H:i')]) }}</p>
                                @endif
                                <div class="mt-3 flex flex-wrap items-end gap-2">
                                    <div class="flex-1">
                                        <input type="text" wire:model="templateName" class="input" placeholder="{{ __('crm.inbox.template_name') }}" dir="ltr">
                                    </div>
                                    <div class="w-24">
                                        <input type="text" wire:model="templateLanguage" class="input" placeholder="ar" dir="ltr">
                                    </div>
                                    <button type="button" wire:click="sendTemplate" class="btn-primary btn-sm">{{ __('crm.inbox.send_template') }}</button>
                                </div>
                                @error('templateName') <p class="error-text">{{ $message }}</p> @enderror
                                <p class="mt-2 text-xs text-amber-700">{{ __('crm.inbox.template_hint') }}</p>
                            </div>
                        @endif
                    </div>
                @endcan
            @else
                <div class="flex h-full min-h-[320px] items-center justify-center p-8 text-sm text-slate-400">
                    {{ __('crm.inbox.select_conversation') }}
                </div>
            @endif
        </div>

        {{-- Contact card --}}
        <div class="card xl:col-span-3">
            @if ($selected?->contact)
                <div class="card-header"><h2 class="card-title">{{ __('crm.inbox.crm_sidebar') }}</h2></div>
                <div class="card-body space-y-4 text-sm">
                    <div>
                        <p class="text-xs text-slate-500">{{ __('crm.common.name') }}</p>
                        <a href="{{ route('contacts.show', $selected->contact) }}" class="font-semibold text-indigo-600 hover:underline">
                            {{ $selected->contact->fullName() }}
                        </a>
                        <p class="text-xs text-slate-500" dir="ltr">{{ $selected->contact->whatsapp ?? $selected->contact->phone }}</p>
                        @if ($selected->contact->email)
                            <p class="text-xs text-slate-500" dir="ltr">{{ $selected->contact->email }}</p>
                        @endif
                    </div>

                    <div>
                        <p class="mb-2 text-xs text-slate-500">{{ __('crm.inbox.channel') }}</p>
                        <p class="text-slate-700">{{ $selected->channel?->display_phone ?? '-' }}</p>
                    </div>

                    <div>
                        <p class="mb-2 text-xs text-slate-500">{{ __('crm.orders.title') }}</p>
                        @forelse ($contactOrders as $order)
                            <a href="{{ route('orders.show', $order) }}" class="mb-2 flex items-center justify-between rounded-lg border border-slate-200 px-2 py-1.5 text-xs hover:bg-slate-50">
                                <span class="font-medium">{{ $order->number }}</span>
                                <span class="badge-{{ $order->status->color() }}">{{ $order->status->label() }}</span>
                            </a>
                        @empty
                            <p class="text-xs text-slate-400">{{ __('crm.orders.none_for_contact') }}</p>
                        @endforelse
                    </div>
                </div>
            @else
                <div class="flex h-full min-h-[220px] items-center justify-center p-6 text-sm text-slate-400">
                    {{ __('crm.inbox.crm_empty') }}
                </div>
            @endif
        </div>
    </div>
</div>

<div>
    <x-page-header :title="__('crm.settings.audit')" />

    <div class="card mb-4">
        <div class="card-body filter-bar grid grid-cols-1 gap-3 md:grid-cols-6">
            <select wire:model.live="event" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.type') }}</option>
                <option value="created">{{ __('crm.audit_events.created') }}</option>
                <option value="updated">{{ __('crm.audit_events.updated') }}</option>
                <option value="deleted">{{ __('crm.audit_events.deleted') }}</option>
            </select>
            <select wire:model.live="entityType" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.settings.entity') }}</option>
                @foreach ($types as $type)
                    <option value="{{ $type }}">{{ audit_label($type) }}</option>
                @endforeach
            </select>
            <select wire:model.live="user" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.nav.users') }}</option>
                @foreach ($users as $userOption)
                    <option value="{{ $userOption->id }}">{{ $userOption->name }}</option>
                @endforeach
            </select>
            <input type="date" wire:model.live="from" class="input" dir="ltr">
            <input type="date" wire:model.live="to" class="input" dir="ltr">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
        </div>
    </div>

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.common.date') }}</th>
                        <th>{{ __('crm.common.type') }}</th>
                        <th>{{ __('crm.common.name') }}</th>
                        <th>{{ __('crm.common.owner') }}</th>
                        <th>{{ __('crm.common.details') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr wire:key="audit-{{ $log->id }}">
                            <td class="whitespace-nowrap text-xs text-slate-500">{{ $log->created_at->format('Y-m-d H:i') }}</td>
                            <td>
                                <span class="badge-{{ ['created' => 'emerald', 'updated' => 'amber', 'deleted' => 'rose'][$log->event] ?? 'slate' }}">
                                    {{ $log->eventLabel() }}
                                </span>
                            </td>
                            <td>{{ audit_label($log->auditable_type) }} #{{ $log->auditable_id }}</td>
                            <td class="text-sm">{{ $log->user_name }}</td>
                            <td>
                                <button type="button" wire:click="toggle({{ $log->id }})" class="text-xs font-semibold text-indigo-600 hover:underline">
                                    {{ $log->changed_fields ? implode(', ', $log->changed_fields) : __('crm.common.view') }}
                                </button>
                                @if ($expanded === $log->id)
                                    <div class="mt-2 rounded-lg bg-slate-50 p-2 text-xs">
                                        <p class="font-semibold text-slate-600">{{ __('crm.common.from') }}:</p>
                                        <pre class="whitespace-pre-wrap break-all text-[11px] text-slate-600" dir="ltr">{{ json_encode($log->old_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                        <p class="mt-1 font-semibold text-slate-600">{{ __('crm.common.to') }}:</p>
                                        <pre class="whitespace-pre-wrap break-all text-[11px] text-slate-600" dir="ltr">{{ json_encode($log->new_values, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) }}</pre>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><x-empty :message="__('crm.common.no_results')" icon="audit" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $logs->links() }}</div>
    </div>
</div>

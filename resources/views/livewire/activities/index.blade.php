<div>
    <x-page-header :title="__('crm.activities.title')">
        <button type="button" wire:click="create" class="btn-primary"><x-icon name="plus" class="h-4 w-4" /> {{ __('crm.activities.new') }}</button>
    </x-page-header>

    <div class="card mb-4">
        <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-4">
            <input type="text" wire:model.live.debounce.300ms="search" class="input" placeholder="{{ __('crm.common.search') }}">
            <select wire:model.live="typeFilter" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.activities.type') }}</option>
                @foreach (\App\Models\Activity::TYPES as $type)
                    <option value="{{ $type }}">{{ __('crm.activity_types.'.$type) }}</option>
                @endforeach
            </select>
            <select wire:model.live="statusFilter" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.status') }}</option>
                @foreach (\App\Models\Activity::STATUSES as $status)
                    <option value="{{ $status }}">{{ __('crm.activity_status.'.$status) }}</option>
                @endforeach
            </select>
            <select wire:model.live="ownerFilter" class="input">
                <option value="">{{ __('crm.common.all') }} — {{ __('crm.common.owner') }}</option>
                @foreach ($users as $user)
                    <option value="{{ $user->id }}">{{ $user->name }}</option>
                @endforeach
            </select>
        </div>
    </div>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-header"><h2 class="card-title">{{ $editingId ? __('crm.activities.edit') : __('crm.activities.new') }}</h2></div>
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-3">
                <div class="md:col-span-2">
                    <x-field :label="__('crm.activities.subject')" required :error="$errors->first('subject')">
                        <input type="text" wire:model="subject" class="input">
                    </x-field>
                </div>
                <x-field :label="__('crm.activities.type')">
                    <select wire:model="type" class="input">
                        @foreach (\App\Models\Activity::TYPES as $type)
                            <option value="{{ $type }}">{{ __('crm.activity_types.'.$type) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.due_date')">
                    <input type="datetime-local" wire:model="due_at" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.common.priority')">
                    <select wire:model="priority" class="input">
                        @foreach (\App\Models\Activity::PRIORITIES as $priority)
                            <option value="{{ $priority }}">{{ __('crm.activity_priorities.'.$priority) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.status')">
                    <select wire:model="status" class="input">
                        @foreach (\App\Models\Activity::STATUSES as $status)
                            <option value="{{ $status }}">{{ __('crm.activity_status.'.$status) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.owner')">
                    <select wire:model="owner_id" class="input">
                        @foreach ($users as $user)
                            <option value="{{ $user->id }}">{{ $user->name }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.activities.reminder')" :hint="__('crm.activities.minutes_before')">
                    <input type="number" wire:model="remind_minutes_before" class="input" min="0" dir="ltr">
                </x-field>
                <x-field :label="__('crm.activities.related_to')">
                    <select wire:model.live="relatedType" class="input">
                        <option value="">{{ __('crm.common.none') }}</option>
                        <option value="contact">{{ __('crm.entities.contact') }}</option>
                        <option value="company">{{ __('crm.entities.company') }}</option>
                        <option value="deal">{{ __('crm.entities.deal') }}</option>
                        <option value="lead">{{ __('crm.entities.lead') }}</option>
                    </select>
                </x-field>
                @if ($relatedType)
                    <x-field :label="__('crm.common.select')">
                        <select wire:model="relatedId" class="input">
                            <option value="">{{ __('crm.common.select') }}</option>
                            @foreach ($relatedOptions as $id => $label)
                                <option value="{{ $id }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </x-field>
                @endif
                <div class="md:col-span-3">
                    <x-field :label="__('crm.common.notes')">
                        <textarea wire:model="description" rows="2" class="input"></textarea>
                    </x-field>
                </div>
                <div class="flex gap-2 md:col-span-3">
                    <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table">
                <thead>
                    <tr>
                        <th>{{ __('crm.activities.subject') }}</th>
                        <th>{{ __('crm.activities.type') }}</th>
                        <th>{{ __('crm.common.due_date') }}</th>
                        <th>{{ __('crm.common.owner') }}</th>
                        <th>{{ __('crm.common.status') }}</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($activities as $activity)
                        <tr wire:key="activity-{{ $activity->id }}">
                            <td>
                                <p class="font-medium text-slate-800">{{ $activity->subject }}</p>
                                @if ($activity->activityable)
                                    <p class="text-[11px] text-slate-500">{{ audit_label($activity->activityable_type) }} · {{ $activity->activityable->display_name ?? '' }}</p>
                                @endif
                            </td>
                            <td><span class="badge-slate">{{ $activity->typeLabel() }}</span></td>
                            <td class="{{ $activity->isOverdue() ? 'text-rose-600 font-semibold' : '' }}">
                                {{ $activity->due_at?->format('Y-m-d H:i') ?? '-' }}
                            </td>
                            <td>{{ $activity->owner?->name ?? '-' }}</td>
                            <td>
                                <span class="badge-{{ $activity->status === 'completed' ? 'emerald' : ($activity->isOverdue() ? 'rose' : 'amber') }}">
                                    {{ __('crm.activity_status.'.$activity->status) }}
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="flex justify-end gap-1">
                                    @if ($activity->status !== 'completed')
                                        <button type="button" wire:click="complete({{ $activity->id }})" class="btn-ghost btn-sm">{{ __('crm.activities.mark_complete') }}</button>
                                    @endif
                                    <button type="button" wire:click="edit({{ $activity->id }})" class="btn-ghost btn-sm">{{ __('crm.common.edit') }}</button>
                                    <button type="button" wire:click="delete({{ $activity->id }})" wire:confirm="{{ __('crm.common.confirm_delete') }}" class="btn-ghost btn-sm text-rose-600">{{ __('crm.common.delete') }}</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><x-empty :message="__('crm.activities.empty')" icon="check" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="border-t border-slate-100 px-4 py-3">{{ $activities->links() }}</div>
    </div>
</div>

<div>
    <x-page-header :title="__('crm.activities.my_day')" :subtitle="now()->translatedFormat('l, d F Y')">
        <button type="button" wire:click="$toggle('showForm')" class="btn-primary">
            <x-icon name="plus" class="h-4 w-4" /> {{ __('crm.activities.new') }}
        </button>
    </x-page-header>

    @if ($showForm)
        <div class="card mb-4">
            <div class="card-body grid grid-cols-1 gap-3 md:grid-cols-2">
                <x-field :label="__('crm.activities.subject')" required :error="$errors->first('subject')">
                    <input type="text" wire:model="subject" class="input" placeholder="{{ __('crm.activities.subject') }}">
                </x-field>
                <x-field :label="__('crm.common.due_date')" :error="$errors->first('due_at')">
                    <input type="datetime-local" wire:model="due_at" class="input" dir="ltr">
                </x-field>
                <x-field :label="__('crm.activities.type')">
                    <select wire:model="type" class="input">
                        @foreach (\App\Models\Activity::TYPES as $type)
                            <option value="{{ $type }}">{{ __('crm.activity_types.'.$type) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <x-field :label="__('crm.common.priority')">
                    <select wire:model="priority" class="input">
                        @foreach (\App\Models\Activity::PRIORITIES as $priority)
                            <option value="{{ $priority }}">{{ __('crm.activity_priorities.'.$priority) }}</option>
                        @endforeach
                    </select>
                </x-field>
                <div class="md:col-span-2">
                    <x-field :label="__('crm.common.notes')">
                        <textarea wire:model="description" rows="2" class="input"></textarea>
                    </x-field>
                </div>
                <div class="flex gap-2 md:col-span-2">
                    <button type="button" wire:click="save" class="btn-primary">{{ __('crm.common.save') }}</button>
                    <button type="button" wire:click="$set('showForm', false)" class="btn-secondary">{{ __('crm.common.cancel') }}</button>
                </div>
            </div>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
        @foreach ([
            ['title' => __('crm.activities.overdue'), 'items' => $overdue, 'tone' => 'rose'],
            ['title' => __('crm.activities.today_tasks'), 'items' => $today, 'tone' => 'indigo'],
            ['title' => __('crm.activities.upcoming'), 'items' => $upcoming, 'tone' => 'slate'],
            ['title' => __('crm.activities.completed'), 'items' => $completed, 'tone' => 'emerald'],
        ] as $section)
            <div class="card">
                <div class="card-header">
                    <h2 class="card-title flex items-center gap-2">
                        <span class="badge-{{ $section['tone'] }}">{{ $section['items']->count() }}</span>
                        {{ $section['title'] }}
                    </h2>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($section['items'] as $activity)
                        <div class="flex items-start justify-between gap-3 px-5 py-3">
                            <div class="min-w-0">
                                <p class="text-sm font-medium {{ $activity->status === 'completed' ? 'text-slate-400 line-through' : 'text-slate-800' }}">
                                    {{ $activity->subject }}
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500">
                                    {{ $activity->typeLabel() }} ·
                                    {{ $activity->due_at ? $activity->due_at->translatedFormat('d M H:i') : __('crm.activities.no_due') }}
                                    @if ($activity->activityable)
                                        · {{ class_basename($activity->activityable_type) }}: {{ $activity->activityable->display_name ?? '' }}
                                    @endif
                                </p>
                            </div>
                            <div class="shrink-0">
                                @if ($activity->status === 'completed')
                                    <button type="button" wire:click="reopen({{ $activity->id }})" class="btn-ghost btn-sm">{{ __('crm.activities.reopen') }}</button>
                                @else
                                    <button type="button" wire:click="complete({{ $activity->id }})" class="btn-secondary btn-sm">{{ __('crm.activities.mark_complete') }}</button>
                                @endif
                            </div>
                        </div>
                    @empty
                        <x-empty :message="__('crm.activities.empty')" icon="check" />
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</div>

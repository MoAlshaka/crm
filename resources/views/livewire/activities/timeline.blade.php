<div class="card">
    <div class="card-header">
        <h2 class="card-title">{{ __('crm.activities.timeline') }}</h2>
    </div>
    <div class="card-body">
        <div class="mb-4 flex gap-2">
            <input type="text" wire:model="note" class="input" placeholder="{{ __('crm.activities.quick_note') }}">
            <button type="button" wire:click="addNote" class="btn-primary shrink-0">{{ __('crm.activities.add_note') }}</button>
        </div>
        @error('note') <p class="error-text mb-2">{{ $message }}</p> @enderror

        <ol class="relative space-y-4 border-s border-slate-200 ps-4">
            @foreach ($activities as $activity)
                <li class="relative">
                    <span class="absolute -start-[21px] top-1 h-3 w-3 rounded-full border-2 border-white {{ $activity->type === 'note' ? 'bg-slate-400' : 'bg-indigo-500' }}"></span>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge-slate">{{ $activity->typeLabel() }}</span>
                        <span class="text-xs text-slate-400">{{ $activity->created_at->diffForHumans() }} · {{ $activity->owner?->name }}</span>
                    </div>
                    <p class="mt-1 text-sm text-slate-800">{{ $activity->subject }}</p>
                    @if ($activity->description && $activity->description !== $activity->subject)
                        <p class="text-xs text-slate-500">{{ $activity->description }}</p>
                    @endif
                </li>
            @endforeach

            @foreach ($audits as $audit)
                <li class="relative">
                    <span class="absolute -start-[21px] top-1 h-3 w-3 rounded-full border-2 border-white bg-amber-400"></span>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="badge-amber">{{ $audit->eventLabel() }}</span>
                        <span class="text-xs text-slate-400">{{ $audit->created_at->diffForHumans() }} · {{ $audit->user_name }}</span>
                    </div>
                    <p class="mt-1 text-xs text-slate-600">
                        {{ audit_label($audit->auditable_type) }}
                        @if ($audit->changed_fields)
                            — {{ implode(', ', $audit->changed_fields) }}
                        @endif
                    </p>
                </li>
            @endforeach

            @if ($activities->isEmpty() && $audits->isEmpty())
                <li><p class="text-sm text-slate-500">{{ __('crm.activities.empty') }}</p></li>
            @endif
        </ol>
    </div>
</div>

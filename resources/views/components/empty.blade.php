@props(['message' => null, 'icon' => 'box'])
<div class="flex flex-col items-center justify-center gap-2 px-6 py-12 text-center">
    <div class="rounded-full bg-slate-100 p-3 text-slate-400">
        <x-icon :name="$icon" class="h-6 w-6" />
    </div>
    <p class="text-sm text-slate-500">{{ $message ?? __('crm.common.no_results') }}</p>
    @if (! $slot->isEmpty())
        <div class="mt-2">{{ $slot }}</div>
    @endif
</div>

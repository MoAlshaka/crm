<div class="flex items-center rounded-lg border border-slate-200 bg-white p-0.5 text-xs">
    @foreach (['ar' => 'العربية', 'en' => 'EN'] as $code => $label)
        <a href="{{ \Mcamara\LaravelLocalization\Facades\LaravelLocalization::getLocalizedURL($code) }}"
           class="rounded-md px-2 py-1 font-semibold {{ app()->getLocale() === $code ? 'bg-indigo-600 text-white' : 'text-slate-600 hover:bg-slate-100' }}">
            {{ $label }}
        </a>
    @endforeach
</div>

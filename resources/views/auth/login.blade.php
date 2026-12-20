<x-layouts.guest :title="__('crm.auth.login')">
    <h2 class="mb-1 text-lg font-bold text-slate-900">{{ __('crm.auth.welcome') }}</h2>
    <p class="mb-5 text-sm text-slate-500">{{ __('crm.auth.subtitle') }}</p>

    @if (session('status'))
        <div class="mb-4 rounded-lg bg-emerald-50 px-3 py-2 text-sm text-emerald-700">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('login.attempt') }}" class="space-y-4">
        @csrf
        <x-field :label="__('crm.auth.email')" name="email" :error="$errors->first('email')" required>
            <input id="email" type="email" name="email" value="{{ old('email', 'owner@demo.test') }}" required autofocus
                   class="input @error('email') input-error @enderror" dir="ltr">
        </x-field>

        <x-field :label="__('crm.auth.password')" name="password" :error="$errors->first('password')" required>
            <div class="password-field">
                <input id="password" type="password" name="password" value="password" required class="input pe-10 @error('password') input-error @enderror" dir="ltr">
                <button type="button" class="password-toggle" data-password-toggle="#password"
                        data-label-show="{{ __('crm.common.show_password') }}"
                        data-label-hide="{{ __('crm.common.hide_password') }}"
                        aria-label="{{ __('crm.common.show_password') }}" aria-pressed="false">
                    <span data-eye-show><x-icon name="eye" class="h-4 w-4" /></span>
                    <span data-eye-off><x-icon name="eye-off" class="h-4 w-4" /></span>
                </button>
            </div>
        </x-field>

        <label class="flex items-center gap-2 text-sm text-slate-600">
            <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-indigo-600">
            {{ __('crm.auth.remember') }}
        </label>

        <button type="submit" class="btn-primary w-full">{{ __('crm.auth.login') }}</button>
    </form>

    <div class="mt-5 rounded-lg bg-slate-50 p-3 text-xs text-slate-500">
        <p class="font-semibold text-slate-600">{{ __('crm.auth.demo_hint') }}</p>
        <p dir="ltr" class="mt-1">owner@demo.test / password</p>
        <p dir="ltr">admin@crm.test / password</p>
    </div>
</x-layouts.guest>

<x-layouts.guest :title="__('crm.auth.admin_login')">
    <h2 class="mb-1 text-lg font-bold text-slate-900">{{ __('crm.auth.admin_login') }}</h2>
    <p class="mb-5 text-sm text-slate-500">{{ __('crm.auth.admin_subtitle') }}</p>

    <form method="POST" action="{{ route('admin.login.attempt') }}" class="space-y-4">
        @csrf
        <x-field :label="__('crm.auth.email')" name="email" :error="$errors->first('email')" required>
            <input id="email" type="email" name="email" value="{{ old('email', 'admin@crm.test') }}" required class="input" dir="ltr">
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
        <button type="submit" class="btn-primary w-full">{{ __('crm.auth.login') }}</button>
    </form>
</x-layouts.guest>

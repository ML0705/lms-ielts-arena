<x-guest-layout>
    @include('auth.partials.christmas-theme')

    <div class="auth-header">
        <h2 class="auth-title">Đặt lại mật khẩu</h2>
        <p class="auth-subtitle">Nhập mật khẩu mới và xác nhận để hoàn tất khôi phục tài khoản.</p>
    </div>

    <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
        @csrf

        <input type="hidden" name="token" value="{{ $request->route('token') }}">
        @error('token')
            <div class="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
                {{ $message }}
            </div>
        @enderror

        <x-form-input
            name="email"
            label="Email"
            type="email"
            :value="$request->email"
            :required="true"
            autofocus
            autocomplete="username"
        />

        @include('auth.partials.password-input', [
            'name' => 'password',
            'label' => 'Mật khẩu mới',
            'autocomplete' => 'new-password',
        ])

        @include('auth.partials.password-input', [
            'name' => 'password_confirmation',
            'label' => 'Xác nhận mật khẩu',
            'autocomplete' => 'new-password',
        ])

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-[#990000] hover:underline">
                Quay lại đăng nhập
            </a>

            <x-button type="submit" variant="primary">
                Đặt lại mật khẩu
            </x-button>
        </div>
    </form>
</x-guest-layout>

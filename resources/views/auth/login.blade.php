<x-guest-layout>
    @include('auth.partials.christmas-theme')

    <div class="auth-header">
        <h2 class="auth-title">Đăng nhập hệ thống</h2>
        <p class="auth-subtitle">Nhập email và mật khẩu được cấp để truy cập hệ thống.</p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    @if (session('warning'))
        <div class="mb-4 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-800" role="alert">
            {{ session('warning') }}
        </div>
    @endif

    @if (session('error'))
        <div class="mb-4 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-800" role="alert">
            {{ session('error') }}
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf

        <x-form-input
            name="email"
            label="Email"
            type="email"
            :required="true"
            autofocus
            autocomplete="username"
            placeholder="email@example.com"
        />

        @include('auth.partials.password-input', [
            'name' => 'password',
            'label' => 'Mật khẩu',
            'autocomplete' => 'current-password',
        ])

        @if ($requiresCaptcha ?? (session('login_attempts', 0) >= 2))
            <div class="space-y-2">
                <label for="captcha" class="block text-sm font-semibold text-slate-700">
                    Mã xác nhận (CAPTCHA) <span class="text-red-600">*</span>
                </label>

                <div class="flex items-center gap-3">
                    <img src="{{ route('captcha.image') }}" id="captcha-img" class="rounded-lg border border-slate-300 bg-white" alt="CAPTCHA">
                    <x-button
                        type="button"
                        variant="outline"
                        size="sm"
                        onclick="document.getElementById('captcha-img').src = '{{ route('captcha.image') }}?' + Date.now()"
                    >
                        Đổi mã khác
                    </x-button>
                </div>

                <x-form-input
                    name="captcha"
                    type="text"
                    :required="true"
                    autocomplete="off"
                    placeholder="Nhập mã xác nhận hiển thị ở trên"
                />
            </div>
        @endif

        <div class="flex items-center justify-between pt-1">
            <label for="remember_me" class="inline-flex items-center">
                <input
                    id="remember_me"
                    type="checkbox"
                    name="remember"
                    value="1"
                    @checked(old('remember'))
                    class="rounded border-slate-300 shadow-sm text-[#C8102E] focus:ring-[#C8102E]"
                    style="accent-color: #C8102E;"
                >
                <span class="ms-2 text-sm text-slate-600">Ghi nhớ đăng nhập</span>
            </label>

            @if (Route::has('password.request'))
                <a class="text-sm font-medium text-[#C8102E] hover:underline" href="{{ route('password.request') }}">
                    Quên mật khẩu?
                </a>
            @endif
        </div>

        <div class="flex justify-end pt-2">
            <x-button type="submit" variant="primary" class="w-full">
                Đăng nhập
            </x-button>
        </div>
    </form>
</x-guest-layout>

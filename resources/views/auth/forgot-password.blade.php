<x-guest-layout>
    @include('auth.partials.christmas-theme')

    <div class="auth-header">
        <h2 class="auth-title">Quên mật khẩu</h2>
        <p class="auth-subtitle">
            Nhập email đã đăng ký tài khoản và mã CAPTCHA. Hệ thống sẽ gửi liên kết đặt lại mật khẩu đến email của bạn.
        </p>
    </div>

    <x-auth-session-status class="mb-4" :status="session('status')" />

    <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
        @csrf

        <x-form-input
            name="email"
            label="Email"
            type="email"
            :required="true"
            autofocus
            placeholder="email@example.com"
        />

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

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-[#990000] hover:underline">
                Quay lại đăng nhập
            </a>

            <x-button type="submit" variant="primary">
                Gửi yêu cầu
            </x-button>
        </div>
    </form>
</x-guest-layout>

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

        @include('auth.partials.captcha-input')

        <div class="flex items-center justify-between pt-2">
            <a href="{{ route('login') }}" class="text-sm font-medium text-slate-600 hover:text-[#C8102E] hover:underline">
                Quay lại đăng nhập
            </a>

            <x-button type="submit" variant="primary">
                Gửi yêu cầu
            </x-button>
        </div>
    </form>
</x-guest-layout>

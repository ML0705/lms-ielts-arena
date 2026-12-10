<x-guest-layout>
    @include('auth.partials.christmas-theme')

    <div class="auth-header">
        <h2 class="auth-title">Xác nhận mật khẩu</h2>
        <p class="auth-subtitle">Đây là khu vực bảo mật. Vui lòng xác nhận mật khẩu của bạn trước khi tiếp tục.</p>
    </div>

    <form method="POST" action="{{ route('password.confirm') }}" class="space-y-4">
        @csrf

        @include('auth.partials.password-input', [
            'name' => 'password',
            'label' => 'Mật khẩu',
            'autocomplete' => 'current-password',
        ])

        <div class="flex justify-end">
            <x-button type="submit" variant="primary">
                Xác nhận
            </x-button>
        </div>
    </form>
</x-guest-layout>

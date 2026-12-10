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

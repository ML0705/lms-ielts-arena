@props([
    'name' => null,
    'action' => '',
    'method' => 'POST',
    'title' => 'Xác nhận thao tác',
    'message' => 'Bạn có chắc chắn muốn thực hiện thao tác này?',
    'confirmText' => 'Xác nhận',
    'cancelText' => 'Hủy',
    'variant' => 'danger',
])

@php
    $normalizedMethod = strtoupper($method);
    $confirmVariant = in_array($variant, ['danger', 'warning', 'primary', 'success'], true) ? $variant : 'danger';
@endphp

<div
    x-data="{
        open: false,
        action: @js($action),
        method: @js($normalizedMethod),
        title: @js($title),
        message: @js($message),
        confirmText: @js($confirmText),
    }"
    @if ($name)
        x-on:open-confirm-modal.window="
            if ($event.detail && $event.detail.name === @js($name)) {
                if ($event.detail.action) action = $event.detail.action;
                if ($event.detail.method) method = $event.detail.method.toUpperCase();
                if ($event.detail.title) title = $event.detail.title;
                if ($event.detail.message) message = $event.detail.message;
                if ($event.detail.confirmText) confirmText = $event.detail.confirmText;
                open = true;
            }
        "
    @endif
    x-on:keydown.escape.window="open = false"
    class="inline-block"
>
    @isset($trigger)
        <span @click="open = true" class="inline-block">
            {{ $trigger }}
        </span>
    @endisset

    <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/50"
        style="display: none;"
        role="dialog"
        aria-modal="true"
    >
        <div @click.outside="open = false" class="w-full max-w-md bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <h3 class="text-base font-bold text-slate-800" x-text="title"></h3>
                <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="px-6 py-5 text-sm text-slate-600">
                @if (trim((string) $slot) !== '')
                    {{ $slot }}
                @else
                    <p x-text="message"></p>
                @endif
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex items-center justify-end gap-2">
                <x-button type="button" variant="outline" size="sm" @click="open = false">
                    {{ $cancelText }}
                </x-button>

                <form :action="action" method="POST" class="inline">
                    @csrf
                    <template x-if="method !== 'POST' && method !== 'GET'">
                        <input type="hidden" name="_method" :value="method">
                    </template>
                    @isset($hidden)
                        {{ $hidden }}
                    @endisset
                    <x-button type="submit" :variant="$confirmVariant" size="sm">
                        <span x-text="confirmText"></span>
                    </x-button>
                </form>
            </div>
        </div>
    </div>
</div>

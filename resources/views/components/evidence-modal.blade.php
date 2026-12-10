@props([
    'title' => 'File minh chứng',
])

<div
    x-data="{
        open: false,
        title: @js($title),
        subtitle: '',
        url: '',
        downloadUrl: '',
        isPdf: false,
    }"
    x-on:open-evidence-modal.window="
        if ($event.detail) {
            title = $event.detail.title || @js($title);
            subtitle = $event.detail.subtitle || '';
            url = $event.detail.url || '';
            downloadUrl = $event.detail.downloadUrl || (url ? (url + (url.includes('?') ? '&' : '?') + 'download=1') : '');
            isPdf = Boolean($event.detail.isPdf);
            open = Boolean(url);
        }
    "
    x-on:keydown.escape.window="open = false"
>
    <div
        x-show="open"
        x-transition.opacity
        class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60"
        style="display: none; z-index: 60;"
        role="dialog"
        aria-modal="true"
    >
        <div
            @click.outside="open = false"
            class="w-full bg-white rounded-xl border border-slate-200 shadow-xl overflow-hidden text-left flex flex-col"
            style="max-width: 56rem; max-height: 90vh;"
        >
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between gap-4 shrink-0">
                <div class="min-w-0">
                    <h3 class="text-base font-bold text-slate-800" x-text="title"></h3>
                    <p x-show="subtitle" class="text-xs text-slate-500 truncate" x-text="subtitle"></p>
                </div>
                <button type="button" @click="open = false" class="text-slate-400 hover:text-slate-600" aria-label="Đóng">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                    </svg>
                </button>
            </div>

            <div class="p-4 bg-slate-100 flex items-center justify-center flex-1" style="min-height: 240px; overflow: auto;">
                <template x-if="open && url && isPdf">
                    <iframe
                        :src="url"
                        class="rounded-lg border border-slate-200 bg-white"
                        style="width: 100%; height: 65vh;"
                    ></iframe>
                </template>
                <template x-if="open && url && !isPdf">
                    <img
                        :src="url"
                        alt="File minh chứng"
                        class="rounded-lg border border-slate-200 bg-white"
                        style="max-height: 65vh; max-width: 100%; width: auto; height: auto; object-fit: contain; display: block; margin: 0 auto;"
                    >
                </template>
            </div>

            <div class="px-6 py-4 bg-slate-50 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2 shrink-0">
                <a
                    :href="url || '#'"
                    target="_blank"
                    rel="noopener"
                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Mở tab mới
                </a>
                <a
                    :href="downloadUrl || '#'"
                    class="inline-flex items-center justify-center px-3 py-1.5 text-xs font-semibold rounded-lg border border-slate-300 bg-white text-slate-700 hover:bg-slate-50"
                >
                    Tải xuống
                </a>
                <x-button type="button" variant="primary" size="sm" @click="open = false">Đóng</x-button>
            </div>
        </div>
    </div>
</div>

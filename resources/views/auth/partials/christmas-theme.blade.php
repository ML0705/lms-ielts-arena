{{-- Phần trang trí Giáng sinh dùng chung cho các trang xác thực (layouts.guest đã lo nền & tuyết). --}}
<style>
    .auth-header {
        text-align: center;
        margin-bottom: 1.25rem;
    }

    .auth-title {
        font-size: 1.5rem;
        font-weight: 800;
        letter-spacing: -0.015em;
        color: #C8102E;
        line-height: 1.3;
    }

    .auth-subtitle {
        margin-top: 0.35rem;
        font-size: 0.86rem;
        color: #64748b;
        line-height: 1.55;
    }

    .xmas-banner {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 0.5rem;
        padding: 0.5rem 0.8rem;
        margin-bottom: 1.1rem;
        border-radius: 0.75rem;
        background: #FEF2F2;
        border: 1px dashed rgba(212, 175, 55, 0.7);
        font-size: 0.75rem;
        font-weight: 600;
        color: #A00D25;
    }
</style>

<div class="xmas-banner">
    <span class="inline-flex items-center gap-1.5">
        <svg class="w-4 h-4 shrink-0" style="color:#165B33" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
            <path d="M12 2L6.5 10h3L5 17h5.5v4h3v-4H19l-4.5-7h3L12 2z"/>
        </svg>
        <span class="whitespace-nowrap">Giáng sinh an lành</span>
    </span>
    <span class="whitespace-nowrap" style="color:#B8962E">&#10052; Merry Christmas</span>
</div>

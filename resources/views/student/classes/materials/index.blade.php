@extends('layouts.app')

@section('title', 'Tài liệu học tập')

@section('content')
<div class="space-y-5">
    <div class="flex items-center justify-between">
        <h2 class="text-lg font-bold text-slate-800 uppercase">Kho lưu trữ tài liệu bài giảng</h2>
        <span class="text-sm text-slate-500">Tổng số: <strong>3 tài liệu</strong></span>
    </div>

    <x-table :headers="[
        ['label' => 'STT', 'class' => 'text-center w-16'],
        ['label' => 'Tên Bài Học / Chủ Đề Tài Liệu', 'class' => 'text-left'],
        ['label' => 'Tên File Đính Kèm', 'class' => 'text-left'],
        ['label' => 'Ngày Đăng tải', 'class' => 'text-center'],
        ['label' => 'Tải Xuống', 'class' => 'text-center'],
    ]">
        <tr>
            <td class="px-4 py-3 text-center">1</td>
            <td class="px-4 py-3 font-bold text-slate-800">Bài 1: Tổng quan về kiến trúc MVC và vòng đời Request trong Laravel</td>
            <td class="px-4 py-3 text-red-600 font-semibold">Cuu_Phap_Laravel_Basic.pdf</td>
            <td class="px-4 py-3 text-center text-slate-500">10/06/2026</td>
            <td class="px-4 py-3 text-center">
                <x-button href="#" variant="outline-success" size="xs">Tải về</x-button>
            </td>
        </tr>
        <tr>
            <td class="px-4 py-3 text-center">2</td>
            <td class="px-4 py-3 font-bold text-slate-800">Bài 2: Thao tác với Database bằng Migration &amp; Seeder chuyên sâu</td>
            <td class="px-4 py-3 text-sky-600 font-semibold">Slide_Database_Migration.pptx</td>
            <td class="px-4 py-3 text-center text-slate-500">12/06/2026</td>
            <td class="px-4 py-3 text-center">
                <x-button href="#" variant="outline-success" size="xs">Tải về</x-button>
            </td>
        </tr>
    </x-table>
</div>
@endsection

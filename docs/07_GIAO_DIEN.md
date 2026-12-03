# Quy chuẩn giao diện chung (Tailwind CSS + Blade Components)

Mọi giao diện mới và chỉnh sửa trong dự án **chỉ sử dụng** layout `layouts/app` và các Blade component dùng chung trong `resources/views/components/` (thuần Tailwind CSS + Alpine.js có sẵn từ Breeze, không thêm thư viện UI ngoài).

---

## 1. Layout chính (`resources/views/layouts/app.blade.php`)

- **Sidebar trái tự động theo vai trò** (`admin`, `ta`, `teacher`, `student`) dựa trên `Auth::user()->role`, và tự hiển thị menu ngữ cảnh của lớp học khi biến `$class` tồn tại trên các route lớp học.
- **Header trên**: tiêu đề trang (`@yield('title')` hoặc `@section('header')`), chuông thông báo chưa đọc (`$unreadNotificationCount` từ View Composer), tên + vai trò người dùng, nút **Đăng xuất**.
- **Vùng thông báo flash** tích hợp sẵn cho `session('success')`, `session('warning')`, `session('error')` và `$errors->any()`.

```blade
@extends('layouts.app')

@section('title', 'Tiêu đề trang')

@section('content')
    {{-- Nội dung trang --}}
@endsection
```

---

## 2. Danh sách Blade Components (`resources/views/components/`)

### 2.1. `<x-card>` (`card.blade.php`)
Khung thẻ nội dung nền trắng, bo góc, có thể kèm tiêu đề, nút thao tác góc phải và chân thẻ.

- **Props:**
  - `title` (`?string`): tiêu đề card.
  - `subtitle` (`?string`): mô tả ngắn dưới tiêu đề.
  - `padding` (`bool`, mặc định `true`): bật/tắt `p-6` phần thân (đặt `:padding="false"` khi bọc `<x-table>`).
  - `accent` (`bool`, mặc định `false`): viền nhấn đỏ đô bên trái.
- **Slots:** `actions`, `footer`, slot mặc định.

```blade
<x-card title="Thông tin lớp học" subtitle="Cập nhật mới nhất" :accent="true">
    <x-slot:actions>
        <x-button :href="route('admin.classes.create')" size="sm">Thêm mới</x-button>
    </x-slot:actions>

    Nội dung chính...

    <x-slot:footer>
        Chân thẻ
    </x-slot:footer>
</x-card>
```

### 2.2. `<x-table>` (`table.blade.php`)
Bảng dữ liệu responsive nền trắng, header đỏ đô `#7A0C0C`.

- **Props:**
  - `headers` (`array`): danh sách cột (`'Tên cột'` hoặc `['label' => 'Tên cột', 'class' => 'text-left']`).
- **Slots:** `head` (dùng khi cần nhiều dòng `<tr>` trong `<thead>`, `colspan`/`rowspan`), slot mặc định (các dòng `<tr>` trong `<tbody>`).

```blade
<x-table :headers="[
    ['label' => 'STT', 'class' => 'text-center w-16'],
    ['label' => 'Họ tên', 'class' => 'text-left'],
    ['label' => 'Trạng thái', 'class' => 'text-center'],
]">
    @foreach ($rows as $row)
        <tr class="hover:bg-slate-50">
            <td class="px-4 py-3 text-center">{{ $loop->iteration }}</td>
            <td class="px-4 py-3">{{ $row->name }}</td>
            <td class="px-4 py-3 text-center"><x-badge :status="$row->status" /></td>
        </tr>
    @endforeach
</x-table>
```

### 2.3. `<x-badge>` (`badge.blade.php`)
Nhãn trạng thái tự ánh xạ màu theo giá trị `status` hoặc theo `variant`.

- **Màu 6 trạng thái học viên (`class_user.status`):**
  - `Đang học`: xanh lá (`bg-emerald-100 text-emerald-800`)
  - `Bảo lưu` (hoặc `Đang bảo lưu`): vàng hổ phách (`bg-amber-100 text-amber-800`)
  - `Hủy`: đỏ (`bg-red-100 text-red-800`)
  - `Tiếp tục học`: xanh dương (`bg-sky-100 text-sky-800`)
  - `Hoàn thành`: chàm (`bg-indigo-100 text-indigo-800`)
  - `Không hoàn thành`: xám (`bg-slate-200 text-slate-700`)
- **Props:**
  - `status` (`?string`): chuỗi trạng thái (tự dùng làm chữ hiển thị nếu không truyền slot).
  - `variant` (`?string`): `primary`, `secondary`, `success`, `warning`, `danger`, `info`, `indigo`, `gray`.

```blade
<x-badge :status="$student->pivot->status" />
<x-badge status="Hoàn thành">Đã kết thúc</x-badge>
<x-badge variant="info">3 câu</x-badge>
```

### 2.4. `<x-button>` (`button.blade.php`)
Nút bấm hoặc liên kết dạng nút thống nhất.

- **Props:**
  - `variant`: `primary` (đỏ đô `#990000`), `secondary`, `dark`, `success`, `warning`, `danger`, `outline`, `outline-primary`, `outline-warning`, `outline-success`, `outline-danger`, `link`.
  - `size`: `xs`, `sm`, `md` (mặc định), `lg`.
  - `type`: `button` (mặc định), `submit`, `reset`.
  - `href`: nếu truyền URL sẽ render thẻ `<a>`, ngược lại render `<button>`.

```blade
<x-button type="submit" variant="primary">Lưu</x-button>
<x-button :href="route('teacher.exams.index')" variant="outline" size="sm">Quay lại</x-button>
```

### 2.5. `<x-confirm-modal>` (`confirm-modal.blade.php`)
Hộp thoại xác nhận thao tác (xóa, bảo lưu, hủy, phê duyệt...) chạy bằng Alpine.js. Hỗ trợ 2 cách dùng:

1. **Gắn trực tiếp vào nút bấm (slot `trigger`):**
```blade
<x-confirm-modal
    :action="route('ta.classes.reservations.reserve', [$class, $student])"
    method="POST"
    title="Xác nhận bảo lưu"
    message="Chuyển học viên sang trạng thái Bảo lưu?"
    confirm-text="Bảo lưu"
    variant="warning"
>
    <x-slot:trigger>
        <x-button variant="outline-warning" size="xs">Bảo lưu</x-button>
    </x-slot:trigger>
</x-confirm-modal>
```

2. **Dùng chung 1 modal cho cả bảng (truyền `name` và gọi `$dispatch('open-confirm-modal', ...)`):**
```blade
<x-button variant="outline-danger" size="xs"
    @click="$dispatch('open-confirm-modal', {
        name: 'delete-account',
        action: '{{ route('admin.accounts.destroy', $account->id) }}',
        method: 'DELETE',
        title: 'Xác nhận xóa',
        message: 'Bạn có chắc muốn xóa tài khoản này?'
    })">Xóa</x-button>

<x-confirm-modal name="delete-account" method="DELETE" variant="danger" />
```
- Có thể truyền thêm `<x-slot:hidden>` nếu cần input ẩn bổ sung trong form xác nhận.

### 2.6. `<x-form-input>` (`form-input.blade.php`)
Trường nhập liệu tự động giữ `old(...)`, tô viền đỏ và hiển thị thông báo lỗi `@error(...)`.

- **Props:**
  - `name` (`string`, bắt buộc)
  - `label` (`?string`)
  - `type` (`string`, mặc định `'text'`): hỗ trợ `text`, `email`, `password`, `number`, `date`, `datetime-local`, `file`, `textarea`, `select`.
  - `value` (`mixed`): giá trị mặc định khi chưa có `old()`.
  - `required` (`bool`), `disabled` (`bool`), `readonly` (`bool`)
  - `help` (`?string`): dòng gợi ý nhỏ bên dưới input.
  - `errorKey` (`?string`): mặc định tự đổi tên mảng `a[b]` thành `a.b`.
  - `rows` (`int`, mặc định `3` cho `textarea`).

```blade
<x-form-input name="title" label="Tiêu đề" :required="true" />

<x-form-input name="reason" type="textarea" label="Lý do" rows="4" :required="true" />

<x-form-input name="course_id" type="select" label="Khóa học" :required="true">
    <option value="">-- Chọn khóa học --</option>
    @foreach ($courses as $course)
        <option value="{{ $course->id }}" @selected(old('course_id') == $course->id)>{{ $course->name }}</option>
    @endforeach
</x-form-input>
```

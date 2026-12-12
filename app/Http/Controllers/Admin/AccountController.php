<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AccountImportService;
use App\Services\AccountLockService;
use Illuminate\Http\Request;

class AccountController extends Controller
{
    public function __construct(
        protected AccountImportService $importService,
        protected AccountLockService $lockService,
    ) {}

    // GET /admin/accounts - Danh sách tài khoản
    public function index(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $query = User::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('id', 'LIKE', "%{$search}%");
            });
        }

        $accounts = $query->with('roleRelation')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $accountActions = $this->lockService->actionStates($accounts->items(), (int) auth()->id());

        return view('admin.accounts.index', compact('accounts', 'accountActions'));
    }

    // GET /admin/accounts/create - Giao diện thêm mới tài khoản
    public function create(Request $request)
    {
        $previewUsers = $request->session()->get('previewUsers', []);

        return view('admin.accounts.create', compact('previewUsers'));
    }

    // POST /admin/accounts - Lưu tài khoản thêm lẻ thủ công
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', 'in:admin,teacher,student,ta,assistant'],
        ], [
            'name.required' => 'Vui lòng nhập họ tên.',
            'name.max' => 'Họ tên tối đa 255 ký tự.',
            'email.required' => 'Vui lòng nhập email.',
            'email.email' => 'Email sai định dạng.',
            'email.unique' => 'Email đã tồn tại trong hệ thống.',
            'role.required' => 'Vui lòng chọn vai trò.',
            'role.in' => 'Vai trò không hợp lệ.',
        ]);

        $this->importService->createSingleAccount($validated);

        return redirect()->route('admin.accounts.index')->with('success', 'Tạo tài khoản thành công');
    }

    // POST /admin/accounts/store-bulk - Xác nhận tạo hàng loạt từ danh sách xem trước
    public function storeBulk(Request $request)
    {
        $accountsData = [];
        if ($request->filled('verified_data')) {
            $decoded = json_decode((string) $request->input('verified_data'), true);
            $accountsData = is_array($decoded) ? $decoded : [];
        } elseif (is_array($request->input('accounts'))) {
            $accountsData = $request->input('accounts');
        }

        if (empty($accountsData)) {
            return redirect()->route('admin.accounts.create')
                ->with('bulk_error', 'Danh sách tài khoản trống, không thể tạo.')
                ->withErrors(['bulk_preview' => 'Danh sách tài khoản trống.']);
        }

        $result = $this->importService->createBulkAccounts($accountsData);

        if (! $result['ok']) {
            return redirect()->route('admin.accounts.create')
                ->with('previewUsers', $result['rows'] ?? [])
                ->with('bulk_error', 'Dữ liệu vẫn còn lỗi (email đã tồn tại, thiếu thông tin hoặc sai định dạng). Vui lòng chỉnh sửa hoặc xóa các dòng màu đỏ.')
                ->withErrors(['bulk_preview' => 'Vui lòng kiểm tra lại thông tin các dòng màu đỏ trước khi xác nhận tạo.']);
        }

        return redirect()->route('admin.accounts.index')->with('success', 'Tạo tài khoản thành công');
    }

    // GET /admin/accounts/{account} - Chi tiết tài khoản và lớp học tham gia
    public function show(User $account)
    {
        $account->load([
            'roleRelation',
            'courseClasses' => fn ($query) => $query
                ->with('course')
                ->orderByDesc('course_classes.start_date')
                ->orderByDesc('course_classes.id'),
        ]);

        $actionState = $this->lockService->actionStates([$account], (int) auth()->id())[$account->id] ?? [
            'canShowLock' => false,
            'canShowUnlock' => false,
            'canDelete' => false,
            'lockBlockedMessage' => null,
        ];

        return view('admin.accounts.show', compact('account', 'actionState'));
    }

    // GET /admin/accounts/{account}/edit - Giao diện sửa thông tin tài khoản
    public function edit(User $account)
    {
        return view('admin.accounts.edit', compact('account'));
    }

    // PUT/PATCH /admin/accounts/{account} - Cập nhật dữ liệu tài khoản
    public function update(Request $request, User $account)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $account->id],
            'role' => ['required', 'string', 'in:admin,teacher,student,ta,assistant'],
        ]);

        $account->update([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'role_id' => AccountImportService::ROLE_MAP[$validated['role']] ?? 4,
        ]);

        return redirect()->route('admin.accounts.index')->with('success', 'Cập nhật tài khoản thành công!');
    }

    // DELETE /admin/accounts/{account} - Xóa tài khoản khỏi hệ thống
    public function destroy(User $account)
    {
        if ((int) $account->id === (int) auth()->id() || ! $this->lockService->canDelete($account)) {
            return redirect()->route('admin.accounts.index')
                ->with('error', 'Không thể xóa tài khoản Admin hoặc tài khoản đã phát sinh dữ liệu.');
        }

        $account->delete();

        return redirect()->route('admin.accounts.index')->with('success', 'Xóa tài khoản thành công');
    }

    // PATCH /admin/accounts/{user}/toggle-status - Thay đổi Trạng thái Khóa/Mở khóa
    public function toggleStatus(User $user)
    {
        if ($user->isAdmin() || (int) $user->id === (int) auth()->id()) {
            return redirect()->route('admin.accounts.index')
                ->with('error', 'Không thể khóa tài khoản Admin.');
        }

        if ($user->isActive()) {
            $blockingClasses = $this->lockService->blockingClassNames($user);
            if (! empty($blockingClasses)) {
                return redirect()->route('admin.accounts.index')
                    ->with('error', $this->lockService->blockedMessage($blockingClasses, $user));
            }

            $user->status = User::STATUS_INACTIVE;
            $message = 'Khóa tài khoản thành công';
        } else {
            $user->status = User::STATUS_ACTIVE;
            $message = 'Mở khóa tài khoản thành công';
        }

        $user->save();

        return redirect()->route('admin.accounts.index')->with('success', $message);
    }

    // GET /admin/accounts/sample - Tải file Excel mẫu (.xlsx)
    public function sample()
    {
        $path = $this->importService->generateSampleXlsx();

        return response()->download(
            $path,
            'mau_tai_khoan_he_thong.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    // POST /admin/accounts/preview - Đọc file Excel (.xlsx) và hiển thị bảng xem trước
    public function preview(Request $request)
    {
        $request->validate([
            'import_file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
        ], [
            'import_file.required' => 'Vui lòng chọn file Excel (.xlsx).',
            'import_file.file' => 'Sai định dạng file .xlsx',
            'import_file.extensions' => 'Sai định dạng file .xlsx',
            'import_file.max' => 'Vượt quá dung lượng',
        ]);

        $previewUsers = $this->importService->parseAndValidatePreview($request->file('import_file'));

        return redirect()->route('admin.accounts.create')->with('previewUsers', $previewUsers);
    }
}

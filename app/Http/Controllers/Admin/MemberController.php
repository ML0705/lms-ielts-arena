<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CourseClass;
use App\Models\User;
use App\Services\ClassMemberImportService;
use App\Services\ClassMemberService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * [M1 - Người 1] Quy trình 2.1.5 Quản lý thành viên lớp học.
 */
class MemberController extends Controller
{
    public function __construct(
        private ClassMemberService $members,
        private ClassMemberImportService $importService,
    ) {}

    public function index(Request $request, CourseClass $class)
    {
        $search = trim((string) $request->input('search', ''));
        $data = $this->members->listMembers($class, $search);

        return view('admin.classes.members', [
            'class' => $class,
            'members' => $data['members'],
            'canRemoveMap' => $data['canRemoveMap'],
            'isClassEnded' => $data['isClassEnded'],
            'search' => $search,
            'previewMembers' => $request->session()->get('previewMembers'),
        ]);
    }

    public function searchUsers(Request $request, CourseClass $class): JsonResponse
    {
        $search = trim((string) $request->input('q', ''));
        $users = $this->members->searchAvailableUsers($class, $search);

        return response()->json($users->values());
    }

    // Thêm từng thành viên (hỗ trợ chọn 1 hoặc nhiều tài khoản): lần 1 trả cảnh báo mềm (nếu có); Admin bấm "Xác nhận" gửi lại kèm confirmed=1
    public function addSingle(Request $request, CourseClass $class)
    {
        if ($this->members->isClassEnded($class)) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('error', 'Lớp học đã kết thúc, không thể thêm thành viên.');
        }

        $users = $this->resolveSelectedUsers($request);
        if ($users->isEmpty()) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->withErrors(['user_ids' => 'Vui lòng tìm và chọn ít nhất một tài khoản hợp lệ để thêm.'])
                ->with('error', 'Vui lòng chọn ít nhất một tài khoản hợp lệ để thêm.');
        }

        foreach ($users as $user) {
            if ($reason = $this->members->addBlockingReason($class, $user)) {
                return redirect()
                    ->route('admin.classes.members', $class->id)
                    ->with('error', $reason);
            }
        }

        $warnings = $this->members->softWarnings($class, $users->all());
        if ($warnings && ! $request->boolean('confirmed')) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('soft_warnings', $warnings)
                ->with('soft_warning_mode', 'single')
                ->with('pending_user_ids', $users->pluck('id')->all())
                ->withInput();
        }

        try {
            $this->members->addMembers($class, $users->all());
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.members', $class->id)
            ->with('success', 'Thêm thành viên lớp học thành công');
    }

    public function downloadSample()
    {
        $path = $this->importService->generateSampleXlsx();

        return response()->download(
            $path,
            'mau_thanh_vien_lop_hoc.xlsx',
            ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']
        )->deleteFileAfterSend(true);
    }

    public function preview(Request $request, CourseClass $class)
    {
        if ($this->members->isClassEnded($class)) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('error', 'Lớp học đã kết thúc, không thể thêm thành viên.');
        }

        try {
            $request->validate([
                'import_file' => ['required', 'file', 'extensions:xlsx', 'max:10240'],
            ], [
                'import_file.required' => 'Vui lòng chọn file Excel (.xlsx).',
                'import_file.file' => 'Sai định dạng file .xlsx',
                'import_file.extensions' => 'Sai định dạng file .xlsx',
                'import_file.max' => 'File vượt quá dung lượng cho phép (tối đa 10MB).',
            ]);

            $previewMembers = $this->importService->parseAndValidatePreview($request->file('import_file'), $class);
        } catch (ValidationException $e) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->withErrors($e->errors());
        }

        return redirect()
            ->route('admin.classes.members', $class->id)
            ->with('previewMembers', $previewMembers);
    }

    public function storeBulk(Request $request, CourseClass $class)
    {
        if ($this->members->isClassEnded($class)) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('error', 'Lớp học đã kết thúc, không thể thêm thành viên.');
        }

        $rawRows = [];
        if ($request->filled('verified_data')) {
            $decoded = json_decode((string) $request->input('verified_data'), true);
            $rawRows = is_array($decoded) ? $decoded : [];
        } elseif (is_array($request->input('members'))) {
            $rawRows = $request->input('members');
        }

        if (empty($rawRows)) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('bulk_error', 'Danh sách thành viên xem trước trống, không thể thêm.')
                ->withErrors(['bulk_preview' => 'Danh sách thành viên trống.']);
        }

        $result = $this->importService->validateBulkSubmission($rawRows, $class);

        if (! $result['ok']) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('previewMembers', $result['rows'])
                ->with('bulk_error', 'Dữ liệu vẫn còn dòng lỗi hoặc bị trùng. Vui lòng chỉnh sửa hoặc xóa các dòng màu đỏ trước khi xác nhận.')
                ->withErrors(['bulk_preview' => 'Dữ liệu còn dòng lỗi hoặc bị trùng.']);
        }

        $warnings = $this->members->softWarnings($class, $result['users']);
        if ($warnings && ! $request->boolean('confirmed')) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('previewMembers', $result['rows'])
                ->with('soft_warnings', $warnings)
                ->with('soft_warning_mode', 'bulk')
                ->with('pending_verified_data', json_encode($result['rows']));
        }

        try {
            $this->members->addMembers($class, $result['users']);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('previewMembers', $result['rows'])
                ->with('bulk_error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.members', $class->id)
            ->with('success', 'Thêm thành viên lớp học thành công');
    }

    public function remove($classId, $userId)
    {
        $class = $classId instanceof CourseClass ? $classId : CourseClass::findOrFail($classId);
        $user = $userId instanceof User ? $userId : User::findOrFail($userId);

        try {
            $this->members->remove($class, $user);
        } catch (DomainException $e) {
            return redirect()
                ->route('admin.classes.members', $class->id)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('admin.classes.members', $class->id)
            ->with('success', 'Xóa thành viên khỏi lớp thành công');
    }

    private function resolveSelectedUsers(Request $request)
    {
        $ids = $request->input('user_ids');
        if (is_array($ids) && ! empty($ids)) {
            $numericIds = array_values(array_unique(array_filter(array_map('intval', $ids), fn (int $id) => $id > 0)));
            if (empty($numericIds)) {
                return collect();
            }

            return User::with('roleRelation')->whereIn('id', $numericIds)->get();
        }

        $identifier = trim((string) ($request->input('user_id') ?? $request->input('member_code') ?? $request->input('email') ?? ''));
        if ($identifier === '') {
            return collect();
        }

        $user = ctype_digit($identifier)
            ? User::with('roleRelation')->find((int) $identifier)
            : User::with('roleRelation')->whereRaw('LOWER(email) = ?', [Str::lower($identifier)])->first();

        return $user ? collect([$user]) : collect();
    }
}

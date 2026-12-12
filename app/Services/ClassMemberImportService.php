<?php

namespace App\Services;

use App\Models\CourseClass;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * [M1 - Người 1] Quy trình 2.1.5: tạo file Excel mẫu (.xlsx), đọc & kiểm tra danh sách thành viên xem trước và xác nhận thêm hàng loạt.
 */
class ClassMemberImportService
{
    public function __construct(
        protected AccountImportService $accountImportService,
        protected ClassMemberService $classMemberService,
    ) {}

    /**
     * Tạo file Excel mẫu (.xlsx) lưu tạm để Admin tải về.
     */
    public function generateSampleXlsx(): string
    {
        $rows = [
            ['ma', 'email'],
            ['4', 'hocviena@gmail.com'],
            ['5', 'hocvienb@gmail.com'],
        ];

        return $this->accountImportService->buildXlsxFile($rows);
    }

    /**
     * Đọc file Excel (.xlsx), kiểm tra định dạng cột và trả về danh sách xem trước kèm trạng thái lỗi từng dòng.
     *
     * @return array<int, array{
     *     lookup: string,
     *     id: ?int,
     *     name: string,
     *     email: string,
     *     role_text: string,
     *     account_status: string,
     *     errors: array<int, string>,
     *     is_valid: bool
     * }>
     *
     * @throws ValidationException
     */
    public function parseAndValidatePreview(UploadedFile $file, CourseClass $class): array
    {
        $extension = Str::lower($file->getClientOriginalExtension());
        if ($extension !== 'xlsx') {
            throw ValidationException::withMessages([
                'import_file' => 'Sai định dạng file .xlsx',
            ]);
        }

        $rows = $this->readXlsx($file->getRealPath());
        $rows = array_values(array_filter($rows, fn (array $row) => $this->hasAnyNonEmptyCell($row)));

        if (empty($rows)) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel trống hoặc không có dữ liệu.',
            ]);
        }

        $columnMap = $this->resolveHeaderColumns($rows[0]);

        if (count($rows) < 2) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel chưa có dòng dữ liệu nào để nhập.',
            ]);
        }

        $rawRows = [];
        for ($i = 1; $i < count($rows); $i++) {
            $row = $rows[$i];
            if (! $this->hasAnyNonEmptyCell($row)) {
                continue;
            }

            $code = isset($columnMap['code']) ? trim((string) ($row[$columnMap['code']] ?? '')) : '';
            $email = isset($columnMap['email']) ? trim((string) ($row[$columnMap['email']] ?? '')) : '';
            $name = isset($columnMap['name']) ? trim((string) ($row[$columnMap['name']] ?? '')) : '';

            $rawRows[] = [
                'lookup' => $code !== '' ? $code : $email,
                'code' => $code,
                'email' => $email,
                'name' => $name,
            ];
        }

        if (empty($rawRows)) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel chưa có dòng dữ liệu nào để nhập.',
            ]);
        }

        return $this->validatePreviewRows($rawRows, $class);
    }

    /**
     * Kiểm tra hợp lệ từng dòng xem trước (tài khoản tồn tại, không bị khóa, chưa có trong lớp, không trùng dòng).
     *
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array<int, array{
     *     lookup: string,
     *     id: ?int,
     *     name: string,
     *     email: string,
     *     role_text: string,
     *     account_status: string,
     *     errors: array<int, string>,
     *     is_valid: bool
     * }>
     */
    public function validatePreviewRows(array $rawRows, CourseClass $class): array
    {
        $existingUserIds = $class->users()->pluck('users.id')->all();

        $resolved = [];
        $userIdCounts = [];
        $rawLookupCounts = [];

        foreach ($rawRows as $row) {
            $lookup = trim((string) ($row['lookup'] ?? $row['code'] ?? $row['id'] ?? ''));
            $fallbackEmail = trim((string) ($row['email'] ?? ''));
            $fallbackName = trim((string) ($row['name'] ?? ''));

            if ($lookup === '' && $fallbackEmail !== '') {
                $lookup = $fallbackEmail;
            }

            $user = $this->findUser($lookup, $fallbackEmail);
            if ($user) {
                $userIdCounts[$user->id] = ($userIdCounts[$user->id] ?? 0) + 1;
            } elseif ($lookup !== '') {
                $key = Str::lower($lookup);
                $rawLookupCounts[$key] = ($rawLookupCounts[$key] ?? 0) + 1;
            }

            $resolved[] = [
                'lookup' => $lookup,
                'user' => $user,
                'fallback_email' => $fallbackEmail,
                'fallback_name' => $fallbackName,
            ];
        }

        $result = [];
        foreach ($resolved as $item) {
            $lookup = $item['lookup'];
            /** @var ?User $user */
            $user = $item['user'];
            $errors = [];

            if ($lookup === '') {
                $errors[] = 'Thiếu mã hoặc email tài khoản';
            } elseif (! $user) {
                $errors[] = 'Không tìm thấy tài khoản';
                if (($rawLookupCounts[Str::lower($lookup)] ?? 0) > 1) {
                    $errors[] = 'Dữ liệu bị trùng lặp trong danh sách';
                }
            } else {
                if (! $user->isActive()) {
                    $errors[] = 'Tài khoản đã bị khóa';
                }
                if (in_array($user->id, $existingUserIds, true)) {
                    $errors[] = 'Đã có trong lớp';
                } else {
                    $conflictClasses = $this->classMemberService->overlappingActiveClassNames($user, $class);
                    if (! empty($conflictClasses)) {
                        $errors[] = 'Đang tham gia lớp khác cùng thời gian (' . implode(', ', $conflictClasses) . ')';
                    }
                }
                if (($userIdCounts[$user->id] ?? 0) > 1) {
                    $errors[] = 'Dữ liệu bị trùng lặp trong danh sách';
                }
            }

            $errors = array_values(array_unique($errors));

            $result[] = [
                'lookup' => $lookup,
                'id' => $user?->id,
                'name' => $user?->name ?? ($item['fallback_name'] !== '' ? $item['fallback_name'] : '—'),
                'email' => $user?->email ?? ($item['fallback_email'] !== '' ? $item['fallback_email'] : '—'),
                'role_text' => $user?->role_text ?? '—',
                'account_status' => $user
                    ? ($user->isActive() ? 'Hoạt động' : 'Bị khóa')
                    : 'Không tồn tại',
                'errors' => $errors,
                'is_valid' => empty($errors),
            ];
        }

        return $result;
    }

    /**
     * Xác nhận dữ liệu xem trước trước khi lưu vào lớp: chỉ cho phép lưu khi không còn dòng lỗi hoặc dòng trùng.
     *
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array{ok: bool, rows: array<int, array<string, mixed>>, users: array<int, User>}
     */
    public function validateBulkSubmission(array $rawRows, CourseClass $class): array
    {
        $validatedRows = $this->validatePreviewRows($rawRows, $class);

        if (empty($validatedRows)) {
            return ['ok' => false, 'rows' => [], 'users' => []];
        }

        foreach ($validatedRows as $row) {
            if (! empty($row['errors']) || ! $row['id']) {
                return ['ok' => false, 'rows' => $validatedRows, 'users' => []];
            }
        }

        $ids = array_values(array_unique(array_map(fn ($r) => (int) $r['id'], $validatedRows)));
        $users = User::with('roleRelation')->whereIn('id', $ids)->get()->all();

        return [
            'ok' => count($users) === count($validatedRows),
            'rows' => $validatedRows,
            'users' => $users,
        ];
    }

    private function findUser(string $lookup, string $fallbackEmail = ''): ?User
    {
        if ($lookup !== '' && ctype_digit($lookup)) {
            $byId = User::with('roleRelation')->find((int) $lookup);
            if ($byId) {
                return $byId;
            }
        }

        if ($lookup !== '' && filter_var($lookup, FILTER_VALIDATE_EMAIL)) {
            $byEmail = User::with('roleRelation')
                ->whereRaw('LOWER(email) = ?', [Str::lower($lookup)])
                ->first();
            if ($byEmail) {
                return $byEmail;
            }
        }

        if ($fallbackEmail !== '' && filter_var($fallbackEmail, FILTER_VALIDATE_EMAIL)) {
            return User::with('roleRelation')
                ->whereRaw('LOWER(email) = ?', [Str::lower($fallbackEmail)])
                ->first();
        }

        return null;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private function readXlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'import_file' => 'Sai định dạng file .xlsx',
            ]);
        }

        try {
            if ($zip->locateName('xl/worksheets/sheet1.xml') === false) {
                throw ValidationException::withMessages([
                    'import_file' => 'Sai định dạng file .xlsx',
                ]);
            }

            $sharedStrings = [];
            if ($zip->locateName('xl/sharedStrings.xml') !== false) {
                $stringsXml = @simplexml_load_string((string) $zip->getFromName('xl/sharedStrings.xml'));
                if ($stringsXml !== false) {
                    foreach ($stringsXml->si as $si) {
                        $sharedStrings[] = $this->extractSharedString($si);
                    }
                }
            }

            $sheetXml = @simplexml_load_string((string) $zip->getFromName('xl/worksheets/sheet1.xml'));
            if ($sheetXml === false || ! isset($sheetXml->sheetData)) {
                throw ValidationException::withMessages([
                    'import_file' => 'Sai định dạng file .xlsx',
                ]);
            }

            $rows = [];
            foreach ($sheetXml->sheetData->row as $row) {
                $rowData = [];
                $sequentialIndex = 0;

                foreach ($row->c as $cell) {
                    $ref = (string) ($cell['r'] ?? '');
                    $colIndex = $ref !== '' ? $this->cellRefToColumnIndex($ref) : $sequentialIndex;
                    $sequentialIndex = $colIndex + 1;

                    while (count($rowData) < $colIndex) {
                        $rowData[] = '';
                    }

                    $type = (string) ($cell['t'] ?? '');
                    if ($type === 's') {
                        $idx = (int) $cell->v;
                        $value = $sharedStrings[$idx] ?? '';
                    } elseif ($type === 'inlineStr') {
                        $value = isset($cell->is) ? $this->extractSharedString($cell->is) : '';
                    } else {
                        $value = (string) ($cell->v ?? '');
                    }

                    $rowData[$colIndex] = trim($value);
                }

                $rows[] = $rowData;
            }

            return $rows;
        } finally {
            $zip->close();
        }
    }

    private function extractSharedString(\SimpleXMLElement $node): string
    {
        if (isset($node->t)) {
            return (string) $node->t;
        }

        $text = '';
        if (isset($node->r)) {
            foreach ($node->r as $run) {
                $text .= (string) ($run->t ?? '');
            }
        }

        return $text;
    }

    /**
     * @param  array<int, string>  $headerRow
     * @return array{code?: int, email?: int, name?: int, role?: int}
     *
     * @throws ValidationException
     */
    private function resolveHeaderColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $cell) {
            $canonical = $this->canonicalKey($this->normalizeHeader($cell));
            if (in_array($canonical, ['code', 'email', 'name', 'role'], true) && ! isset($map[$canonical])) {
                $map[$canonical] = $index;
            }
        }

        $hasCode = array_key_exists('code', $map);
        $hasProfileColumns = array_key_exists('email', $map)
            && (array_key_exists('name', $map) || array_key_exists('role', $map));

        if (! $hasCode && ! $hasProfileColumns) {
            throw ValidationException::withMessages([
                'import_file' => 'Không có cột mã (ma / id) hoặc bộ cột (name, email, role) trong file Excel.',
            ]);
        }

        return $map;
    }

    private function hasAnyNonEmptyCell(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return true;
            }
        }

        return false;
    }

    private function normalizeHeader(string $value): string
    {
        $clean = str_replace("\xEF\xBB\xBF", '', $value);

        return trim(preg_replace('/_+/', '_', preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($clean)))), '_');
    }

    private function canonicalKey(string $key): string
    {
        return match ($key) {
            'ma', 'id', 'ma_tai_khoan', 'ma_thanh_vien', 'user_id', 'code' => 'code',
            'email', 'mail', 'e_mail', 'email_username' => 'email',
            'name', 'ten', 'ho_ten', 'ho_va_ten' => 'name',
            'role', 'vai_tro' => 'role',
            default => $key,
        };
    }

    private function cellRefToColumnIndex(string $ref): int
    {
        if (! preg_match('/^([A-Z]+)/i', $ref, $matches)) {
            return 0;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        for ($i = 0; $i < strlen($letters); $i++) {
            $index = $index * 26 + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }
}

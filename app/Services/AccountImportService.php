<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use ZipArchive;

/**
 * [M1 - Người 1] Quy trình 2.1.2: tạo tài khoản lẻ, import Excel (.xlsx) xem trước và tạo hàng loạt.
 */
class AccountImportService
{
    public const ROLE_MAP = [
        'admin' => 1,
        'teacher' => 2,
        'ta' => 3,
        'assistant' => 3,
        'student' => 4,
    ];

    public function createSingleAccount(array $data): User
    {
        $email = strtolower(trim((string) $data['email']));
        $role = $this->normalizeRole((string) ($data['role'] ?? ''));

        if ($role === null) {
            throw ValidationException::withMessages([
                'role' => 'Vai trò không hợp lệ.',
            ]);
        }

        return User::create([
            'name' => trim((string) $data['name']),
            'email' => $email,
            'role_id' => self::ROLE_MAP[$role],
            'password' => Hash::make($email),
            'status' => User::STATUS_ACTIVE,
        ]);
    }

    /**
     * Tạo file Excel mẫu (.xlsx) lưu tạm để Admin tải về.
     */
    public function generateSampleXlsx(): string
    {
        $rows = [
            ['name', 'email', 'role'],
            ['Nguyễn Văn Học Viên', 'hocvien.mau@example.com', 'student'],
            ['Trần Thị Giảng Viên', 'giangvien.mau@example.com', 'teacher'],
            ['Lê Văn Trợ Lý', 'troly.mau@example.com', 'ta'],
        ];

        return $this->buildXlsxFile($rows);
    }

    /**
     * Tạo file .xlsx hợp lệ từ mảng các dòng (dùng ZipArchive thuần PHP).
     *
     * @param  array<int, array<int, string>>  $rows
     */
    public function buildXlsxFile(array $rows): string
    {
        $tempBase = tempnam(sys_get_temp_dir(), 'lms_xlsx_');
        $xlsxPath = $tempBase . '.xlsx';
        @unlink($tempBase);

        $zip = new ZipArchive();
        if ($zip->open($xlsxPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new \RuntimeException('Không thể tạo file Excel mẫu.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '</Types>');

        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');

        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="TaiKhoan" sheetId="1" r:id="rId1"/></sheets>'
            . '</workbook>');

        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '</Relationships>');

        $sheetRowsXml = '';
        foreach ($rows as $rowIndex => $row) {
            $excelRow = $rowIndex + 1;
            $cellsXml = '';
            foreach (array_values($row) as $colIndex => $cellValue) {
                $colLetter = $this->columnIndexToLetter($colIndex);
                $escaped = htmlspecialchars((string) $cellValue, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cellsXml .= "<c r=\"{$colLetter}{$excelRow}\" t=\"inlineStr\"><is><t>{$escaped}</t></is></c>";
            }
            $sheetRowsXml .= "<row r=\"{$excelRow}\">{$cellsXml}</row>";
        }

        $zip->addFromString('xl/worksheets/sheet1.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $sheetRowsXml . '</sheetData>'
            . '</worksheet>');

        $zip->close();

        return $xlsxPath;
    }

    /**
     * Đọc file .xlsx, kiểm tra cấu trúc cột (HĐ13) và trả về danh sách xem trước kèm lỗi từng dòng (HĐ14).
     *
     * @throws ValidationException
     */
    public function parseAndValidatePreview(UploadedFile $file): array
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

        $headerRow = $rows[0];
        $columnMap = $this->resolveHeaderColumns($headerRow);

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

            $rawRows[] = [
                'name' => trim((string) ($row[$columnMap['name']] ?? '')),
                'email' => trim((string) ($row[$columnMap['email']] ?? '')),
                'role' => trim((string) ($row[$columnMap['role']] ?? '')),
            ];
        }

        if (empty($rawRows)) {
            throw ValidationException::withMessages([
                'import_file' => 'File Excel chưa có dòng dữ liệu nào để nhập.',
            ]);
        }

        return $this->validatePreviewRows($rawRows);
    }

    /**
     * Kiểm tra hợp lệ từng dòng trong danh sách xem trước / xác nhận tạo.
     *
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array<int, array{id: int, name: string, email: string, password: string, role: string, errors: array<int, string>}>
     */
    public function validatePreviewRows(array $rawRows): array
    {
        $nextId = ((int) User::max('id')) + 1;
        $prepared = [];
        $emailCounts = [];
        $emailsToCheck = [];

        foreach ($rawRows as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            $email = strtolower(trim((string) ($row['email'] ?? '')));
            $roleInput = trim((string) ($row['role'] ?? ''));
            $assignedId = isset($row['id']) && is_numeric($row['id']) ? (int) $row['id'] : $nextId++;

            if ($email !== '') {
                $emailCounts[$email] = ($emailCounts[$email] ?? 0) + 1;
                if (filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $emailsToCheck[] = $email;
                }
            }

            $prepared[] = [
                'id' => $assignedId,
                'name' => $name,
                'email' => $email,
                'role_input' => $roleInput,
            ];
        }

        $existingEmails = [];
        if (! empty($emailsToCheck)) {
            $existingEmails = User::whereIn('email', array_values(array_unique($emailsToCheck)))
                ->pluck('email')
                ->map(fn ($e) => strtolower((string) $e))
                ->all();
        }

        $result = [];
        foreach ($prepared as $row) {
            $errors = [];
            $name = $row['name'];
            $email = $row['email'];
            $roleInput = $row['role_input'];
            $normalizedRole = $this->normalizeRole($roleInput);

            if ($name === '' || $email === '' || $roleInput === '') {
                $errors[] = 'Thông tin bị thiếu';
            }

            if ($email !== '' && ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $errors[] = 'Email sai định dạng';
            }

            if ($roleInput !== '' && $normalizedRole === null) {
                $errors[] = 'Vai trò không hợp lệ';
            }

            if ($email !== '' && in_array($email, $existingEmails, true)) {
                $errors[] = 'Email đã tồn tại trong hệ thống';
            }

            if ($email !== '' && ($emailCounts[$email] ?? 0) > 1) {
                $errors[] = 'Email bị trùng lặp trong danh sách';
            }

            $result[] = [
                'id' => $row['id'],
                'name' => $name,
                'email' => $email,
                'password' => $email,
                'role' => $normalizedRole ?? $roleInput,
                'errors' => array_values(array_unique($errors)),
            ];
        }

        return $result;
    }

    /**
     * Xác nhận tạo hàng loạt từ danh sách đã xem trước/chỉnh sửa.
     *
     * @param  array<int, array<string, mixed>>  $rawRows
     * @return array{ok: bool, rows?: array<int, array<string, mixed>>, count?: int}
     */
    public function createBulkAccounts(array $rawRows): array
    {
        $validatedRows = $this->validatePreviewRows($rawRows);

        if (empty($validatedRows)) {
            return ['ok' => false, 'rows' => []];
        }

        foreach ($validatedRows as $row) {
            if (! empty($row['errors'])) {
                return ['ok' => false, 'rows' => $validatedRows];
            }
        }

        DB::transaction(function () use ($validatedRows) {
            foreach ($validatedRows as $row) {
                $this->createSingleAccount($row);
            }
        });

        return [
            'ok' => true,
            'count' => count($validatedRows),
        ];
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
     * @return array{name: int, email: int, role: int}
     *
     * @throws ValidationException
     */
    private function resolveHeaderColumns(array $headerRow): array
    {
        $map = [];
        foreach ($headerRow as $index => $cell) {
            $canonical = $this->canonicalKey($this->normalizeHeader($cell));
            if (in_array($canonical, ['name', 'email', 'role'], true) && ! isset($map[$canonical])) {
                $map[$canonical] = $index;
            }
        }

        $requiredLabels = [
            'email' => "Cột 'email' không hợp lệ.",
            'name' => "Cột 'name' (Họ tên) không hợp lệ.",
            'role' => "Cột 'role' (Vai trò) không hợp lệ.",
        ];

        foreach ($requiredLabels as $key => $message) {
            if (! array_key_exists($key, $map)) {
                throw ValidationException::withMessages([
                    'import_file' => $message,
                ]);
            }
        }

        return [
            'name' => $map['name'],
            'email' => $map['email'],
            'role' => $map['role'],
        ];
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
        return trim(preg_replace('/_+/', '_', preg_replace('/[^a-z0-9]+/', '_', Str::lower(Str::ascii($value)))), '_');
    }

    private function canonicalKey(string $key): string
    {
        return match ($key) {
            'name', 'ten', 'ho_ten', 'ho_va_ten' => 'name',
            'email', 'mail', 'e_mail', 'username', 'email_username' => 'email',
            'role', 'vai_tro' => 'role',
            default => $key,
        };
    }

    private function normalizeRole(string $roleRaw): ?string
    {
        return match (Str::lower(trim($roleRaw))) {
            'student', 'hoc_vien', 'hoc vien', 'học viên', 'hv' => 'student',
            'teacher', 'giang_vien', 'giang vien', 'giảng viên', 'giao_vien', 'giao vien', 'giáo viên', 'gv' => 'teacher',
            'ta', 'assistant', 'tro_ly', 'tro ly', 'trợ lý', 'tro_giang', 'tro giang', 'trợ giảng', 'tro ly lop hoc', 'trợ lý lớp học' => 'ta',
            'admin', 'quan_tri_vien', 'quan tri vien', 'quản trị viên' => 'admin',
            default => null,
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

    private function columnIndexToLetter(int $index): string
    {
        $letter = '';
        $num = $index + 1;
        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod) . $letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }
}

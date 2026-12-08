<?php

namespace App\Services;

use App\Models\Skill;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SimpleXMLElement;
use ZipArchive;

/**
 * [M3 - Người 3] Quy trình 2.1.10: đọc và tạo file Excel (.xlsx) mẫu gồm 2 sheet ("Đoạn văn" và "Câu hỏi").
 */
class ExamExcelService
{
    public const PASSAGE_HEADERS = [
        'Mã đoạn',
        'Kỹ năng',
        'Phần thi',
        'Tiêu đề',
        'Nội dung',
        'File đính kèm',
    ];

    public const QUESTION_HEADERS = [
        'STT câu hỏi',
        'Mã đoạn',
        'Dạng câu hỏi',
        'Nội dung câu hỏi',
        'File đính kèm',
        'Phương án A',
        'Phương án B',
        'Phương án C',
        'Phương án D',
        'Đáp án đúng',
        'STT Ô trống',
        'Từ khóa đáp án',
        'Giới hạn TG ghi âm',
        'Điểm số',
    ];

    /**
     * Đọc file Excel (.xlsx), kiểm tra định dạng file và cấu trúc cột 2 sheet.
     *
     * @return array{passages: array<int, array<string, mixed>>, questions: array<int, array<string, mixed>>}
     */
    public function parseUploadedFile(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        if (! $path || ! is_file($path)) {
            throw ValidationException::withMessages([
                'excel_file' => 'Không thể đọc tệp Excel vừa tải lên.',
            ]);
        }

        $sheets = $this->readXlsxSheets($path);

        $passageRows = $this->findSheetRows($sheets, ['doan van', 'đoạn văn']);
        if ($passageRows === null) {
            throw ValidationException::withMessages([
                'excel_file' => 'File tải lên sai định dạng cột mẫu, vui lòng tải lại file đúng mẫu (thiếu sheet "Đoạn văn").',
            ]);
        }

        $questionRows = $this->findSheetRows($sheets, ['cau hoi', 'câu hỏi']);
        if ($questionRows === null) {
            throw ValidationException::withMessages([
                'excel_file' => 'File tải lên sai định dạng cột mẫu, vui lòng tải lại file đúng mẫu (thiếu sheet "Câu hỏi").',
            ]);
        }

        $this->assertHeadersMatch(
            $passageRows[0] ?? [],
            self::PASSAGE_HEADERS,
            'Đoạn văn'
        );
        $this->assertHeadersMatch(
            $questionRows[0] ?? [],
            self::QUESTION_HEADERS,
            'Câu hỏi'
        );

        $passageDataRows = $this->filterNonEmptyRows(array_slice($passageRows, 1));
        $questionDataRows = $this->filterNonEmptyRows(array_slice($questionRows, 1));

        if ($passageDataRows === []) {
            throw ValidationException::withMessages([
                'excel_file' => 'Sheet "Đoạn văn" chưa có dữ liệu. Vui lòng thêm ít nhất 1 đoạn văn.',
            ]);
        }

        if ($questionDataRows === []) {
            throw ValidationException::withMessages([
                'excel_file' => 'Sheet "Câu hỏi" chưa có dữ liệu. Vui lòng thêm ít nhất 1 câu hỏi.',
            ]);
        }

        $skillMap = $this->buildSkillMap();
        $passages = [];
        $codeToOrder = [];

        foreach ($passageDataRows as $idx => $row) {
            $order = $idx + 1;
            $code = trim((string) ($row[0] ?? ''));
            $skillRaw = trim((string) ($row[1] ?? ''));
            $section = $this->normalizeSection(trim((string) ($row[2] ?? '')));
            $title = trim((string) ($row[3] ?? ''));
            $content = trim((string) ($row[4] ?? ''));
            $filePath = trim((string) ($row[5] ?? ''));

            if ($code !== '') {
                $codeKey = mb_strtolower($code);
                if (! isset($codeToOrder[$codeKey])) {
                    $codeToOrder[$codeKey] = $order;
                }
            }

            $passages[] = [
                'order'     => $order,
                'code'      => $code,
                'skill_id'  => $this->resolveSkillId($skillRaw, $skillMap),
                'section'   => $section,
                'title'     => $title,
                'content'   => $content,
                'file_path' => $filePath,
            ];
        }

        $questions = [];
        $nextQuestionNumber = 1;
        foreach ($questionDataRows as $row) {
            $numberRaw = trim((string) ($row[0] ?? ''));
            $passageCode = trim((string) ($row[1] ?? ''));
            $typeRaw = trim((string) ($row[2] ?? ''));
            $text = trim((string) ($row[3] ?? ''));
            $filePath = trim((string) ($row[4] ?? ''));
            $optA = trim((string) ($row[5] ?? ''));
            $optB = trim((string) ($row[6] ?? ''));
            $optC = trim((string) ($row[7] ?? ''));
            $optD = trim((string) ($row[8] ?? ''));
            $correctRaw = trim((string) ($row[9] ?? ''));
            $blankOrderRaw = trim((string) ($row[10] ?? ''));
            $keywordRaw = trim((string) ($row[11] ?? ''));
            $recordingRaw = trim((string) ($row[12] ?? ''));
            $pointsRaw = str_replace(',', '.', trim((string) ($row[13] ?? '')));

            $qNumber = ($numberRaw !== '' && is_numeric($numberRaw) && (int) $numberRaw > 0)
                ? (int) $numberRaw
                : $nextQuestionNumber;
            $nextQuestionNumber = max($nextQuestionNumber, $qNumber) + 1;

            $type = $this->normalizeQuestionType($typeRaw);
            $passageOrder = $passageCode !== '' ? ($codeToOrder[mb_strtolower($passageCode)] ?? null) : null;

            $correct = null;
            if ($type === 'trac_nghiem') {
                $correct = strtoupper($correctRaw);
            } elseif ($type === 'dung_sai') {
                $correct = $this->normalizeTrueFalse($correctRaw);
            }

            [$keywords, $keywordsError] = $this->parseKeywords($type, $blankOrderRaw, $keywordRaw);

            $questions[] = [
                'number'             => $qNumber,
                'passage_code'       => $passageCode,
                'passage_order'      => $passageOrder,
                'type'               => $type,
                'text'               => $text,
                'file_path'          => $filePath,
                'options'            => [
                    'A' => $optA,
                    'B' => $optB,
                    'C' => $optC,
                    'D' => $optD,
                ],
                'correct'            => $correct,
                'keywords'           => $keywords,
                'keywords_error'     => $keywordsError,
                'max_recording_time' => $recordingRaw !== '' ? (is_numeric($recordingRaw) ? (int) $recordingRaw : $recordingRaw) : null,
                'points'             => $pointsRaw !== '' && is_numeric($pointsRaw) ? (float) $pointsRaw : ($pointsRaw === '' ? null : $pointsRaw),
            ];
        }

        return [
            'passages'  => $passages,
            'questions' => $questions,
        ];
    }

    /**
     * Tạo file Excel (.xlsx) mẫu gồm 2 sheet ("Đoạn văn" và "Câu hỏi").
     */
    public function generateSampleXlsx(): string
    {
        $passageRows = [
            self::PASSAGE_HEADERS,
            ['R1', 'Reading', 'Passage 1', 'Urban Farming', 'Urban agriculture helps cities produce fresh vegetables locally while reducing transport emissions.', ''],
            ['L1', 'Listening', 'Part 1', 'Library Registration', 'Transcript: Welcome to the city library. Please fill out the registration form.', 'https://example.com/audio/listening-part1.mp3'],
            ['W1', 'Writing', 'Task 1', 'Line Graph Comparison', 'The chart below shows internet usage by age group between 2015 and 2025.', 'https://example.com/images/writing-task1.png'],
            ['S1', 'Speaking', 'Part 1', 'Daily Routine', 'Let us talk about your daily routine and free time activities.', ''],
        ];

        $questionRows = [
            self::QUESTION_HEADERS,
            ['1', 'R1', 'Trắc nghiệm', 'What is the main benefit of urban agriculture mentioned in the passage?', '', 'Lower transport emissions', 'Higher building costs', 'More traffic jams', 'Less green space', 'A', '', '', '', '1'],
            ['2', 'R1', 'True/False', 'Urban agriculture increases food transportation distances.', '', '', '', '', '', 'False', '', '', '', '1'],
            ['3', 'L1', 'Điền từ', 'Visitors must complete a ______ form to register at the library.', '', '', '', '', '', '', '1', 'registration', '', '1'],
            ['4', 'W1', 'Viết', 'Summarize the information by selecting and reporting the main features of the chart.', '', '', '', '', '', '', '', '', '', '5'],
            ['5', 'S1', 'Nói', 'What do you usually do in the morning before studying or working?', '', '', '', '', '', '', '', '', '120', '3'],
        ];

        return $this->buildXlsxBinary([
            'Đoạn văn' => $passageRows,
            'Câu hỏi'  => $questionRows,
        ]);
    }

    /**
     * @return array<string, array<int, array<int, string>>>
     */
    private function readXlsxSheets(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw ValidationException::withMessages([
                'excel_file' => 'File không đúng định dạng (không thể mở tệp Excel .xlsx).',
            ]);
        }

        $workbookXmlStr = $zip->getFromName('xl/workbook.xml');
        $relsXmlStr = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbookXmlStr === false || $relsXmlStr === false) {
            $zip->close();
            throw ValidationException::withMessages([
                'excel_file' => 'File không đúng định dạng (thiếu cấu trúc workbook Excel .xlsx).',
            ]);
        }

        $sharedStrings = $this->readSharedStrings($zip);
        $rels = $this->readWorkbookRels($relsXmlStr);

        $workbook = @simplexml_load_string($workbookXmlStr);
        if (! $workbook || ! isset($workbook->sheets->sheet)) {
            $zip->close();
            throw ValidationException::withMessages([
                'excel_file' => 'File không đúng định dạng (không đọc được danh sách sheet).',
            ]);
        }

        $sheets = [];
        foreach ($workbook->sheets->sheet as $sheetNode) {
            $name = (string) $sheetNode['name'];
            $attrs = $sheetNode->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
            $rId = (string) ($attrs['id'] ?? '');
            $target = $rels[$rId] ?? null;

            if (! $target) {
                continue;
            }

            $targetPath = ltrim($target, '/');
            if (! str_starts_with($targetPath, 'xl/')) {
                $targetPath = 'xl/' . $targetPath;
            }

            $sheetXmlStr = $zip->getFromName($targetPath);
            if ($sheetXmlStr === false) {
                continue;
            }

            $sheets[$name] = $this->parseSheetXml($sheetXmlStr, $sharedStrings);
        }

        $zip->close();

        return $sheets;
    }

    /**
     * @return array<int, string>
     */
    private function readSharedStrings(ZipArchive $zip): array
    {
        $xmlStr = $zip->getFromName('xl/sharedStrings.xml');
        if ($xmlStr === false) {
            return [];
        }

        $xml = @simplexml_load_string($xmlStr);
        if (! $xml) {
            return [];
        }

        $strings = [];
        foreach ($xml->si as $si) {
            if (isset($si->t)) {
                $strings[] = (string) $si->t;
                continue;
            }
            $text = '';
            foreach ($si->r as $run) {
                $text .= (string) $run->t;
            }
            $strings[] = $text;
        }

        return $strings;
    }

    /**
     * @return array<string, string>
     */
    private function readWorkbookRels(string $relsXmlStr): array
    {
        $xml = @simplexml_load_string($relsXmlStr);
        if (! $xml) {
            return [];
        }

        $map = [];
        foreach ($xml->Relationship as $rel) {
            $id = (string) $rel['Id'];
            $target = (string) $rel['Target'];
            $map[$id] = $target;
        }

        return $map;
    }

    /**
     * @param array<int, string> $sharedStrings
     * @return array<int, array<int, string>>
     */
    private function parseSheetXml(string $sheetXmlStr, array $sharedStrings): array
    {
        $xml = @simplexml_load_string($sheetXmlStr);
        if (! $xml || ! isset($xml->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($xml->sheetData->row as $row) {
            $rowValues = [];
            $maxCol = -1;
            $fallbackCol = 0;

            foreach ($row->c as $cell) {
                $ref = (string) $cell['r'];
                $col = $ref !== '' ? $this->columnIndexFromRef($ref) : $fallbackCol;
                $fallbackCol = $col + 1;
                $maxCol = max($maxCol, $col);
                $rowValues[$col] = $this->extractCellValue($cell, $sharedStrings);
            }

            if ($maxCol >= 0) {
                $denseRow = [];
                for ($c = 0; $c <= $maxCol; $c++) {
                    $denseRow[$c] = $rowValues[$c] ?? '';
                }
                $rows[] = $denseRow;
            }
        }

        return $rows;
    }

    private function extractCellValue(SimpleXMLElement $cell, array $sharedStrings): string
    {
        $type = (string) $cell['t'];

        if ($type === 's') {
            return trim((string) ($sharedStrings[(int) $cell->v] ?? ''));
        }

        if ($type === 'inlineStr') {
            if (isset($cell->is->t)) {
                return trim((string) $cell->is->t);
            }
            $text = '';
            if (isset($cell->is->r)) {
                foreach ($cell->is->r as $run) {
                    $text .= (string) $run->t;
                }
            }

            return trim($text);
        }

        return trim((string) $cell->v);
    }

    private function columnIndexFromRef(string $ref): int
    {
        preg_match('/^[A-Z]+/i', $ref, $matches);
        $letters = strtoupper($matches[0] ?? 'A');
        $index = 0;
        foreach (str_split($letters) as $letter) {
            $index = ($index * 26) + (ord($letter) - 64);
        }

        return max(0, $index - 1);
    }

    private function findSheetRows(array $sheets, array $candidates): ?array
    {
        $normalizedCandidates = array_map(fn ($name) => $this->normalizeText($name), $candidates);

        foreach ($sheets as $sheetName => $rows) {
            if (in_array($this->normalizeText((string) $sheetName), $normalizedCandidates, true)) {
                return $rows;
            }
        }

        return null;
    }

    private function assertHeadersMatch(array $actualRow, array $expectedHeaders, string $sheetName): void
    {
        $missing = [];
        foreach ($expectedHeaders as $index => $expected) {
            $actual = $actualRow[$index] ?? '';
            if ($this->normalizeText((string) $actual) !== $this->normalizeText($expected)) {
                $missing[] = 'Cột ' . ($index + 1) . " phải là \"{$expected}\"";
            }
        }

        if ($missing !== []) {
            throw ValidationException::withMessages([
                'excel_file' => "File tải lên sai định dạng cột mẫu, vui lòng tải lại file đúng mẫu. Sheet \"{$sheetName}\": " . implode('; ', array_slice($missing, 0, 5)) . '.',
            ]);
        }
    }

    private function filterNonEmptyRows(array $rows): array
    {
        return array_values(array_filter($rows, function ($row) {
            foreach ($row as $cell) {
                if (trim((string) $cell) !== '') {
                    return true;
                }
            }

            return false;
        }));
    }

    private function buildSkillMap(): array
    {
        $skills = Skill::pluck('id', 'name')->all();
        $map = [];
        foreach ($skills as $name => $id) {
            $map[$this->normalizeText((string) $name)] = (int) $id;
        }

        return $map;
    }

    private function resolveSkillId(string $raw, array $skillMap): ?int
    {
        $normalized = $this->normalizeText($raw);
        $canonical = match ($normalized) {
            'listening', 'nghe' => 'listening',
            'reading', 'doc' => 'reading',
            'writing', 'viet' => 'writing',
            'speaking', 'noi' => 'speaking',
            default => $normalized,
        };

        return $skillMap[$canonical] ?? null;
    }

    private function normalizeSection(string $raw): string
    {
        $clean = preg_replace('/\s+/', ' ', trim($raw)) ?? '';
        $lower = mb_strtolower($clean);

        return match (true) {
            $lower === 'chung' => 'Chung',
            preg_match('/^part\s*([1-4])$/i', $clean, $m) === 1 => 'Part ' . $m[1],
            preg_match('/^passage\s*([1-3])$/i', $clean, $m) === 1 => 'Passage ' . $m[1],
            preg_match('/^task\s*([1-2])$/i', $clean, $m) === 1 => 'Task ' . $m[1],
            default => $clean,
        };
    }

    private function normalizeQuestionType(string $raw): string
    {
        $normalized = $this->normalizeText($raw);

        return match ($normalized) {
            'trac nghiem', 'trac_nghiem', 'multiple choice', 'multiple_choice' => 'trac_nghiem',
            'dung/sai', 'dung sai', 'dung_sai', 'true/false', 'true false' => 'dung_sai',
            'dien tu', 'dien_tu', 'fill blank', 'fill_blank' => 'dien_tu',
            'viet', 'tu luan', 'writing', 'essay' => 'writing',
            'noi', 'noi (ghi am)', 'ghi am', 'speaking' => 'speaking',
            default => $raw,
        };
    }

    private function normalizeTrueFalse(string $raw): ?string
    {
        return match ($this->normalizeText($raw)) {
            'dung', 'true', 'a' => 'True',
            'sai', 'false', 'b' => 'False',
            default => $raw !== '' ? $raw : null,
        };
    }

    /**
     * @return array{0: array<int, string>, 1: ?string}
     */
    private function parseKeywords(string $type, string $blankOrderRaw, string $keywordRaw): array
    {
        if ($type !== 'dien_tu') {
            return [[], null];
        }

        if ($blankOrderRaw === '' || $keywordRaw === '') {
            return [[], null];
        }

        $orders = array_values(array_filter(
            preg_split('/[\s,;|]+/', $blankOrderRaw) ?: [],
            fn ($v) => trim((string) $v) !== ''
        ));

        $delimiter = str_contains($keywordRaw, "\n") ? "\n"
            : (str_contains($keywordRaw, ';') ? ';'
            : (str_contains($keywordRaw, '|') ? '|' : null));

        $words = $delimiter !== null
            ? array_map('trim', explode($delimiter, $keywordRaw))
            : [trim($keywordRaw)];

        $words = array_values(array_filter($words, fn ($w) => $w !== ''));

        if (count($orders) !== count($words)) {
            return [[], 'Số lượng STT Ô trống và Từ khóa đáp án không khớp nhau.'];
        }

        $keywords = [];
        foreach ($orders as $idx => $order) {
            if (! is_numeric($order) || (int) $order <= 0) {
                return [[], 'STT ô trống phải là số nguyên dương (1, 2, 3...).'];
            }
            $keywords[(int) $order] = $words[$idx];
        }

        return [$keywords, null];
    }

    private function normalizeText(string $value): string
    {
        $ascii = Str::ascii(trim($value));
        $ascii = preg_replace('/\s+/', ' ', $ascii) ?? '';

        return Str::lower($ascii);
    }

    /**
     * Tạo nội dung nhị phân XLSX chuẩn với nhiều sheet (dùng inlineStr).
     *
     * @param array<string, array<int, array<int, string>>> $sheetsData
     */
    private function buildXlsxBinary(array $sheetsData): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'exam_xlsx_');
        if ($tmpFile === false) {
            throw new \RuntimeException('Không thể tạo file tạm cho Excel mẫu.');
        }

        $zip = new ZipArchive();
        if ($zip->open($tmpFile, ZipArchive::OVERWRITE) !== true) {
            @unlink($tmpFile);
            throw new \RuntimeException('Không thể ghi file Excel mẫu.');
        }

        $zip->addFromString('[Content_Types].xml', $this->contentTypesXml(count($sheetsData)));
        $zip->addFromString('_rels/.rels', $this->rootRelsXml());
        $zip->addFromString('xl/workbook.xml', $this->workbookXml(array_keys($sheetsData)));
        $zip->addFromString('xl/_rels/workbook.xml.rels', $this->workbookRelsXml(count($sheetsData)));
        $zip->addFromString('xl/styles.xml', $this->stylesXml());

        $index = 1;
        foreach ($sheetsData as $rows) {
            $zip->addFromString("xl/worksheets/sheet{$index}.xml", $this->worksheetXml($rows));
            $index++;
        }

        $zip->close();

        $binary = (string) file_get_contents($tmpFile);
        @unlink($tmpFile);

        return $binary;
    }

    private function contentTypesXml(int $sheetCount): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . $overrides
            . '</Types>';
    }

    private function rootRelsXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>';
    }

    /**
     * @param array<int, string> $sheetNames
     */
    private function workbookXml(array $sheetNames): string
    {
        $sheetsXml = '';
        foreach (array_values($sheetNames) as $idx => $name) {
            $id = $idx + 1;
            $escaped = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetsXml .= '<sheet name="' . $escaped . '" sheetId="' . $id . '" r:id="rId' . $id . '"/>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" '
            . 'xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $sheetsXml . '</sheets>'
            . '</workbook>';
    }

    private function workbookRelsXml(int $sheetCount): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';
        }
        $styleId = $sheetCount + 1;
        $rels .= '<Relationship Id="rId' . $styleId . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>';

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . $rels
            . '</Relationships>';
    }

    private function stylesXml(): string
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2">'
            . '<font><sz val="11"/><name val="Calibri"/></font>'
            . '<font><b/><sz val="11"/><name val="Calibri"/></font>'
            . '</fonts>'
            . '<fills count="2"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2">'
            . '<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/>'
            . '</cellXfs>'
            . '</styleSheet>';
    }

    /**
     * @param array<int, array<int, string>> $rows
     */
    private function worksheetXml(array $rows): string
    {
        $rowsXml = '';
        foreach (array_values($rows) as $rIdx => $row) {
            $rowNum = $rIdx + 1;
            $style = $rowNum === 1 ? ' s="1"' : '';
            $cellsXml = '';
            foreach (array_values($row) as $cIdx => $val) {
                $colRef = $this->colLetter($cIdx) . $rowNum;
                $escaped = htmlspecialchars((string) $val, ENT_XML1 | ENT_QUOTES, 'UTF-8');
                $cellsXml .= '<c r="' . $colRef . '"' . $style . ' t="inlineStr"><is><t xml:space="preserve">' . $escaped . '</t></is></c>';
            }
            $rowsXml .= '<row r="' . $rowNum . '">' . $cellsXml . '</row>';
        }

        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetData>' . $rowsXml . '</sheetData>'
            . '</worksheet>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(($n % 26) + 65) . $letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }
}

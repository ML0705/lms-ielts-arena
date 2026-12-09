<?php

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Controller;
use App\Http\Requests\Teacher\StoreExamExcelRequest;
use App\Http\Requests\Teacher\UpdateExamRequest;
use App\Models\Assignment;
use App\Models\Skill;
use App\Services\ExamExcelService;
use App\Services\QuestionImportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * [M3 - Người 3] Quy trình 2.1.10: Quản lý Ngân hàng đề (tạo từ Excel 2 sheet + Preview, sửa, xóa).
 */
class ExamController extends Controller
{
    private const PREVIEW_SESSION_KEY = 'exam_import_preview';

    public function __construct(
        private QuestionImportService $questionImport,
        private ExamExcelService $examExcel
    ) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $query = Assignment::with('user')
            ->withCount(['passages', 'questions', 'distributions']);

        if ($search !== '') {
            $numericId = ltrim(str_ireplace('BT', '', $search), '0');
            $query->where(function ($q) use ($search, $numericId) {
                $q->where('title', 'like', '%' . $search . '%')
                    ->orWhere('description', 'like', '%' . $search . '%');
                if ($numericId !== '' && ctype_digit($numericId)) {
                    $q->orWhere('id', (int) $numericId);
                }
            });
        }

        $exams = $query->orderByDesc('id')->paginate(10)->withQueryString();

        return view('teacher.exams.index', compact('exams', 'search'));
    }

    public function create()
    {
        $suggestedCode = $this->nextExamCode();
        $maxSizeMb = (int) ceil(((int) config('lms.upload.exam_excel_max_kb', 5120)) / 1024);

        return view('teacher.exams.create', compact('suggestedCode', 'maxSizeMb'));
    }

    public function downloadSample()
    {
        $binary = $this->examExcel->generateSampleXlsx();

        return response($binary, 200, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="mau-nhap-bai-tap-ielts.xlsx"',
        ]);
    }

    public function checkFile(Request $request): JsonResponse
    {
        $maxKb = (int) config('lms.upload.exam_excel_max_kb', 5120);
        $maxMb = (int) ceil($maxKb / 1024);

        $validator = Validator::make($request->all(), [
            'excel_file' => ['required', 'file', 'mimes:xlsx', 'max:' . $maxKb],
        ], [
            'excel_file.required' => 'Vui lòng chọn file Excel (.xlsx) theo mẫu để tải lên.',
            'excel_file.file'     => 'Tệp tải lên không hợp lệ.',
            'excel_file.mimes'    => 'File không đúng định dạng (chỉ hỗ trợ tệp Excel .xlsx).',
            'excel_file.max'      => "File vượt quá dung lượng cho phép (tối đa {$maxMb}MB).",
        ]);

        if ($validator->fails()) {
            return response()->json([
                'valid'   => false,
                'step'    => 'HĐ8',
                'message' => $validator->errors()->first('excel_file'),
            ], 422);
        }

        try {
            $parsed = $this->examExcel->parseUploadedFile($request->file('excel_file'));
        } catch (ValidationException $e) {
            $message = collect($e->errors())->flatten()->first()
                ?? 'File tải lên sai định dạng cột mẫu, vui lòng tải lại file đúng mẫu.';

            return response()->json([
                'valid'   => false,
                'step'    => str_contains($message, 'File không đúng định dạng') ? 'HĐ8' : 'HĐ9',
                'message' => $message,
            ], 422);
        }

        return response()->json([
            'valid'           => true,
            'passages_count'  => count($parsed['passages']),
            'questions_count' => count($parsed['questions']),
            'message'         => 'File và cấu trúc 2 sheet hợp lệ (' . count($parsed['passages']) . ' đoạn văn, ' . count($parsed['questions']) . ' câu hỏi).',
        ]);
    }

    public function preview(StoreExamExcelRequest $request)
    {
        $parsed = $this->examExcel->parseUploadedFile($request->file('excel_file'));
        $errors = $this->questionImport->validate($parsed['passages'], $parsed['questions']);

        session([
            self::PREVIEW_SESSION_KEY => [
                'title'       => trim((string) $request->validated('title')),
                'description' => $request->validated('description'),
                'file_name'   => $request->file('excel_file')->getClientOriginalName(),
                'passages'    => $parsed['passages'],
                'questions'   => $parsed['questions'],
                'errors'      => $errors,
            ],
        ]);

        return redirect()->route('teacher.exams.preview.show');
    }

    public function showPreview()
    {
        $preview = session(self::PREVIEW_SESSION_KEY);
        if (! is_array($preview)) {
            return redirect()
                ->route('teacher.exams.create')
                ->with('warning', 'Vui lòng tải lên tệp Excel bài tập trước khi xem trước.');
        }

        return view('teacher.exams.preview', [
            'suggestedCode'  => $this->nextExamCode(),
            'title'          => $preview['title'] ?? '',
            'description'    => $preview['description'] ?? '',
            'fileName'       => $preview['file_name'] ?? '',
            'passages'       => $preview['passages'] ?? [],
            'questions'      => $preview['questions'] ?? [],
            'previewErrors'  => $preview['errors'] ?? [],
            'skills'         => Skill::orderBy('id')->get(),
            'sectionBySkill' => QuestionImportService::SECTION_BY_SKILL,
            'questionTypes'  => QuestionImportService::QUESTION_TYPES,
        ]);
    }

    public function updatePreview(Request $request)
    {
        $validated = $request->validate([
            'title'       => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'passages'    => ['required', 'array', 'min:1'],
            'questions'   => ['required', 'array', 'min:1'],
        ], [
            'title.required'     => 'Vui lòng nhập tên bài tập.',
            'passages.required'  => 'Bài tập phải có ít nhất 1 đoạn văn.',
            'questions.required' => 'Bài tập phải có ít nhất 1 câu hỏi.',
        ]);

        $normalized = $this->questionImport->normalizeFormInput(
            $request->input('passages', []),
            $request->input('questions', [])
        );

        $errors = $this->questionImport->validate($normalized['passages'], $normalized['questions']);
        $previous = session(self::PREVIEW_SESSION_KEY, []);

        session([
            self::PREVIEW_SESSION_KEY => [
                'title'       => trim((string) $validated['title']),
                'description' => $validated['description'] ?? null,
                'file_name'   => $previous['file_name'] ?? 'Chỉnh sửa trực tiếp',
                'passages'    => $normalized['passages'],
                'questions'   => $normalized['questions'],
                'errors'      => $errors,
            ],
        ]);

        if ($errors === []) {
            return redirect()
                ->route('teacher.exams.preview.show')
                ->with('success', 'Dữ liệu đã được cập nhật và hoàn toàn hợp lệ. Bạn có thể xác nhận lưu bài tập.');
        }

        return redirect()
            ->route('teacher.exams.preview.show')
            ->with('warning', 'Đã cập nhật nội dung xem trước, vẫn còn lỗi ở các mục đánh dấu đỏ.');
    }

    public function store(Request $request)
    {
        $preview = session(self::PREVIEW_SESSION_KEY);
        if (! is_array($preview)) {
            return redirect()
                ->route('teacher.exams.create')
                ->with('warning', 'Phiên xem trước đã hết hạn, vui lòng tải lại tệp Excel.');
        }

        $title = trim((string) ($preview['title'] ?? ''));
        $description = $preview['description'] ?? null;
        $passages = $preview['passages'] ?? [];
        $questions = $preview['questions'] ?? [];

        if ($title === '') {
            return redirect()
                ->route('teacher.exams.preview.show')
                ->with('error', 'Tên bài tập không được để trống.');
        }

        $errors = $this->questionImport->validate($passages, $questions);
        if ($errors !== []) {
            $preview['errors'] = $errors;
            session([self::PREVIEW_SESSION_KEY => $preview]);

            return redirect()
                ->route('teacher.exams.preview.show')
                ->with('error', 'Dữ liệu vẫn còn lỗi, vui lòng chỉnh sửa trước khi xác nhận lưu.');
        }

        DB::transaction(function () use ($title, $description, $passages, $questions) {
            $assignment = Assignment::create([
                'title'       => $title,
                'description' => $description,
                'user_id'     => Auth::id(),
            ]);

            $this->questionImport->save($assignment, $passages, $questions);
        });

        session()->forget(self::PREVIEW_SESSION_KEY);

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Tạo bài tập thành công');
    }

    public function show($id)
    {
        $exam = Assignment::with([
            'user',
            'passages.skill',
            'passages.questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'passages.questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
            'questions.skill',
            'questions.options' => fn ($q) => $q->orderBy('option_letter'),
            'questions.keywords' => fn ($q) => $q->orderBy('blank_order'),
        ])->withCount('distributions')->findOrFail($id);

        $isAssigned = $exam->distributions_count > 0;
        $isCreator = (int) $exam->user_id === (int) Auth::id();
        $canModify = $isCreator && ! $isAssigned;

        return view('teacher.exams.show', compact('exam', 'isAssigned', 'isCreator', 'canModify'));
    }

    public function edit($id)
    {
        $exam = Assignment::withCount('distributions')->findOrFail($id);
        $this->authorizeModify($exam);

        $formData = $this->questionImport->exportForForm($exam);
        $passages = old('passages')
            ? $this->questionImport->normalizeFormInput(old('passages', []), [])['passages']
            : $formData['passages'];
        $questions = old('questions')
            ? $this->questionImport->normalizeFormInput(old('passages', $formData['passages']), old('questions', []))['questions']
            : $formData['questions'];

        return view('teacher.exams.edit', [
            'exam'           => $exam,
            'passages'       => $passages,
            'questions'      => $questions,
            'skills'         => Skill::orderBy('id')->get(),
            'sectionBySkill' => QuestionImportService::SECTION_BY_SKILL,
            'questionTypes'  => QuestionImportService::QUESTION_TYPES,
        ]);
    }

    public function update(UpdateExamRequest $request, $id)
    {
        $exam = Assignment::withCount('distributions')->findOrFail($id);
        $this->authorizeModify($exam);

        $normalized = $this->questionImport->normalizeFormInput(
            $request->input('passages', []),
            $request->input('questions', [])
        );

        $domainErrors = $this->questionImport->validate($normalized['passages'], $normalized['questions']);
        if ($domainErrors !== []) {
            return redirect()
                ->back()
                ->withInput()
                ->withErrors($domainErrors);
        }

        DB::transaction(function () use ($request, $exam, $normalized) {
            $exam->update([
                'title'       => trim((string) $request->validated('title')),
                'description' => $request->validated('description'),
            ]);

            $this->questionImport->replace($exam, $normalized['passages'], $normalized['questions']);
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Cập nhật bài tập thành công');
    }

    public function destroy($id)
    {
        $exam = Assignment::withCount('distributions')->findOrFail($id);
        $this->authorizeModify($exam);

        DB::transaction(function () use ($exam) {
            if ($exam->file_path) {
                Storage::disk('local')->delete($exam->file_path);
            }
            foreach ($exam->questions()->get() as $question) {
                $question->options()->delete();
                $question->keywords()->delete();
                $question->delete();
            }
            $exam->passages()->delete();
            $exam->delete();
        });

        return redirect()
            ->route('teacher.exams.index')
            ->with('success', 'Xóa bài tập thành công');
    }

    private function authorizeModify(Assignment $exam): void
    {
        if ($exam->distributions_count > 0) {
            abort(403, 'Bài tập đã giao, không thể sửa/xóa.');
        }

        if ((int) $exam->user_id !== (int) Auth::id()) {
            abort(403, 'Bạn không phải người tạo bài tập này, không thể sửa/xóa.');
        }
    }

    private function nextExamCode(): string
    {
        $nextId = ((int) Assignment::max('id')) + 1;

        return 'BT' . str_pad((string) $nextId, 4, '0', STR_PAD_LEFT);
    }
}

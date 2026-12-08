<?php

namespace Tests\Feature\M3;

use App\Models\Assignment;
use App\Models\AssignmentDistribution;
use App\Models\Passage;
use App\Models\Question;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;
use ZipArchive;

class ExamBankManagementTest extends TestCase
{
    private User $teacherA;
    private User $teacherB;
    private User $student;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createExamTestSchema();

        DB::table('roles')->insert([
            ['id' => 1, 'name' => 'admin', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'teacher', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'assistant', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'student', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('skills')->insert([
            ['id' => 1, 'name' => 'Listening', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Reading', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 3, 'name' => 'Writing', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 4, 'name' => 'Speaking', 'created_at' => now(), 'updated_at' => now()],
        ]);

        DB::table('assignment_types')->insert([
            ['id' => 1, 'name' => 'Bài tập về nhà', 'created_at' => now(), 'updated_at' => now()],
            ['id' => 2, 'name' => 'Bài tập trên lớp', 'created_at' => now(), 'updated_at' => now()],
        ]);

        $this->teacherA = $this->makeUser('Teacher A', 'teacher-a@test.local', 2);
        $this->teacherB = $this->makeUser('Teacher B', 'teacher-b@test.local', 2);
        $this->student = $this->makeUser('Student', 'student@test.local', 4);
    }

    public function test_index_enforces_creator_and_assigned_permissions_with_tooltips(): void
    {
        $unassignedA = Assignment::create(['title' => 'Đề A chưa giao', 'user_id' => $this->teacherA->id]);
        $assignedA = Assignment::create(['title' => 'Đề A đã giao', 'user_id' => $this->teacherA->id]);
        Assignment::create(['title' => 'Đề B chưa giao', 'user_id' => $this->teacherB->id]);

        AssignmentDistribution::create([
            'assignment_id'      => $assignedA->id,
            'assignment_type_id' => 1,
            'user_id'            => $this->teacherA->id,
            'open_time'          => now(),
            'close_time'         => now()->addDays(3),
            'max_attempts'       => 1,
            'status'             => 'Đang mở',
        ]);

        $response = $this->actingAs($this->teacherA)->get(route('teacher.exams.index'));

        $response->assertOk();
        $response->assertSee('+ Thêm bài tập');
        $response->assertSee('Đề A chưa giao');
        $response->assertSee('Đề A đã giao');
        $response->assertSee('Đề B chưa giao');
        $response->assertSee('Giao bài');
        $response->assertSee('Tải đề (PDF)');
        $response->assertSee('Tải đáp án (PDF)');
        $response->assertSee(route('teacher.exams.edit', $unassignedA->id));
        $response->assertSee('Bài tập đã giao, không thể sửa/xóa');
        $response->assertSee('Chỉ người tạo mới có thể sửa/xóa bài tập này');

        // Student không được vào Ngân hàng đề (CheckRole điều hướng về dashboard học viên)
        $this->actingAs($this->student)
            ->get(route('teacher.exams.index'))
            ->assertRedirect(route('student.dashboard'));
    }

    public function test_download_sample_and_import_preview_then_save_creates_passages_and_questions(): void
    {
        $sampleResponse = $this->actingAs($this->teacherA)->get(route('teacher.exams.sample'));
        $sampleResponse->assertOk();

        $xlsxBinary = $sampleResponse->getContent();
        $tmpPath = tempnam(sys_get_temp_dir(), 'sample_test_') . '.xlsx';
        file_put_contents($tmpPath, $xlsxBinary);

        try {
            $uploaded = new UploadedFile(
                $tmpPath,
                'mau-nhap-bai-tap-ielts.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $previewPost = $this->actingAs($this->teacherA)->post(route('teacher.exams.preview'), [
                'title'       => 'Đề IELTS Tổng hợp 4 kỹ năng',
                'description' => 'Mô tả đề thi thử',
                'excel_file'  => $uploaded,
            ]);

            $previewPost->assertRedirect(route('teacher.exams.preview.show'));

            $previewPage = $this->actingAs($this->teacherA)->get(route('teacher.exams.preview.show'));
            $previewPage->assertOk();
            $previewPage->assertSee('Dữ liệu trích xuất từ Excel hoàn toàn hợp lệ!');
            $previewPage->assertSee('Urban Farming');

            // Đảm bảo không lồng thẻ <form> trong trang Preview (form lưu phải tách biệt ngoài form cập nhật)
            $previewHtml = $previewPage->getContent();
            $this->assertSame(1, preg_match('/<form\b[^>]*id="preview-update-form"[^>]*>(.*?)<\/form>/s', $previewHtml, $formMatch));
            $this->assertStringNotContainsString('<form', $formMatch[1]);
            $this->assertStringContainsString('confirm-save-exam', $previewHtml);
            $this->assertStringContainsString('/teacher/exams', $previewHtml);

            $storeResponse = $this->actingAs($this->teacherA)->post(route('teacher.exams.store'));
            $storeResponse->assertRedirect(route('teacher.exams.index'));
            $storeResponse->assertSessionHas('success', 'Tạo bài tập thành công');

            $exam = Assignment::where('title', 'Đề IELTS Tổng hợp 4 kỹ năng')->first();
            $this->assertNotNull($exam);
            $this->assertSame($this->teacherA->id, $exam->user_id);
            $this->assertCount(4, $exam->passages);
            $this->assertCount(5, $exam->questions);

            $tfQuestion = $exam->questions()->where('question_type', 'dung_sai')->first();
            $this->assertNotNull($tfQuestion);
            $this->assertCount(2, $tfQuestion->options);
            $this->assertSame('False', $tfQuestion->options->firstWhere('is_correct', true)->option_content);

            $fillQuestion = $exam->questions()->where('question_type', 'dien_tu')->first();
            $this->assertNotNull($fillQuestion);
            $this->assertSame('registration', $fillQuestion->keywords->first()->correct_keyword);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_upload_rejects_invalid_format_oversize_and_wrong_columns(): void
    {
        // 1. Định dạng không phải xlsx
        $badFormat = UploadedFile::fake()->create('de.pdf', 50, 'application/pdf');
        $this->actingAs($this->teacherA)
            ->from(route('teacher.exams.create'))
            ->post(route('teacher.exams.preview'), [
                'title'      => 'Test bad format',
                'excel_file' => $badFormat,
            ])
            ->assertRedirect(route('teacher.exams.create'))
            ->assertSessionHasErrors('excel_file');

        // 2. Vượt quá dung lượng (5120 KB)
        $oversize = UploadedFile::fake()->create(
            'huge.xlsx',
            6000,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
        );
        $this->actingAs($this->teacherA)
            ->from(route('teacher.exams.create'))
            ->post(route('teacher.exams.preview'), [
                'title'      => 'Test oversize',
                'excel_file' => $oversize,
            ])
            ->assertRedirect(route('teacher.exams.create'))
            ->assertSessionHasErrors('excel_file');

        // 3. Sai cấu trúc cột
        $wrongColPath = $this->buildCustomXlsx([
            'Đoạn văn' => [
                ['Mã', 'Sai cột'],
                ['R1', 'Reading'],
            ],
            'Câu hỏi' => [
                ['STT', 'Nội dung'],
                ['1', 'Hello'],
            ],
        ]);

        try {
            $wrongColsFile = new UploadedFile(
                $wrongColPath,
                'wrong-cols.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($this->teacherA)
                ->from(route('teacher.exams.create'))
                ->post(route('teacher.exams.preview'), [
                    'title'      => 'Test wrong columns',
                    'excel_file' => $wrongColsFile,
                ])
                ->assertRedirect(route('teacher.exams.create'))
                ->assertSessionHasErrors('excel_file');
        } finally {
            @unlink($wrongColPath);
        }

        $this->assertDatabaseCount('assignments', 0);
    }

    public function test_ajax_check_file_validates_hd8_and_hd9_immediately(): void
    {
        // HĐ8 TH1: sai định dạng
        $badFormat = UploadedFile::fake()->create('btvn.pdf', 50, 'application/pdf');
        $this->actingAs($this->teacherA)
            ->postJson(route('teacher.exams.check_file'), ['excel_file' => $badFormat])
            ->assertStatus(422)
            ->assertJson(['valid' => false, 'step' => 'HĐ8']);

        // HĐ9 TH1: đúng .xlsx nhưng sai cột mẫu
        $wrongColPath = $this->buildCustomXlsx([
            'Đoạn văn' => [['Sai', 'Cột'], ['R1', 'Reading']],
            'Câu hỏi'  => [['STT'], ['1']],
        ]);
        try {
            $wrongColsFile = new UploadedFile(
                $wrongColPath,
                'wrong.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            $this->actingAs($this->teacherA)
                ->postJson(route('teacher.exams.check_file'), ['excel_file' => $wrongColsFile])
                ->assertStatus(422)
                ->assertJson(['valid' => false, 'step' => 'HĐ9']);
        } finally {
            @unlink($wrongColPath);
        }

        // HĐ8 & HĐ9 TH2: hợp lệ
        $sampleBinary = $this->actingAs($this->teacherA)->get(route('teacher.exams.sample'))->getContent();
        $tmpPath = tempnam(sys_get_temp_dir(), 'ok_xlsx_') . '.xlsx';
        file_put_contents($tmpPath, $sampleBinary);
        try {
            $okFile = new UploadedFile(
                $tmpPath,
                'mau.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );
            $this->actingAs($this->teacherA)
                ->postJson(route('teacher.exams.check_file'), ['excel_file' => $okFile])
                ->assertOk()
                ->assertJson([
                    'valid'           => true,
                    'passages_count'  => 4,
                    'questions_count' => 5,
                ]);
        } finally {
            @unlink($tmpPath);
        }
    }

    public function test_preview_highlights_row_errors_blocks_save_and_allows_inline_fix(): void
    {
        $invalidRowsPath = $this->buildCustomXlsx([
            'Đoạn văn' => [
                ['Mã đoạn', 'Kỹ năng', 'Phần thi', 'Tiêu đề', 'Nội dung', 'File đính kèm'],
                ['R1', 'Reading', 'Passage 1', 'Missing content', '', ''],
            ],
            'Câu hỏi' => [
                ['STT câu hỏi', 'Mã đoạn', 'Dạng câu hỏi', 'Nội dung câu hỏi', 'File đính kèm', 'Phương án A', 'Phương án B', 'Phương án C', 'Phương án D', 'Đáp án đúng', 'STT Ô trống', 'Từ khóa đáp án', 'Giới hạn TG ghi âm', 'Điểm số'],
                ['', 'R1', 'Trắc nghiệm', 'Sample question', '', 'Opt A', 'Opt B', 'Opt C', '', '', '', '', '', '-1'],
                ['', 'UNKNOWN', 'Viết', 'Orphan question', '', '', '', '', '', '', '', '', '', '1'],
            ],
        ]);

        try {
            $file = new UploadedFile(
                $invalidRowsPath,
                'invalid-rows.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true
            );

            $this->actingAs($this->teacherA)->post(route('teacher.exams.preview'), [
                'title'      => 'Đề có lỗi',
                'excel_file' => $file,
            ])->assertRedirect(route('teacher.exams.preview.show'));

            $previewPage = $this->actingAs($this->teacherA)->get(route('teacher.exams.preview.show'));
            $previewPage->assertOk();
            $previewPage->assertSee('Phát hiện dữ liệu chưa hợp lệ');
            $previewPage->assertSee('Thiếu nội dung bài đọc (bắt buộc với Reading).');
            $previewPage->assertSee('Điểm số phải là số dương (&gt; 0).', false);
            $previewPage->assertSee('Phải có đủ 4 phương án A, B, C, D');
            $previewPage->assertSee('Phải có đúng 1 đáp án đúng (A/B/C/D).');
            $previewPage->assertSee('CÂU HỎI CHƯA THUỘC ĐOẠN VĂN HỢP LỆ');
            $previewPage->assertSee('Câu hỏi #1');
            $previewPage->assertSee('Câu hỏi #2');

            // Không thể lưu khi còn lỗi
            $this->actingAs($this->teacherA)
                ->post(route('teacher.exams.store'))
                ->assertRedirect(route('teacher.exams.preview.show'));
            $this->assertDatabaseCount('assignments', 0);

            // Chỉnh sửa nhanh trực tiếp trên giao diện Preview -> cập nhật & kiểm tra lại
            $readingSkillId = Skill::where('name', 'Reading')->value('id');
            $this->actingAs($this->teacherA)
                ->post(route('teacher.exams.preview.update'), [
                    'title'       => 'Đề đã sửa hợp lệ',
                    'description' => 'Đã kiểm tra',
                    'passages'    => [
                        [
                            'code'      => 'R1',
                            'skill_id'  => $readingSkillId,
                            'section'   => 'Passage 1',
                            'title'     => 'Reading 1',
                            'content'   => 'This is a valid reading passage.',
                            'file_path' => '',
                        ],
                    ],
                    'questions'   => [
                        [
                            'number'       => 1,
                            'passage_code' => 'R1',
                            'type'         => 'trac_nghiem',
                            'text'         => 'Sample question',
                            'points'       => 1,
                            'options'      => ['A' => 'Opt A', 'B' => 'Opt B', 'C' => 'Opt C', 'D' => 'Opt D'],
                            'correct_mc'   => 'B',
                        ],
                    ],
                ])
                ->assertRedirect(route('teacher.exams.preview.show'))
                ->assertSessionHas('success');

            $this->actingAs($this->teacherA)
                ->post(route('teacher.exams.store'))
                ->assertRedirect(route('teacher.exams.index'))
                ->assertSessionHas('success', 'Tạo bài tập thành công');

            $this->assertDatabaseHas('assignments', ['title' => 'Đề đã sửa hợp lệ']);
        } finally {
            @unlink($invalidRowsPath);
        }
    }

    public function test_edit_update_delete_permissions_and_logic_validation(): void
    {
        $readingSkillId = Skill::where('name', 'Reading')->value('id');
        $exam = Assignment::create(['title' => 'Đề gốc', 'description' => 'Cũ', 'user_id' => $this->teacherA->id]);
        $passage = Passage::create([
            'order_number'  => 1,
            'section'       => 'Passage 1',
            'title'         => 'Passage Title',
            'content'       => 'Reading body',
            'assignment_id' => $exam->id,
            'skill_id'      => $readingSkillId,
        ]);
        $question = Question::create([
            'passage_id'      => $passage->id,
            'assignment_id'   => $exam->id,
            'skill_id'        => $readingSkillId,
            'question_number' => 1,
            'question_type'   => 'trac_nghiem',
            'question_text'   => 'Old Q?',
            'points'          => 1,
        ]);
        $question->options()->createMany([
            ['option_letter' => 'A', 'option_content' => 'A1', 'is_correct' => true],
            ['option_letter' => 'B', 'option_content' => 'B1', 'is_correct' => false],
            ['option_letter' => 'C', 'option_content' => 'C1', 'is_correct' => false],
            ['option_letter' => 'D', 'option_content' => 'D1', 'is_correct' => false],
        ]);

        // Giáo viên khác không thể sửa hoặc xóa
        $this->actingAs($this->teacherB)->get(route('teacher.exams.edit', $exam->id))->assertForbidden();
        $this->actingAs($this->teacherB)->delete(route('teacher.exams.destroy', $exam->id))->assertForbidden();

        // Giáo viên tạo đề sửa bị lỗi logic (xóa đáp án đúng) -> không lưu, trả lỗi
        $this->actingAs($this->teacherA)
            ->from(route('teacher.exams.edit', $exam->id))
            ->put(route('teacher.exams.update', $exam->id), [
                'title'     => 'Đề đã sửa nhưng lỗi',
                'passages'  => [
                    ['code' => 'P1', 'skill_id' => $readingSkillId, 'section' => 'Passage 1', 'content' => 'Reading body'],
                ],
                'questions' => [
                    [
                        'number'       => 1,
                        'passage_code' => 'P1',
                        'type'         => 'trac_nghiem',
                        'text'         => 'New Q?',
                        'points'       => 2,
                        'options'      => ['A' => 'A1', 'B' => 'B1', 'C' => 'C1', 'D' => 'D1'],
                        'correct_mc'   => '',
                    ],
                ],
            ])
            ->assertRedirect(route('teacher.exams.edit', $exam->id))
            ->assertSessionHasErrors('question.0');

        $this->assertDatabaseHas('assignments', ['id' => $exam->id, 'title' => 'Đề gốc']);

        // Sửa hợp lệ -> ghi đè thành công
        $this->actingAs($this->teacherA)
            ->put(route('teacher.exams.update', $exam->id), [
                'title'       => 'Đề cập nhật mới',
                'description' => 'Mô tả mới',
                'passages'    => [
                    ['code' => 'P1', 'skill_id' => $readingSkillId, 'section' => 'Passage 1', 'title' => 'New Title', 'content' => 'Updated body'],
                ],
                'questions'   => [
                    [
                        'number'       => 1,
                        'passage_code' => 'P1',
                        'type'         => 'trac_nghiem',
                        'text'         => 'Updated Q?',
                        'points'       => 2.5,
                        'options'      => ['A' => 'A2', 'B' => 'B2', 'C' => 'C2', 'D' => 'D2'],
                        'correct_mc'   => 'C',
                    ],
                ],
            ])
            ->assertRedirect(route('teacher.exams.index'))
            ->assertSessionHas('success', 'Cập nhật bài tập thành công');

        $this->assertDatabaseHas('assignments', ['id' => $exam->id, 'title' => 'Đề cập nhật mới']);
        $this->assertDatabaseHas('questions', ['assignment_id' => $exam->id, 'question_text' => 'Updated Q?']);

        // Xóa thành công khi chưa giao
        $this->actingAs($this->teacherA)
            ->delete(route('teacher.exams.destroy', $exam->id))
            ->assertRedirect(route('teacher.exams.index'))
            ->assertSessionHas('success', 'Xóa bài tập thành công');

        $this->assertDatabaseMissing('assignments', ['id' => $exam->id]);
        $this->assertDatabaseCount('passages', 0);
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_assigned_exam_cannot_be_edited_or_deleted_while_pdf_download_works_and_does_not_lock(): void
    {
        $readingId = Skill::where('name', 'Reading')->value('id');
        $speakingId = Skill::where('name', 'Speaking')->value('id');

        $exam = Assignment::create(['title' => 'Đề PDF Test', 'user_id' => $this->teacherA->id]);
        $pRead = Passage::create([
            'order_number' => 1, 'section' => 'Passage 1', 'content' => 'Read text',
            'assignment_id' => $exam->id, 'skill_id' => $readingId,
        ]);
        $qRead = Question::create([
            'passage_id' => $pRead->id, 'assignment_id' => $exam->id, 'skill_id' => $readingId,
            'question_number' => 1, 'question_type' => 'trac_nghiem', 'question_text' => 'Read Q?', 'points' => 1,
        ]);
        $qRead->options()->createMany([
            ['option_letter' => 'A', 'option_content' => 'Opt A', 'is_correct' => true],
            ['option_letter' => 'B', 'option_content' => 'Opt B', 'is_correct' => false],
            ['option_letter' => 'C', 'option_content' => 'Opt C', 'is_correct' => false],
            ['option_letter' => 'D', 'option_content' => 'Opt D', 'is_correct' => false],
        ]);

        $pSpeak = Passage::create([
            'order_number' => 2, 'section' => 'Part 2', 'content' => 'Describe your favorite book',
            'assignment_id' => $exam->id, 'skill_id' => $speakingId,
        ]);
        Question::create([
            'passage_id' => $pSpeak->id, 'assignment_id' => $exam->id, 'skill_id' => $speakingId,
            'question_number' => 2, 'question_type' => 'speaking', 'question_text' => 'Speak Q?',
            'points' => 3, 'max_recording_time' => 120,
        ]);

        // Giáo viên khác tải được PDF Đề và Đáp án; Tải đề không tính là đã giao
        $pdfDe = $this->actingAs($this->teacherB)->get(route('teacher.exams.download', [$exam->id, 'de']));
        $pdfDe->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfDe->getContent());

        $pdfAns = $this->actingAs($this->teacherB)->get(route('teacher.exams.download', [$exam->id, 'dap-an']));
        $pdfAns->assertOk();
        $this->assertStringStartsWith('%PDF-', $pdfAns->getContent());

        // Kiểm tra view PDF Speaking chỉ in câu hỏi (không in Correct Answer ở phần Speaking hay thời gian ghi âm)
        $htmlDe = view('teacher.exams.pdf', ['assignment' => $exam->load('passages.skill', 'passages.questions.options', 'passages.questions.keywords'), 'withAnswers' => false])->render();
        $this->assertStringContainsString('Speak Q?', $htmlDe);
        $this->assertStringNotContainsString('[Correct Answer]', $htmlDe);
        $this->assertStringNotContainsString('120 giây', $htmlDe);

        $htmlAns = view('teacher.exams.pdf', ['assignment' => $exam, 'withAnswers' => true])->render();
        $this->assertStringContainsString('[Correct Answer]', $htmlAns);
        $this->assertStringContainsString('ANSWER KEY', $htmlAns);
        $this->assertStringContainsString('Speak Q?', $htmlAns);

        // Chưa giao nên Teacher A vẫn vào edit được sau khi tải đề
        $this->actingAs($this->teacherA)->get(route('teacher.exams.edit', $exam->id))->assertOk();

        // Sau khi giao bài -> Teacher A bị chặn sửa và xóa (403)
        AssignmentDistribution::create([
            'assignment_id'      => $exam->id,
            'assignment_type_id' => 1,
            'user_id'            => $this->teacherA->id,
            'open_time'          => now(),
            'close_time'         => now()->addDays(2),
            'max_attempts'       => 1,
            'status'             => 'Đang mở',
        ]);

        $this->actingAs($this->teacherA)->get(route('teacher.exams.edit', $exam->id))->assertForbidden();
        $this->actingAs($this->teacherA)->delete(route('teacher.exams.destroy', $exam->id))->assertForbidden();
    }

    private function buildCustomXlsx(array $sheetsData): string
    {
        $tmpFile = tempnam(sys_get_temp_dir(), 'custom_xlsx_') . '.xlsx';
        $zip = new ZipArchive();
        $zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE);

        $overrides = '';
        $sheetsXml = '';
        $relsXml = '';
        $i = 1;
        foreach ($sheetsData as $sheetName => $rows) {
            $overrides .= '<Override PartName="/xl/worksheets/sheet' . $i . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $sheetsXml .= '<sheet name="' . htmlspecialchars($sheetName, ENT_XML1) . '" sheetId="' . $i . '" r:id="rId' . $i . '"/>';
            $relsXml .= '<Relationship Id="rId' . $i . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $i . '.xml"/>';

            $rowsXml = '';
            foreach (array_values($rows) as $rIdx => $row) {
                $rNum = $rIdx + 1;
                $cells = '';
                foreach (array_values($row) as $cIdx => $val) {
                    $col = chr(65 + $cIdx) . $rNum;
                    $cells .= '<c r="' . $col . '" t="inlineStr"><is><t>' . htmlspecialchars((string) $val, ENT_XML1) . '</t></is></c>';
                }
                $rowsXml .= '<row r="' . $rNum . '">' . $cells . '</row>';
            }

            $zip->addFromString(
                "xl/worksheets/sheet{$i}.xml",
                '<?xml version="1.0" encoding="UTF-8"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main"><sheetData>' . $rowsXml . '</sheetData></worksheet>'
            );
            $i++;
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8"?><Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types"><Default Extension="rels" ContentType="application/vnd.openxmlformats-officedocument.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/><Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>' . $overrides . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships"><Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/></Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8"?><workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships"><sheets>' . $sheetsXml . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8"?><Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $relsXml . '</Relationships>');
        $zip->close();

        return $tmpFile;
    }

    private function createExamTestSchema(): void
    {
        foreach ([
            'question_keywords', 'question_options', 'questions', 'passages',
            'assignment_distributions', 'assignments', 'assignment_types', 'skills',
            'notification_recipients', 'notifications', 'users', 'roles',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        Schema::create('roles', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('status')->default('active');
            $table->foreignId('role_id')->constrained('roles');
            $table->timestamps();
        });

        Schema::create('skills', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('assignment_types', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('assignment_distributions', function (Blueprint $table) {
            $table->id();
            $table->integer('duration_minutes')->nullable();
            $table->dateTime('open_time');
            $table->dateTime('close_time');
            $table->integer('max_attempts')->default(1);
            $table->string('status')->default('Đang mở');
            $table->unsignedBigInteger('lesson_session_id')->nullable();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('assignment_type_id')->nullable()->constrained('assignment_types');
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('passages', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('order_number');
            $table->string('section', 100);
            $table->string('title', 300)->nullable();
            $table->longText('content')->nullable();
            $table->string('file_path', 500)->nullable();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills');
            $table->timestamps();
            $table->unique(['assignment_id', 'order_number']);
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('passage_id')->nullable()->constrained('passages')->cascadeOnDelete();
            $table->integer('question_number');
            $table->string('question_type');
            $table->text('question_text')->nullable();
            $table->decimal('points', 4, 2)->default(1.00);
            $table->integer('max_recording_time')->nullable();
            $table->foreignId('assignment_id')->constrained('assignments')->cascadeOnDelete();
            $table->foreignId('skill_id')->constrained('skills')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->string('option_letter', 2);
            $table->text('option_content');
            $table->boolean('is_correct')->default(false);
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['question_id', 'option_letter']);
        });

        Schema::create('question_keywords', function (Blueprint $table) {
            $table->id();
            $table->integer('blank_order');
            $table->string('correct_keyword');
            $table->foreignId('question_id')->constrained('questions')->cascadeOnDelete();
            $table->timestamps();
        });

        Schema::create('notifications', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content')->nullable();
            $table->foreignId('sender_id')->nullable();
            $table->timestamps();
        });

        Schema::create('notification_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notification_id')->constrained('notifications');
            $table->foreignId('user_id')->constrained('users');
            $table->boolean('is_read')->default(false);
            $table->timestamps();
        });
    }

    private function makeUser(string $name, string $email, int $roleId): User
    {
        return User::create([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make('12345678'),
            'role_id'  => $roleId,
            'status'   => User::STATUS_ACTIVE,
        ]);
    }
}

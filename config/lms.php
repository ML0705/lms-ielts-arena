<?php
// [KHUNG - Người 3 dựng] Ngưỡng nghiệp vụ của trung tâm, dùng chung cho cả 4 module.
// Đổi ngưỡng thì sửa ở đây, không viết cứng số trong Controller/Service.
return [
    // ---- Lớp học (course_classes.status): chỉ 2 trạng thái ----
    // Lớp chỉ chuyển sang "Đã kết thúc" khi Trợ lý phê duyệt tổng kết (quy trình 2.1.15).
    'class_status_running' => 'Đang diễn ra',
    'class_status_ended' => 'Đã kết thúc',

    // ---- Chuyên cần (2.1.8): mức 1 khi nghỉ 3 hoặc 4 buổi, mức 2 khi trên 4 ----
    'attendance_warning_level1' => 3,
    'attendance_warning_level2' => 5,

    // ---- Thiếu bài (2.1.13): mức 1 khi thiếu 7 hoặc 8 bài, mức 2 khi trên 8 ----
    'missing_warning_level1' => 7,
    'missing_warning_level2' => 9,

    // ---- Xét đầu ra (2.1.15): vi phạm khi nghỉ từ 5 buổi HOẶC thiếu từ 9 bài ----
    'violation_absent' => 5,
    'violation_missing' => 9,

    // ---- Test lại sau bảo lưu (2.1.16): đạt khi Re_Overall >= mục tiêu Overall - 0.5 ----
    'retest_tolerance' => 0.5,

    // ---- Cảnh báo mềm khi thêm thành viên lớp (2.1.5), theo tài liệu Word ----
    'soft_warning' => [
        'max_students' => 30,          // số học viên trong lớp >= 30
        'max_teachers' => 3,           // số giáo viên trong lớp >= 3
        'max_assistants' => 5,         // số trợ lý trong lớp >= 5
        'max_parallel_classes' => 4,   // giáo viên/trợ lý phụ trách >= 4 lớp cùng thời gian
    ],

    // ---- Upload (mỗi lần 1 file; lưu đĩa 'local', tải qua FileController) ----
    'upload' => [
        // Minh chứng đơn xin nghỉ (2.1.6) và minh chứng xin gia hạn (2.1.18)
        'evidence_mimes' => 'pdf,jpg,jpeg,png',
        'evidence_max_kb' => 2048,
        // Tài liệu lớp học (2.1.9). zip, rar: nhóm chưa chốt, đang giữ theo code cũ
        'material_mimes' => 'pdf,doc,docx,xls,xlsx,ppt,pptx,zip,rar',
        'material_max_kb' => 20480,
    ],
];

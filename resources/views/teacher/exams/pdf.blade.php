{{-- [M3 - Người 3] Mẫu PDF "Tải đề" (2.1.10). $withAnswers = false: bản Đề; true: bản Đáp án. Speaking chỉ in câu hỏi. --}}
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; }
        h1 { font-size: 16px; text-align: center; }
        .passage { border: 1px solid #ccc; padding: 8px; margin: 10px 0; }
        .answer { color: #990000; font-weight: bold; }
    </style>
</head>
<body>
<h1>{{ $assignment->title }}{{ $withAnswers ? ' - ĐÁP ÁN' : '' }}</h1>
@foreach ($assignment->passages as $passage)
    <h3>{{ $passage->skill->name }} - {{ $passage->section }} {{ $passage->title }}</h3>
    @if ($passage->content && $passage->skill->name !== 'Listening')
        <div class="passage">{!! nl2br(e($passage->content)) !!}</div>
    @endif
    @foreach ($passage->questions as $question)
        <p><strong>Câu {{ $question->question_number }}.</strong> {{ $question->question_text }}</p>
        @foreach ($question->options as $option)
            <div class="{{ $withAnswers && $option->is_correct ? 'answer' : '' }}">{{ $option->option_letter }}. {{ $option->option_content }}</div>
        @endforeach
        @if ($withAnswers && $question->keywords->isNotEmpty())
            <div class="answer">Đáp án: {{ $question->keywords->pluck('correct_keyword')->implode('; ') }}</div>
        @endif
    @endforeach
@endforeach
</body>
</html>

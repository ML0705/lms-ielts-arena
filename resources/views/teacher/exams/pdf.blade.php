{{-- [M3 - Người 3] Mẫu PDF "Tải đề" (2.1.10). $withAnswers = false: bản Đề; true: bản Đáp án. Phần Speaking chỉ in câu hỏi. --}}
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1e293b; line-height: 1.5; }
        .header { border-bottom: 2px solid #C8102E; padding-bottom: 8px; margin-bottom: 14px; text-align: center; }
        .code { font-size: 11px; color: #64748b; }
        h1 { font-size: 16px; color: #C8102E; margin: 4px 0; }
        .desc { font-size: 11px; color: #475569; margin-top: 4px; }
        h3 { font-size: 13px; background: #f8fafc; border-left: 4px solid #C8102E; padding: 5px 8px; margin: 14px 0 8px; }
        .passage { border: 1px solid #cbd5e1; background: #ffffff; padding: 10px; margin: 8px 0 12px; }
        .question { margin: 8px 0 10px; }
        .option { margin-left: 16px; margin-top: 2px; }
        .answer { color: #C8102E; font-weight: bold; }
        .blank-answer { margin-left: 16px; margin-top: 4px; color: #C8102E; font-weight: bold; }
    </style>
</head>
<body>
    <div class="header">
        <div class="code">Exam Code: BT{{ str_pad((string) $assignment->id, 4, '0', STR_PAD_LEFT) }}</div>
        <h1>{{ $assignment->title }}{{ $withAnswers ? ' - ANSWER KEY' : '' }}</h1>
        @if ($assignment->description)
            <div class="desc">{{ $assignment->description }}</div>
        @endif
    </div>

    @if ($assignment->passages->isNotEmpty())
        @foreach ($assignment->passages as $passage)
            @php
                $skillName = $passage->skill?->name ?? 'General';
                $isSpeaking = $skillName === 'Speaking';
                $isListening = $skillName === 'Listening';
            @endphp

            <h3>{{ $skillName }} - {{ $passage->section }}{{ $passage->title ? ': ' . $passage->title : '' }}</h3>

            @if ($passage->content && ! $isListening)
                <div class="passage">{!! nl2br(e($passage->content)) !!}</div>
            @endif

            @foreach ($passage->questions as $question)
                <div class="question">
                    <p>
                        <strong>Question {{ $question->question_number }}.</strong>
                        {!! nl2br(e($question->question_text)) !!}
                        @if (! $isSpeaking)
                            <span>({{ rtrim(rtrim(number_format((float) $question->points, 2, '.', ''), '0'), '.') }} pts)</span>
                        @endif
                    </p>

                    @if (! $isSpeaking && $question->question_type !== 'speaking')
                        @foreach ($question->options as $option)
                            @php
                                $optionText = match (mb_strtolower((string) $option->option_content)) {
                                    'đúng' => 'True',
                                    'sai'  => 'False',
                                    default => $option->option_content,
                                };
                            @endphp
                            <div class="option {{ $withAnswers && $option->is_correct ? 'answer' : '' }}">
                                {{ $option->option_letter }}. {{ $optionText }}
                                @if ($withAnswers && $option->is_correct)
                                    [Correct Answer]
                                @endif
                            </div>
                        @endforeach

                        @if ($withAnswers && $question->keywords->isNotEmpty())
                            <div class="blank-answer">
                                Answer:
                                {{ $question->keywords->map(fn ($kw) => '(' . $kw->blank_order . ') ' . $kw->correct_keyword)->implode('; ') }}
                            </div>
                        @endif
                    @endif
                </div>
            @endforeach
        @endforeach
    @else
        @foreach ($assignment->questions as $question)
            @php $isSpeaking = ($question->question_type === 'speaking' || $question->skill?->name === 'Speaking'); @endphp
            <div class="question">
                <p><strong>Question {{ $question->question_number }}.</strong> {!! nl2br(e($question->question_text)) !!}</p>
                @if (! $isSpeaking)
                    @foreach ($question->options as $option)
                        @php
                            $optionText = match (mb_strtolower((string) $option->option_content)) {
                                'đúng' => 'True',
                                'sai'  => 'False',
                                default => $option->option_content,
                            };
                        @endphp
                        <div class="option {{ $withAnswers && $option->is_correct ? 'answer' : '' }}">
                            {{ $option->option_letter }}. {{ $optionText }}
                            @if ($withAnswers && $option->is_correct)
                                [Correct Answer]
                            @endif
                        </div>
                    @endforeach
                    @if ($withAnswers && $question->keywords->isNotEmpty())
                        <div class="blank-answer">
                            Answer:
                            {{ $question->keywords->map(fn ($kw) => '(' . $kw->blank_order . ') ' . $kw->correct_keyword)->implode('; ') }}
                        </div>
                    @endif
                @endif
            </div>
        @endforeach
    @endif
</body>
</html>

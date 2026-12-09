@extends('layouts.app')

@section('title', 'Dashboard tổng kết lớp học - Giảng viên')

@section('content')
    @include('ta.classes._summary_dashboard_content', [
        'backUrl' => route('teacher.classroom.summary', $class),
    ])
@endsection

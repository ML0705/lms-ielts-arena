@extends('layouts.app')

@section('title', 'Dashboard tổng kết lớp học - TA')

@section('content')
    @include('ta.classes._summary_dashboard_content', [
        'backUrl' => route('ta.classes.summary', $class),
    ])
@endsection

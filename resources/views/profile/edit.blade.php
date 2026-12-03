@extends('layouts.app')

@section('title', 'Hồ sơ cá nhân')

@section('content')
<div class="max-w-3xl space-y-6">
    <div class="flex items-center justify-between">
        <h2 class="text-xl font-bold text-slate-800">Hồ sơ cá nhân</h2>
        <x-button :href="route('dashboard')" variant="outline" size="sm">Quay lại</x-button>
    </div>

    <x-card :accent="true">
        @include('profile.partials.update-profile-information-form')
    </x-card>
</div>
@endsection

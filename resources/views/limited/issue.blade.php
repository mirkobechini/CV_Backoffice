@extends('layouts.app')

@section('content')
    <div class="page-header">
        <div>
            <h1>{{ $issue->vehicle?->internal_code }}</h1>
            <div class="date">{{ $issue->vehicle?->license_plate }}</div>
        </div>
        <a href="{{ route('admin.issues.index') }}" class="btn ghost"><i class="fa-solid fa-arrow-left"></i> {{ __('Torna') }}</a>
    </div>
    <div class="form-card">
        @include('limited._issue-rows', ['issues' => collect([$issue])])
    </div>
@endsection

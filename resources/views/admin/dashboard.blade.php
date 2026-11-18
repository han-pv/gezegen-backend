@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h4 mb-1">Dashboard</h1>
    <p class="text-muted">Hello, {{ auth('admin')->user()->name }}.</p>

    @if(count($counts) === 0)
        <div class="alert alert-info">Your role has no pages yet. Ask a Super Admin to give your role some permissions.</div>
    @endif

    <div class="row g-3">
        @foreach($counts as [$title, $count, $routeName, $icon])
            <div class="col-6 col-lg-3">
                <a href="{{ route($routeName) }}" class="card text-decoration-none text-dark h-100">
                    <div class="card-body d-flex align-items-center gap-3">
                        <i class="bi {{ $icon }} fs-1 text-primary"></i>
                        <div>
                            <div class="fs-3 fw-semibold lh-1">{{ $count }}</div>
                            <div class="text-muted">{{ $title }}</div>
                        </div>
                    </div>
                </a>
            </div>
        @endforeach
    </div>
@endsection

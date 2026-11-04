@extends('admin.layouts.app')

@section('title', 'Dashboard')

@section('content')
    <h1 class="h4 mb-1">Dashboard</h1>
    <p class="text-muted">Hello, {{ auth('admin')->user()->name }}.</p>
@endsection

@extends('layouts.admin')

@section('title', 'Catalogue workspace')

@push('assets')
    @viteReactRefresh
    @vite('resources/js/admin.tsx')
@endpush

@section('content')
    <div id="catalogue-workspace" data-csrf="{{ csrf_token() }}" data-endpoint="{{ url('/api/v1/admin/catalogue') }}"></div>
@endsection

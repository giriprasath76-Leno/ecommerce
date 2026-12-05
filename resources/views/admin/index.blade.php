@extends('layouts.admin')

@push('assets')
    @viteReactRefresh
    @vite('resources/js/admin.tsx')
@endpush

@section('content')
    <h1 class="mb-5 text-3xl">Staff dashboard</h1>
    <a class="mb-5 mr-4 inline-block underline" href="{{ route('admin.catalogue') }}">Catalogue workspace</a>
    <a class="mb-5 mr-4 inline-block underline" href="{{ route('admin.operations') }}">Operations &amp; reporting</a>
    <a class="mb-5 inline-block underline" href="{{ route('admin.storefront.preview') }}">Storefront preview</a>
    <div id="admin-app"></div>
@endsection

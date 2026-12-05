@extends('layouts.admin')

@section('title', 'Storefront content preview')

@section('content')
    <section class="panel">
        <h1>Storefront content preview</h1>
        <p>Review the current storefront and sample catalogue before supplying approved product imagery and copy.</p>
        <nav aria-label="Preview viewport" class="flex flex-wrap gap-4 py-4">
            <a class="underline" href="{{ route('admin.storefront.preview') }}" @if ($viewport === 'desktop') aria-current="page" @endif>Desktop</a>
            <a class="underline" href="{{ route('admin.storefront.preview', ['viewport' => 'mobile']) }}" @if ($viewport === 'mobile') aria-current="page" @endif>Mobile</a>
            <a class="underline" href="{{ route('home') }}">Open the storefront</a>
        </nav>
        <iframe class="{{ $viewport === 'mobile' ? 'mx-auto w-full max-w-[390px]' : 'w-full' }} block h-[70vh] border"
            src="{{ route('home') }}" title="{{ ucfirst($viewport) }} storefront preview"></iframe>
    </section>
@endsection

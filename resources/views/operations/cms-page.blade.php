@extends('layouts.storefront')

@section('title', ($version->seo_title ?? $version->title).' · Jewellery Studio')
@section('description', $version->seo_description ?? Str::limit($version->static_fallback_text, 155))

@push('styles')
    @vite('resources/css/catalogue.css')
@endpush

@section('content')
    <article class="catalogue-shell commerce-shell">
        <x-storefront-breadcrumbs :items="[['label' => $version->title]]" />
        <h1>{{ $version->title }}</h1>
        <div class="commerce-panel">
            @if(trim($version->body_html) !== '')
                {!! $version->body_html !!}
            @else
                <p>{{ $version->static_fallback_text }}</p>
            @endif
            <noscript>
                <p>{{ $version->static_fallback_text }}</p>
            </noscript>
        </div>
    </article>
@endsection

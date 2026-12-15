@extends('layouts.shop')

@section('title', e($company['title']).' — НИКТРЕЙД')
@section('meta_description', e(\Illuminate\Support\Str::limit($company['intro'], 160)))

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/company.css') }}?v={{ filemtime(public_path('css/company.css')) }}">
@endpush

@section('content')
    <article class="v3-company" aria-labelledby="company-title">
        <nav class="company-crumbs" aria-label="Хлебные крошки">
            <a href="{{ route('catalog.preview3') }}">Главная</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">{{ $company['title'] }}</span>
        </nav>

        <header class="company-intro">
            <div class="company-intro-copy">
                <span class="company-location">{!! \App\Support\ShopIcons::svg('pin') !!} {{ $company['location'] }}</span>
                <h1 id="company-title">{{ $company['title'] }}</h1>
                <p>{{ $company['intro'] }}</p>
                <a class="v3-btn" href="{{ route('catalog.index') }}">{{ $company['catalog_label'] }} {!! \App\Support\ShopIcons::svg('arrow') !!}</a>
            </div>
            <div class="company-photos">
                <img src="{{ isset($company['laboratory_image']) ? Storage::disk('public')->url($company['laboratory_image']) : asset('images/company/laboratory.webp') }}" width="697" height="790" alt="{{ $company['laboratory_alt'] }}">
                <img src="{{ isset($company['production_image']) ? Storage::disk('public')->url($company['production_image']) : asset('images/company/production.webp') }}" width="698" height="790" alt="{{ $company['production_alt'] }}">
            </div>
        </header>

        <section class="company-production" aria-labelledby="production-title">
            <h2 id="production-title">{!! nl2br(e($production['production_title'])) !!}</h2>
            <div>
                @foreach (preg_split('/\R+/u', $production['production_description'], -1, PREG_SPLIT_NO_EMPTY) as $paragraph)
                    <p>{{ $paragraph }}</p>
                @endforeach
                <a class="company-contact" href="{{ route('contacts') }}">Адрес производства и контакты {!! \App\Support\ShopIcons::svg('arrow') !!}</a>
            </div>
        </section>

        <section aria-labelledby="company-products-title">
            <h2 id="company-products-title">{{ $company['brands_title'] }}</h2>
            <div class="company-ranges">
                @foreach (['hiberg' => [480, 158], 'sia' => [387, 180]] as $key => [$width, $height])
                    @php($brand = $company[$key])
                    <section class="company-range company-{{ $key }}">
                        <img class="company-wordmark" src="{{ isset($brand['logo']) ? Storage::disk('public')->url($brand['logo']) : asset('images/company/'.$key.'.webp') }}" width="{{ $width }}" height="{{ $height }}" alt="{{ $brand['logo_alt'] }}" loading="lazy">
                        <h3>{{ $brand['title'] }}</h3>
                        <p>{{ $brand['description'] }}</p>
                        @if ($brand['details'])
                            <details>
                                <summary>{{ $brand['details_title'] }}</summary>
                                <dl>
                                    @foreach ($brand['details'] as $detail)
                                        <dt lang="en">{{ $detail['term'] }}</dt><dd>{{ $detail['meaning'] }}</dd>
                                    @endforeach
                                </dl>
                            </details>
                        @endif
                    </section>
                @endforeach
            </div>
        </section>
    </article>
@endsection

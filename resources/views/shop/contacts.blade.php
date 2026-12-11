@extends('layouts.shop')

@section('title', 'Контакты — НИКТРЕЙД')
@section('meta_description', 'Контакты ООО «Никтрейд»: юридический адрес в Москве, производство в Обнинске, карта проезда, горячая линия 8 (800) 101-79-20 и info@niktrade.ru.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/contacts.css') }}?v={{ filemtime(public_path('css/contacts.css')) }}">
@endpush

@section('content')
    <section class="v3-contacts" aria-labelledby="contacts-title">
        <nav class="v3-contacts-breadcrumbs" aria-label="Хлебные крошки">
            <a href="{{ route('catalog.preview3') }}">Главная</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Контакты</span>
        </nav>
        <h1 id="contacts-title">Контакты</h1>

        <div class="v3-contacts-grid">
            <section class="v3-contacts-card" aria-labelledby="manufacturer-title">
                <span class="v3-contacts-icon">{!! \App\Support\ShopIcons::svg('building') !!}</span>
                <h2 id="manufacturer-title">Производитель</h2>
                <p class="v3-contacts-company">{{ config('company.name') }}</p>
                <p class="v3-contacts-label">Юридический адрес</p>
                <address>{{ config('company.address') }}</address>
            </section>

            <section class="v3-contacts-card" aria-labelledby="contact-details-title">
                <span class="v3-contacts-icon">{!! \App\Support\ShopIcons::svg('headset') !!}</span>
                <h2 id="contact-details-title">Связаться с нами</h2>
                <dl>
                    <div>
                        <dt>Номер горячей линии</dt>
                        <dd><a class="v3-contacts-phone" href="tel:{{ config('company.phone_uri') }}">{{ config('company.phone') }}</a></dd>
                    </div>
                    <div>
                        <dt>Электронная почта</dt>
                        <dd><a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a></dd>
                    </div>
                    <div>
                        <dt>Сайт</dt>
                        <dd><a href="{{ config('company.website') }}">niktrade.ru</a></dd>
                    </div>
                </dl>
            </section>
        </div>

        @php
            $productionMapQuery = http_build_query(['text' => config('company.production.address')], '', '&', PHP_QUERY_RFC3986);
        @endphp
        <section class="v3-contacts-card v3-contacts-production" aria-labelledby="production-title">
            <div class="v3-contacts-production-heading">
                <div>
                    <h2 id="production-title">Адрес производства</h2>
                    <address>{{ config('company.production.postcode') }}, {{ config('company.production.address') }}</address>
                </div>
                <a class="v3-contacts-map-link" href="https://yandex.ru/maps/?{{ $productionMapQuery }}" target="_blank" rel="noopener noreferrer">Открыть в Яндекс Картах {!! \App\Support\ShopIcons::svg('arrow') !!}</a>
            </div>
            <div class="v3-contacts-map">
                <iframe src="https://yandex.ru/map-widget/v1/?mode=search&amp;{{ $productionMapQuery }}&amp;z=16" title="Карта производства: Обнинск, Пяткинский проезд, 14" loading="lazy" allowfullscreen></iframe>
            </div>
        </section>
    </section>
@endsection

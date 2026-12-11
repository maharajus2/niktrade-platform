@extends('layouts.shop')

@section('title', 'Контакты — НИКТРЕЙД')
@section('meta_description', 'Контакты производителя ООО «Никтрейд»: адрес в Москве, горячая линия 8 (800) 101-79-20, электронная почта info@niktrade.ru.')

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
    </section>
@endsection

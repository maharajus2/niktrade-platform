@extends('layouts.shop')

@section('title', 'Наша компания — НИКТРЕЙД')
@section('meta_description', 'Как НИКТРЕЙД разрабатывает и выпускает бытовую и профессиональную химию в Обнинске. Собственная лаборатория, средства HIBERG и уход за одеждой SIA.')

@push('styles')
    <link rel="stylesheet" href="{{ asset('css/company.css') }}?v={{ filemtime(public_path('css/company.css')) }}">
@endpush

@section('content')
    <article class="v3-company" aria-labelledby="company-title">
        <nav class="company-crumbs" aria-label="Хлебные крошки">
            <a href="{{ route('catalog.preview3') }}">Главная</a>
            <span aria-hidden="true">/</span>
            <span aria-current="page">Наша компания</span>
        </nav>

        <header class="company-intro">
            <div class="company-intro-copy">
                <span class="company-location">{!! \App\Support\ShopIcons::svg('pin') !!} Обнинск, Калужская область</span>
                <h1 id="company-title">Наша компания</h1>
                <p>НИКТРЕЙД разрабатывает и выпускает бытовую и профессиональную химию. Мы хотим, чтобы уборка занимала меньше времени, а средства для ежедневного ухода оставались доступными.</p>
                <a class="v3-btn" href="{{ route('catalog.index') }}">Перейти в каталог {!! \App\Support\ShopIcons::svg('arrow') !!}</a>
            </div>
            <div class="company-photos">
                <img src="{{ asset('images/company/laboratory.webp') }}" width="697" height="790" alt="Работа с образцами в лаборатории">
                <img src="{{ asset('images/company/production.webp') }}" width="698" height="790" alt="Канистры на производственной линии">
            </div>
        </header>

        <section class="company-production" aria-labelledby="production-title">
            <h2 id="production-title">От разработки формулы<br> до выпуска</h2>
            <div>
                <p>Наша лаборатория и производство находятся в Обнинске, в 110&nbsp;км от Москвы. Здесь мы создаём средства для дома и концентраты для профессиональной уборки. При разработке учитываем запросы партнёров из разных регионов.</p>
                <p>Для бытовых средств подбираем ненавязчивые отдушки, а в составы для мытья посуды добавляем натуральные экстракты.</p>
                <a class="company-contact" href="{{ route('contacts') }}">Адрес производства и контакты {!! \App\Support\ShopIcons::svg('arrow') !!}</a>
            </div>
        </section>

        <section aria-labelledby="company-products-title">
            <h2 id="company-products-title">Средства HIBERG и SIA</h2>
            <div class="company-ranges">
                <section class="company-range company-hiberg">
                    <img class="company-wordmark" src="{{ asset('images/company/hiberg.webp') }}" width="480" height="158" alt="HIBERG" loading="lazy">
                    <h3>Для дома и профессиональной уборки</h3>
                    <p>Мы подбираем составы HIBERG так, чтобы они справлялись с загрязнениями, бережно очищали поверхности и экономно расходовались.</p>
                    <details>
                        <summary>Что означает HIBERG</summary>
                        <dl>
                            <dt lang="en">Hygiene</dt><dd>Гигиена и безопасность</dd>
                            <dt lang="en">Innovative</dt><dd>Новые формулы</dd>
                            <dt lang="en">Brilliance</dt><dd>Блеск поверхностей</dd>
                            <dt lang="en">Effective</dt><dd>Эффективная уборка</dd>
                            <dt lang="en">Reasonable</dt><dd>Бережный уход и разумный расход</dd>
                            <dt lang="en">Guarantee</dt><dd>Гарантия результата</dd>
                        </dl>
                    </details>
                </section>
                <section class="company-range company-sia">
                    <img class="company-wordmark" src="{{ asset('images/company/sia.webp') }}" width="387" height="180" alt="SIA" loading="lazy">
                    <h3>Для стирки и ухода за одеждой</h3>
                    <p>В составе SIA семь энзимов, которые помогают удалять сложные пятна даже в холодной воде. После стирки вещи сохраняют мягкость и цвет, а на ткани остаётся аромат парфюмерной композиции.</p>
                    <details>
                        <summary>Что означает SIA</summary>
                        <dl>
                            <dt lang="en">Softness</dt><dd>Мягкость ткани после стирки</dd>
                            <dt lang="en">Intelligent</dt><dd>Формула с семью энзимами</dd>
                            <dt lang="en">Aroma</dt><dd>Парфюмерные композиции</dd>
                        </dl>
                    </details>
                </section>
            </div>
        </section>
    </article>
@endsection

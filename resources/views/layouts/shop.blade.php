@php
    use Illuminate\Support\Facades\Auth;

    $icon = fn (string $name, string $class = ''): string => \App\Support\ShopIcons::svg($name, $class);
    $formatPrice = fn ($price): string => number_format((float) $price, 0, ',', ' ') . ' ₽';
    $shopHomeUrl = route('catalog.preview3');
    $accountUrl = Auth::guard('customer')->check() ? route('customer.account') : route('customer.login');
    $accountLabel = Auth::guard('customer')->check() ? 'Кабинет' : 'Войти';
    $defaultMetaDescription = 'НИКТРЕЙД: бытовая и профессиональная химия HIBERG и ARVETERA для дома и бизнеса.';
@endphp
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'НИКТРЕЙД')</title>
    @if ($storefrontFaviconUrl)
        <link rel="icon" type="image/png" href="{{ $storefrontFaviconUrl }}">
    @endif
    @if (trim($__env->yieldContent('meta_description', $defaultMetaDescription)) !== '')
        <meta name="description" content="@yield('meta_description', $defaultMetaDescription)">
    @endif
    <link rel="stylesheet" href="{{ asset('css/home-v3.css') }}?v={{ filemtime(public_path('css/home-v3.css')) }}">
    <link rel="stylesheet" href="{{ asset('css/biz-gate.css') }}?v={{ filemtime(public_path('css/biz-gate.css')) }}">
    @stack('styles')
</head>
<body class="v3 {{ $salesEnabled ? '' : 'is-browse-only' }} @yield('body_class')" data-sales-enabled="{{ $salesEnabled ? '1' : '0' }}">

<header>
    <div class="v3-top">
        <div class="v3-container v3-top-row">
            <a class="v3-logo" href="{{ $shopHomeUrl }}" aria-label="НИКТРЕЙД, главная">
                <img src="{{ $storefrontLogoUrl }}" alt="НИКТРЕЙД">
            </a>

            <form class="v3-search" role="search" method="GET" action="{{ route('catalog.index') }}" data-v3-search data-suggest-url="{{ route('search.suggest') }}">
                <input type="search" name="search" placeholder="Поиск по названию или артикулу" aria-label="Поиск по каталогу" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="v3Suggest" aria-autocomplete="list">
                <button type="submit" aria-label="Найти">{!! $icon('search') !!}</button>
                <div class="v3-suggest" id="v3Suggest" role="listbox" hidden></div>
            </form>

            <a class="v3-ozon-link" href="{{ config('company.ozon_url') }}" target="_blank" rel="noopener noreferrer">
                <img src="{{ asset('images/ozon.png') }}" width="28" height="28" alt="">
                Смотреть на Ozon
            </a>
            <span class="v3-tool is-city">{!! $icon('pin') !!} Москва</span>

            @if ($salesEnabled)<a class="v3-tool is-stack is-user" href="{{ $accountUrl }}">{!! $icon('user') !!}<span>{{ $accountLabel }}</span></a>@endif

            @if ($salesEnabled)
            <a class="v3-cart" href="{{ route('cart.index') }}" aria-label="Корзина">
                <span class="v3-cart-ico">
                    {!! $icon('cart') !!}
                    @if ($cartQuantity > 0)<span class="v3-cart-count">{{ $cartQuantity }}</span>@endif
                </span>
                <span class="total {{ $cartQuantity > 0 ? '' : 'is-empty' }}">{{ $cartQuantity > 0 ? $formatPrice($cartTotal) : 'Корзина' }}</span>
            </a>
            @endif
        </div>
    </div>

    <div class="v3-navwrap">
        <div class="v3-container">
            <nav class="v3-nav" aria-label="Основная навигация">
                <button class="v3-catalog-btn" type="button" aria-expanded="false" aria-controls="v3Mega" data-v3-mega-toggle>
                    {!! $icon('menu') !!} Каталог товаров
                </button>
                @if ($shopHasSale)
                    <a class="v3-nav-link is-sale" href="{{ route('catalog.index') }}">{!! $icon('percent') !!} Акции</a>
                @endif
                <a class="v3-nav-link is-hot" href="{{ $shopHomeUrl }}#products">{!! $icon('flame') !!} Хиты продаж</a>
                @if ($shopHasNew)
                    <a class="v3-nav-link" href="{{ $shopHomeUrl }}#products">{!! $icon('star') !!} Новинки</a>
                @endif
                @if ($businessEnabled)
                    <a class="v3-nav-link" href="{{ route('business.home') }}" data-biz-link>{!! $icon('briefcase') !!} Для бизнеса (B2B)</a>
                @endif
                <a class="v3-nav-link" href="{{ $shopHomeUrl }}#brands">{!! $icon('tag') !!} Бренды</a>
                <a class="v3-nav-link" href="{{ route('contacts') }}" @if (request()->routeIs('contacts')) aria-current="page" @endif>Контакты</a>
            </nav>
        </div>

        <div class="v3-mega" id="v3Mega" hidden>
            <div class="v3-mega-col is-wide">
                <h3>Категории</h3>
                <div class="v3-mega-list">
                    @foreach ($shopCategories as $category)
                        <a href="{{ route('catalog.index', ['category' => $category->id]) }}">{{ $category->name }}</a>
                    @endforeach
                </div>
            </div>
            <div class="v3-mega-col">
                <h3>Бренды</h3>
                @foreach ($shopBrands as $brand)
                    <a href="{{ route('catalog.index', ['brand' => $brand->id]) }}">{{ $brand->name }}</a>
                @endforeach
            </div>
            <div class="v3-mega-col">
                <h3>Направления</h3>
                <a href="{{ route('catalog.index', ['direction' => 'home']) }}">Для дома</a>
                <a href="{{ route('catalog.index', ['direction' => 'professional']) }}">Профессиональная химия</a>
                <a class="v3-mega-all" href="{{ route('catalog.index') }}">Весь каталог →</a>
            </div>
        </div>
    </div>
</header>

<div class="v3-sticky" data-v3-sticky aria-hidden="true">
    <div class="v3-container v3-sticky-row">
        <a class="v3-sticky-logo" href="{{ $shopHomeUrl }}" aria-label="НИКТРЕЙД, главная" tabindex="-1">
            <img src="{{ $storefrontLogoUrl }}" alt="НИКТРЕЙД">
        </a>

        <form class="v3-search" role="search" method="GET" action="{{ route('catalog.index') }}" data-v3-search data-suggest-url="{{ route('search.suggest') }}">
            <input type="search" name="search" placeholder="Поиск по названию или артикулу" aria-label="Поиск по каталогу" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="v3SuggestSticky" aria-autocomplete="list" tabindex="-1">
            <button type="submit" aria-label="Найти" tabindex="-1">{!! $icon('search') !!}</button>
            <div class="v3-suggest" id="v3SuggestSticky" role="listbox" hidden></div>
        </form>

        <button class="v3-up" type="button" data-v3-up aria-label="Наверх" tabindex="-1"></button>
    </div>
</div>

<main class="v3-main">
    <div class="v3-container">
        @yield('content')
    </div>
</main>

<footer class="v3-footer" id="footer">
    <div class="v3-container">
        <div class="v3-footer-grid{{ $businessEnabled ? '' : ' is-portal-disabled' }}">
            <div>
                <a class="v3-logo" href="{{ $shopHomeUrl }}" aria-label="НИКТРЕЙД, главная"><img src="{{ $storefrontLogoUrl }}" alt="НИКТРЕЙД"></a>
                <a class="v3-phone" href="tel:{{ config('company.phone_uri') }}">{{ config('company.phone') }}</a>
                <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>
            </div>
            <div>
                <strong class="t">Каталог</strong>
                <a href="{{ route('catalog.index') }}">Все товары</a>
                <a href="{{ $shopHomeUrl }}#brands">Бренды</a>
                <a href="{{ $shopHomeUrl }}#categories">Категории</a>
                <a href="{{ route('contacts') }}">Контакты</a>
            </div>
            @if ($salesEnabled)
            <div>
                <strong class="t">Покупателям</strong>
                @if ($salesEnabled)<a href="{{ route('cart.index') }}">Корзина</a>@endif
                <a href="{{ $accountUrl }}">{{ Auth::guard('customer')->check() ? 'Личный кабинет' : 'Вход и регистрация' }}</a>
            </div>
            @endif
            @if ($businessEnabled)
            <div>
                <strong class="t">Бизнесу</strong>
                <a href="{{ route('business.home') }}" data-biz-link>Портал для бизнеса</a>
                <a href="{{ route('catalog.index', ['direction' => 'professional']) }}">Профессиональная химия</a>
            </div>
            @endif
        </div>
        <div class="v3-copy">© {{ date('Y') }} НИКТРЕЙД. Все права защищены.</div>
    </div>
</footer>

@if ($salesEnabled)
<aside class="v3-dock" id="v3Dock" aria-label="Мини-корзина" hidden>
    <button class="v3-dock-handle" type="button" data-v3-dock-expand aria-expanded="false" aria-label="Показать состав корзины"></button>
    <div class="v3-dock-in">
        <div class="v3-dock-sum">
            <strong>Корзина</strong>
            <span data-v3-dock-count></span>
        </div>
        <div class="v3-dock-strip">
            <button class="v3-dock-arrow is-prev" type="button" data-v3-strip-prev aria-label="Прокрутить назад" hidden></button>
            <div class="v3-dock-items" data-v3-dock-items></div>
            <button class="v3-dock-arrow is-next" type="button" data-v3-strip-next aria-label="Прокрутить вперёд" hidden></button>
        </div>
        <div class="v3-dock-list" data-v3-dock-list></div>
        <div class="v3-dock-end">
            <button class="v3-dock-clear" type="button" data-v3-dock-clear>Очистить</button>
            <span class="v3-dock-total" data-v3-dock-total></span>
            <a class="v3-dock-go" href="{{ route('cart.index') }}">Оформить заказ</a>
            <button class="v3-dock-close" type="button" data-v3-dock-min aria-label="Свернуть корзину" title="Свернуть"></button>
        </div>
    </div>
    <div class="v3-dock-mini" data-v3-dock-mini role="button" tabindex="0" aria-label="Развернуть корзину">
        <strong>Корзина</strong>
        <span class="v3-dock-mini-count" data-v3-mini-count></span>
        <span class="v3-dock-mini-total" data-v3-mini-total></span>
        <a class="v3-dock-mini-go" href="{{ route('cart.index') }}">Оформить заказ</a>
        <span class="v3-dock-mini-arrow" aria-hidden="true"></span>
    </div>
</aside>
@endif

@if ($businessEnabled)
<div class="biz-gate" id="bizGate" role="dialog" aria-modal="true" aria-labelledby="bizGateTitle" hidden>
    <div class="biz-gate-box">
        <span class="biz-gate-eyebrow">Портал для бизнеса</span>
        <h2 id="bizGateTitle">Вы переходите в портал корпоративных клиентов</h2>
        <p>Это отдельный раздел для компаний: вход и регистрация по ИНН, заявки вместо заказов и счёт от менеджера. Хотите продолжить?</p>
        <div class="biz-gate-actions">
            <button class="biz-gate-go" type="button" data-biz-gate-go>Продолжить</button>
            <button class="biz-gate-stay" type="button" data-biz-gate-stay>Остаться в магазине</button>
        </div>
    </div>
</div>

@endif
@if ($salesEnabled)
<script>
    window.V3_CART = {
        updateUrl: @json(route('cart.items.update', '__ID__')),
        destroyUrl: @json(route('cart.items.destroy', '__ID__')),
        stateUrl: @json(route('cart.state')),
        initialCount: {{ $cartQuantity }},
        initialTotal: @json($formatPrice($cartTotal)),
        initialItems: @json($dockItems),
    };
</script>
@endif
<script src="{{ asset('js/home-v3.js') }}?v={{ filemtime(public_path('js/home-v3.js')) }}" defer></script>
@if ($businessEnabled)<script src="{{ asset('js/biz-gate.js') }}?v={{ filemtime(public_path('js/biz-gate.js')) }}" defer></script>@endif
@vite('resources/js/product-card-images.js')
@stack('scripts')
@include('shared.messenger-alerts')
</body>
</html>

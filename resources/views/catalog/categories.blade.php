@extends('layouts.shop')

@section('title', 'Все категории — НИКТРЕЙД')

@section('content')
    <section aria-labelledby="categories-title">
        <div class="v3-head">
            <h1 id="categories-title">Все категории</h1>
            <a href="{{ route('catalog.index') }}">Все товары</a>
        </div>
        <div class="v3-category-grid">
            @forelse ($categories as $category)
                @include('shop.partials.category-card', ['category' => $category])
            @empty
                <p>Категории пока не добавлены.</p>
            @endforelse
        </div>
    </section>
@endsection

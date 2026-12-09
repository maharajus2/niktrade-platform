@php
    $photo = filled($category->image_path) && \Illuminate\Support\Facades\Storage::disk('public')->exists($category->image_path)
        ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image_path)
        : null;
@endphp
<a class="v3-cat{{ $photo ? ' has-img' : '' }}" href="{{ route('catalog.index', ['category' => $category->id]) }}">
    @if ($photo)
        <img src="{{ $photo }}" alt="" loading="lazy">
    @endif
    <span>{{ $category->name }}</span>
</a>

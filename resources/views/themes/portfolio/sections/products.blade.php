@php $d = data_get($site, 'products', []); @endphp
@if (! empty($d['items']))
<section class="section" id="products" aria-labelledby="products-title">
    <div class="container">
        <header class="section-head">
            <h2 id="products-title" class="section-title">{{ $d['title'] ?? 'Products' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
        </header>

        <div class="product-list">
            @foreach ($d['items'] as $p)
                <article class="product">
                    <div class="product-body">
                        <h3>{{ $p['name'] ?? '' }}</h3>
                        @if (! empty($p['tagline']))<p class="product-tagline">{{ $p['tagline'] }}</p>@endif
                        <p>{{ $p['description'] ?? '' }}</p>
                        @if (! empty($p['features']))
                            <ul class="check-list">
                                @foreach ($p['features'] as $f)<li>{{ $f }}</li>@endforeach
                            </ul>
                        @endif
                        @if (! empty($p['url']))
                            <a class="btn btn-primary" href="{{ $p['url'] }}">{{ $p['link_label'] ?? 'Learn more' }}</a>
                        @endif
                    </div>
                    <div class="product-media">
                        @include('theme::partials.media', ['src' => $p['image'] ?? null, 'alt' => ($p['name'] ?? '') . ' screenshot', 'label' => $p['name'] ?? ''])
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

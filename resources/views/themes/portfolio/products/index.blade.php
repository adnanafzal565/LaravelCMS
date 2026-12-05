@extends('theme::layouts.app')

@section('title', data_get($site, 'products.title', 'Products') . ' | ' . data_get($site, 'site.name'))

@push('head')
<style>
    .pl-hero { padding-block: clamp(40px, 6vw, 80px) clamp(28px, 4vw, 48px); border-bottom: 1px solid var(--line); background: var(--bg-tint); }
    .pl-crumbs { display: flex; gap: 8px; margin-bottom: 20px; font-size: .88rem; color: var(--muted); }
    .pl-crumbs a { text-decoration: none; }
    .pl-crumbs a:hover { color: var(--accent); }
    .pl-hero h1 { font-size: clamp(2.2rem, 4.6vw, 3.4rem); }
    .pl-hero p { margin-top: 14px; max-width: 58ch; color: var(--ink-soft); font-size: 1.08rem; }

    .pl-wrap { padding-block: clamp(36px, 5vw, 64px) var(--section-y); }
    .pl-count { margin-bottom: 28px; font-size: .92rem; color: var(--muted); }

    .pl-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px; }
    .pl-card { position: relative; display: flex; flex-direction: column; background: var(--bg); border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; transition: border-color .2s, box-shadow .2s; }
    .pl-card:hover, .pl-card:focus-within { border-color: #c4ccd8; box-shadow: var(--shadow); }
    .pl-media { aspect-ratio: 4 / 3; background: var(--bg-tint); border-bottom: 1px solid var(--line); overflow: hidden; }
    .pl-media img { width: 100%; height: 100%; object-fit: cover; transition: transform .4s; }
    .pl-card:hover .pl-media img { transform: scale(1.03); }
    .pl-body { flex: 1; display: flex; flex-direction: column; gap: 10px; padding: 22px 24px 24px; }
    .pl-body h2 { font-size: 1.25rem; }
    .pl-body h2 a { text-decoration: none; }
    .pl-body h2 a::after { content: ""; position: absolute; inset: 0; } /* whole card is clickable */
    .pl-body p { color: var(--muted); font-size: .96rem; }
    .pl-foot { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-top: auto; padding-top: 16px; border-top: 1px solid var(--line); }
    .pl-price { font: 600 1.15rem/1 var(--font-display); }
    .pl-more { font-size: .92rem; font-weight: 600; color: var(--accent-ink); }

    .pl-empty { padding: 72px 24px; text-align: center; border: 1px dashed #c9d0da; border-radius: var(--radius); color: var(--muted); }
    .pl-empty h2 { margin-bottom: 8px; font-size: 1.4rem; }

    .pl-pager { margin-top: 48px; display: flex; justify-content: center; }
    .pl-pager ul { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px; }
    .pl-pager a, .pl-pager span { display: inline-flex; align-items: center; justify-content: center; min-width: 42px; height: 42px; padding-inline: 14px; border: 1px solid var(--line); border-radius: var(--radius-sm); background: #fff; font-size: .95rem; font-weight: 500; text-decoration: none; color: var(--ink-soft); transition: border-color .2s, color .2s; }
    .pl-pager a:hover { border-color: var(--accent); color: var(--accent); }
    .pl-pager [aria-current="page"] { background: var(--accent); border-color: var(--accent); color: #fff; }
    .pl-pager .is-disabled { color: #a3acb9; background: var(--bg-tint); }

    @media (max-width: 980px) { .pl-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    @media (max-width: 620px) { .pl-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
    @php
        $heading = data_get($site, 'products.title', 'Products');
        $intro   = data_get($site, 'products.intro', '');

        $current = $products->currentPage();
        $last    = $products->lastPage();
        $from    = max(1, $current - 2);
        $to      = min($last, $current + 2);
    @endphp

    <section class="pl-hero">
        <div class="container">
            <nav class="pl-crumbs" aria-label="Breadcrumb">
                <a href="{{ url('/') }}">Home</a>
                <span aria-hidden="true">/</span>
                <span aria-current="page">{{ $heading }}</span>
            </nav>
            <h1>{{ $heading }}</h1>
            @if ($intro)<p>{{ $intro }}</p>@endif
        </div>
    </section>

    <section class="pl-wrap" aria-label="{{ $heading }}">
        <div class="container">
            @if ($products->count())
                <p class="pl-count">
                    Showing {{ $products->firstItem() }}–{{ $products->lastItem() }} of {{ $products->total() }}
                </p>

                <div class="pl-grid">
                    @foreach ($products as $product)
                        @php
                            $imageUrl = optional($product->image)->file_path_absolute;
                            $summary  = \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 140);
                            $category = collect($product->categories ?? [])->filter(fn ($c) => is_string($c) && $c !== '')->first();
                        @endphp

                        <article class="pl-card">
                            <div class="pl-media">
                                @if ($imageUrl)
                                    <img src="{{ $imageUrl }}" alt="{{ optional($product->image)->alt ?: $product->title }}" loading="lazy" decoding="async">
                                @else
                                    <div class="media-fallback" role="img" aria-label="{{ $product->title }}"><span>{{ $product->title }}</span></div>
                                @endif
                            </div>

                            <div class="pl-body">
                                @if ($category)<p class="tag">{{ $category }}</p>@endif
                                <h2><a href="{{ url('/products/' . $product->slug) }}">{{ $product->title }}</a></h2>
                                @if ($summary)<p>{{ $summary }}</p>@endif

                                <div class="pl-foot">
                                    <span class="pl-price">
                                        @if ($product->price !== null && $product->price !== '')
                                            ${{ number_format((float) $product->price, 2) }}
                                        @endif
                                    </span>
                                    <span class="pl-more" aria-hidden="true">View details →</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>

                @if ($products->hasPages())
                    <nav class="pl-pager" aria-label="Pagination">
                        <ul>
                            <li>
                                @if ($products->onFirstPage())
                                    <span class="is-disabled" aria-disabled="true">Previous</span>
                                @else
                                    <a href="{{ $products->previousPageUrl() }}" rel="prev">Previous</a>
                                @endif
                            </li>

                            @if ($from > 1)
                                <li><a href="{{ $products->url(1) }}">1</a></li>
                                @if ($from > 2)<li><span class="is-disabled">…</span></li>@endif
                            @endif

                            @for ($page = $from; $page <= $to; $page++)
                                <li>
                                    @if ($page === $current)
                                        <span aria-current="page">{{ $page }}</span>
                                    @else
                                        <a href="{{ $products->url($page) }}">{{ $page }}</a>
                                    @endif
                                </li>
                            @endfor

                            @if ($to < $last)
                                @if ($to < $last - 1)<li><span class="is-disabled">…</span></li>@endif
                                <li><a href="{{ $products->url($last) }}">{{ $last }}</a></li>
                            @endif

                            <li>
                                @if ($products->hasMorePages())
                                    <a href="{{ $products->nextPageUrl() }}" rel="next">Next</a>
                                @else
                                    <span class="is-disabled" aria-disabled="true">Next</span>
                                @endif
                            </li>
                        </ul>
                    </nav>
                @endif
            @else
                <div class="pl-empty">
                    <h2>No products yet</h2>
                    <p>Check back soon, or get in touch to discuss what you need.</p>
                </div>
            @endif
        </div>
    </section>
@endsection
@extends('theme::layouts.app')

@section('title', $product->title . ' | ' . data_get($site, 'site.name'))

@push('head')
<meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($product->excerpt ?: $product->content), 155) }}">
<style>
    .pd-top { padding-block: clamp(28px, 4vw, 48px) clamp(40px, 6vw, 72px); }
    .pd-crumbs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 28px; font-size: .88rem; color: var(--muted); }
    .pd-crumbs a { text-decoration: none; }
    .pd-crumbs a:hover { color: var(--accent); }
    .pd-grid { display: grid; grid-template-columns: minmax(0, 1.15fr) minmax(0, 1fr); gap: clamp(28px, 5vw, 64px); align-items: start; }
    .pd-grid-single { grid-template-columns: 1fr; }
    .pd-media { aspect-ratio: 4 / 3; border: 1px solid var(--line); border-radius: 14px; overflow: hidden; background: var(--bg-tint); box-shadow: var(--shadow); }
    .pd-media img { width: 100%; height: 100%; object-fit: cover; }
    .pd-info { display: grid; gap: 16px; align-content: start; }
    .pd-info h1 { font-size: clamp(2rem, 4vw, 2.9rem); }
    .pd-excerpt { color: var(--ink-soft); font-size: 1.08rem; }
    .pd-price { font: 600 2rem/1 var(--font-display); letter-spacing: -.01em; }
    .pd-meta { font-size: .88rem; color: var(--muted); }
    .pd-buy { justify-self: start; }

    .pd-pay { margin-top: 8px; padding: 24px; border: 1px solid #d9ddf7; border-radius: var(--radius); background: var(--accent-wash); display: grid; gap: 18px; }
    .pd-pay[hidden] { display: none; }
    .pd-pay h2 { font-size: 1.35rem; }
    .pd-pay > p { color: var(--ink-soft); font-size: .96rem; }
    .pd-summary { display: flex; justify-content: space-between; gap: 12px; flex-wrap: wrap; padding: 12px 16px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-sm); font-size: .95rem; }
    .pd-method { padding: 18px 20px; background: #fff; border: 1px solid var(--line); border-radius: var(--radius-sm); }
    .pd-method h3 { font-size: 1.05rem; margin-bottom: 10px; }
    .pd-rows { display: grid; gap: 10px; }
    .pd-rows div { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 4px 16px; padding-top: 10px; border-top: 1px solid var(--line); font-size: .93rem; }
    .pd-rows div:first-child { padding-top: 0; border-top: 0; }
    .pd-rows dt { color: var(--muted); }
    .pd-rows dd { margin: 0; font-weight: 600; word-break: break-word; user-select: all; }
    .pd-after { font-size: .93rem; color: var(--ink-soft); }

    .pd-body { padding-block: clamp(40px, 6vw, 72px); border-top: 1px solid var(--line); }
    .pd-content { color: var(--ink-soft); }
    .pd-content > * + * { margin-top: 1em; }
    .pd-section-text { color: var(--ink-soft); display: grid; gap: 12px; align-content: start; }
    .pd-section-split .pd-section-text { max-width: 62ch; }
    .pd-content img { border-radius: var(--radius-sm); }
    .pd-section { display: grid; gap: 24px; margin-top: clamp(40px, 6vw, 64px); }
    .pd-section h2 { font-size: clamp(1.5rem, 2.6vw, 2rem); }
    .pd-section-text { color: var(--ink-soft); max-width: 62ch; display: grid; gap: 12px; align-content: start; }
    .pd-section-split { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); align-items: center; }
    .pd-section img, .pd-video { width: 100%; border: 1px solid var(--line); border-radius: var(--radius); background: var(--bg-tint); }
    .pd-video { aspect-ratio: 16 / 9; display: block; }

    .pd-other { padding-block: var(--section-y); background: var(--bg-tint); border-top: 1px solid var(--line); }
    .pd-other-head { margin-bottom: 32px; display: flex; justify-content: space-between; align-items: end; gap: 16px; flex-wrap: wrap; }
    .pd-other-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 28px; }
    .pd-card { position: relative; display: flex; flex-direction: column; background: var(--bg); border: 1px solid var(--line); border-radius: var(--radius); overflow: hidden; transition: border-color .2s, box-shadow .2s; }
    .pd-card:hover, .pd-card:focus-within { border-color: #c4ccd8; box-shadow: var(--shadow); }
    .pd-card-media { aspect-ratio: 4 / 3; border-bottom: 1px solid var(--line); background: var(--bg-tint); overflow: hidden; }
    .pd-card-media img { width: 100%; height: 100%; object-fit: cover; }
    .pd-card-body { flex: 1; display: flex; flex-direction: column; gap: 10px; padding: 20px 22px 22px; }
    .pd-card-body h3 a { text-decoration: none; }
    .pd-card-body h3 a::after { content: ""; position: absolute; inset: 0; }
    .pd-card-body p { color: var(--muted); font-size: .95rem; }
    .pd-card-foot { margin-top: auto; padding-top: 14px; border-top: 1px solid var(--line); display: flex; justify-content: space-between; align-items: center; gap: 12px; }
    .pd-card-price { font: 600 1.1rem/1 var(--font-display); }

    @media (max-width: 980px) {
        .pd-grid, .pd-section-split { grid-template-columns: 1fr; }
        .pd-other-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
    }
    @media (max-width: 620px) { .pd-other-grid { grid-template-columns: 1fr; } }
</style>
@endpush

@section('content')
@php
    $imageUrl   = optional($product->image)->file_path_absolute;
    $hasPrice   = $product->price !== null && $product->price !== '';
    $price      = $hasPrice ? '$' . number_format((float) $product->price, 2) : null;
    $categories = collect($product->categories ?? [])->filter(fn ($c) => is_string($c) && $c !== '');
    $payment    = data_get($site, 'payment', []);
    $methods    = collect($payment['methods'] ?? [])->filter(fn ($m) => ! empty($m['details']));
    $email      = data_get($site, 'contact.email');
    $reference  = $product->sku ?: ('#' . $product->id);

    $assetUrl = fn ($u) => \Illuminate\Support\Str::startsWith($u, ['http://', 'https://', '/']) ? $u : asset($u);
@endphp

<section class="pd-top">
    <div class="container">
        <nav class="pd-crumbs" aria-label="Breadcrumb">
            <a href="{{ url('/') }}">Home</a><span aria-hidden="true">/</span>
            <a href="{{ url('/products') }}">Products</a><span aria-hidden="true">/</span>
            <span aria-current="page">{{ $product->title }}</span>
        </nav>

        <div class="pd-grid {{ $imageUrl ? '' : 'pd-grid-single' }}">
            @if ($imageUrl)
                <div class="pd-media">
                    <img src="{{ $imageUrl }}" alt="{{ optional($product->image)->alt ?: $product->title }}" decoding="async">
                </div>
            @endif

            <div class="pd-info">
                @if ($categories->isNotEmpty())<p class="tag">{{ $categories->implode(' · ') }}</p>@endif
                <h1>{{ $product->title }}</h1>
                @if ($product->excerpt)<p class="pd-excerpt">{{ $product->excerpt }}</p>@endif
                @if ($price)<p class="pd-price">{{ $price }}</p>@endif
                @if ($product->sku)<p class="pd-meta">SKU: {{ $product->sku }}</p>@endif

                @if ($methods->isNotEmpty())
                    <button type="button" class="btn btn-primary pd-buy" id="buy-now" aria-expanded="false" aria-controls="payment-panel">Buy now</button>

                    <section class="pd-pay" id="payment-panel" aria-labelledby="payment-title" hidden>
                        <h2 id="payment-title">{{ $payment['title'] ?? 'Payment details' }}</h2>
                        @if (! empty($payment['intro']))<p>{{ $payment['intro'] }}</p>@endif

                        <div class="pd-summary">
                            <span><strong>{{ $product->title }}</strong></span>
                            <span>
                                @if ($price)Amount: <strong>{{ $price }}</strong> · @endif
                                Reference: <strong>{{ $reference }}</strong>
                            </span>
                        </div>

                        @foreach ($methods as $method)
                            <div class="pd-method">
                                <h3>{{ $method['name'] ?? '' }}</h3>
                                <dl class="pd-rows">
                                    @foreach ($method['details'] as $row)
                                        <div><dt>{{ $row['label'] ?? '' }}</dt><dd>{{ $row['value'] ?? '' }}</dd></div>
                                    @endforeach
                                </dl>
                            </div>
                        @endforeach

                        @if (! empty($payment['after_payment']))
                            <p class="pd-after">
                                {{ $payment['after_payment'] }}
                                @if ($email)<a class="text-link" href="mailto:{{ $email }}?subject={{ rawurlencode('Payment for ' . $product->title . ' (' . $reference . ')') }}">Email the receipt</a>@endif
                            </p>
                        @endif
                    </section>
                @elseif ($email)
                    <a class="btn btn-primary pd-buy" href="mailto:{{ $email }}?subject={{ rawurlencode('Order: ' . $product->title) }}">Buy now</a>
                @endif
            </div>
        </div>
    </div>
</section>

@if ($product->content || $product->sections->isNotEmpty())
<section class="pd-body" aria-label="Product details">
    <div class="container">
        @if ($product->content)
            {{-- Content is admin-authored HTML, so it is output unescaped --}}
            <div class="pd-content">{!! $product->content !!}</div>
        @endif

        @foreach ($product->sections as $section)
            @php
                $type  = $section->type ?? 'text';
                $url   = trim((string) $section->url);
                $embed = null;
                if ($type === 'text_with_video' && $url && preg_match('~(?:youtu\.be/|youtube\.com/(?:watch\?v=|embed/|shorts/))([\w-]{11})~', $url, $m)) {
                    $embed = 'https://www.youtube.com/embed/' . $m[1];
                }
                $hasMedia = $url && in_array($type, ['text_with_image', 'text_with_video'], true);
            @endphp

            <div class="pd-section {{ $hasMedia ? 'pd-section-split' : '' }}">
                <div class="pd-section-text">
                    @if ($section->title)<h2>{{ $section->title }}</h2>@endif
                    @if ($section->description)<div>{!! $section->description !!}</div>@endif
                </div>

                @if ($hasMedia)
                    <div>
                        @if ($type === 'text_with_image')
                            <img src="{{ $assetUrl($url) }}" alt="{{ $section->title }}" loading="lazy" decoding="async">
                        @elseif ($embed)
                            <iframe class="pd-video" src="{{ $embed }}" title="{{ $section->title ?: $product->title }}" loading="lazy" allowfullscreen></iframe>
                        @else
                            <video class="pd-video" src="{{ $assetUrl($url) }}" controls preload="metadata"></video>
                        @endif
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</section>
@endif

@if ($others->isNotEmpty())
<section class="pd-other" aria-labelledby="other-title">
    <div class="container">
        <div class="pd-other-head">
            <h2 class="section-title" id="other-title">Other products</h2>
            <a class="text-link" href="{{ url('/products') }}">View all products</a>
        </div>

        <div class="pd-other-grid">
            @foreach ($others as $other)
                @php
                    $otherImage = optional($other->image)->file_path_absolute;
                    $summary    = \Illuminate\Support\Str::limit(strip_tags($other->excerpt ?: $other->content), 110);
                @endphp
                <article class="pd-card">
                    <div class="pd-card-media">
                        @if ($otherImage)
                            <img src="{{ $otherImage }}" alt="{{ optional($other->image)->alt ?: $other->title }}" loading="lazy" decoding="async">
                        @else
                            <div class="media-fallback" role="img" aria-label="{{ $other->title }}"><span>{{ $other->title }}</span></div>
                        @endif
                    </div>
                    <div class="pd-card-body">
                        <h3><a href="{{ url('/products/' . $other->slug) }}">{{ $other->title }}</a></h3>
                        @if ($summary)<p>{{ $summary }}</p>@endif
                        <div class="pd-card-foot">
                            <span class="pd-card-price">@if ($other->price !== null && $other->price !== '')${{ number_format((float) $other->price, 2) }}@endif</span>
                            <span class="tag" aria-hidden="true">View details →</span>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif
@endsection

@push('scripts')
<script>
    // Reveal the payment details only after "Buy now" is clicked.
    (function () {
        var btn = document.getElementById('buy-now');
        var panel = document.getElementById('payment-panel');
        if (!btn || !panel) return;

        btn.addEventListener('click', function () {
            var open = panel.hasAttribute('hidden');
            if (open) { panel.removeAttribute('hidden'); } else { panel.setAttribute('hidden', ''); }
            btn.setAttribute('aria-expanded', String(open));
            btn.textContent = open ? 'Hide payment details' : 'Buy now';
            if (open) panel.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        });
    })();
</script>
@endpush
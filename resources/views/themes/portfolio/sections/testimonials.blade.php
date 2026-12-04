@php $d = data_get($site, 'testimonials', []); @endphp
@if (! empty($d['items']))
<section class="section section-tint" id="testimonials" aria-labelledby="testimonials-title">
    <div class="container">
        <header class="section-head">
            <h2 id="testimonials-title" class="section-title">{{ $d['title'] ?? 'Testimonials' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
        </header>

        <div class="quote-grid">
            @foreach ($d['items'] as $t)
                <figure class="quote">
                    <blockquote><p>{{ $t['quote'] ?? '' }}</p></blockquote>
                    <figcaption>
                        <strong>{{ $t['name'] ?? '' }}</strong>
                        <span class="muted">{{ collect([$t['role'] ?? null, $t['company'] ?? null])->filter()->implode(', ') }}</span>
                    </figcaption>
                </figure>
            @endforeach
        </div>
    </div>
</section>
@endif

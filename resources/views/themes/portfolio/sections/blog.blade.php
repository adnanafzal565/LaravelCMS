@php $d = data_get($site, 'blog', []); @endphp
@if (! empty($d['items']))
<section class="section section-tint" id="blog" aria-labelledby="blog-title">
    <div class="container">
        <header class="section-head section-head-row">
            <div>
                <h2 id="blog-title" class="section-title">{{ $d['title'] ?? 'Blog' }}</h2>
                @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
            </div>
            @if (! empty($d['button']['label']))
                <a class="text-link" href="{{ $d['button']['url'] ?? '/blog' }}">{{ $d['button']['label'] }}</a>
            @endif
        </header>

        <div class="post-grid">
            @foreach ($d['items'] as $post)
                @php
                    try { $date = ! empty($post['date']) ? \Illuminate\Support\Carbon::parse($post['date']) : null; }
                    catch (\Throwable $e) { $date = null; }
                @endphp
                <article class="post">
                    <a class="post-media" href="{{ $post['url'] ?? '#' }}" tabindex="-1" aria-hidden="true">
                        @include('theme::partials.media', ['src' => $post['image'] ?? null, 'alt' => '', 'label' => 'Article'])
                    </a>
                    @if ($date)<time class="post-date" datetime="{{ $date->toDateString() }}">{{ $date->format('j M Y') }}</time>@endif
                    <h3><a href="{{ $post['url'] ?? '#' }}">{{ $post['title'] ?? '' }}</a></h3>
                    <p>{{ $post['excerpt'] ?? '' }}</p>
                </article>
            @endforeach
        </div>
    </div>
</section>
@endif

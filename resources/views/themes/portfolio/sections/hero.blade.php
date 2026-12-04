@php
    $d = data_get($site, 'hero', []);
    $photo = $d['photo'] ?? [];
@endphp
@if (! empty($d))
<section class="hero" id="home" aria-labelledby="hero-title">
    <div class="container hero-grid">
        <div class="hero-copy">
            <h1 id="hero-title">{{ $d['heading'] ?? data_get($site, 'site.tagline') }}</h1>
            @if (! empty($d['intro']))<p class="lead">{{ $d['intro'] }}</p>@endif

            <div class="btn-row">
                @if (! empty($d['primary_button']['label']))
                    <a class="btn btn-primary" href="{{ $d['primary_button']['url'] ?? '#' }}">{{ $d['primary_button']['label'] }}</a>
                @endif
                @if (! empty($d['secondary_button']['label']))
                    <a class="btn btn-ghost" href="{{ $d['secondary_button']['url'] ?? '#' }}">{{ $d['secondary_button']['label'] }}</a>
                @endif
            </div>

            @if (! empty($d['points']))
                <ul class="check-list">
                    @foreach ($d['points'] as $point)<li>{{ $point }}</li>@endforeach
                </ul>
            @endif
        </div>

        @if (! empty($photo['image']))
            <div class="hero-visual">
                <figure class="hero-photo">
                    <div class="hero-photo-frame">
                        @include('theme::partials.media', ['src' => $photo['image'], 'alt' => $photo['alt'] ?? '', 'label' => $photo['alt'] ?? ''])
                    </div>
                </figure>
            </div>
        @endif
    </div>
</section>
@endif
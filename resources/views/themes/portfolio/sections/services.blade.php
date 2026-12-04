@php $d = data_get($site, 'services', []); @endphp
@if (! empty($d['items']))
<section class="section" id="services" aria-labelledby="services-title">
    <div class="container split">
        <header class="split-head">
            <h2 id="services-title" class="section-title">{{ $d['title'] ?? 'Services' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
        </header>

        <ul class="service-list">
            @foreach ($d['items'] as $s)
                <li class="service">
                    <h3>
                        @if (! empty($s['url']))<a href="{{ $s['url'] }}">{{ $s['title'] ?? '' }}</a>@else{{ $s['title'] ?? '' }}@endif
                    </h3>
                    <p>{{ $s['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ul>
    </div>
</section>
@endif

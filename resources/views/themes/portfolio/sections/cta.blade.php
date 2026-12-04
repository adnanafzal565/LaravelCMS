@php $d = data_get($site, 'cta', []); @endphp
@if (! empty($d['title']))
<section class="cta" aria-labelledby="cta-title">
    <div class="container cta-inner">
        <div>
            <h2 id="cta-title">{{ $d['title'] }}</h2>
            @if (! empty($d['text']))<p>{{ $d['text'] }}</p>@endif
        </div>
        <div class="btn-row">
            @if (! empty($d['button']['label']))<a class="btn btn-primary" href="{{ $d['button']['url'] ?? '#' }}">{{ $d['button']['label'] }}</a>@endif
            @if (! empty($d['secondary']['label']))<a class="text-link" href="{{ $d['secondary']['url'] ?? '#' }}">{{ $d['secondary']['label'] }}</a>@endif
        </div>
    </div>
</section>
@endif

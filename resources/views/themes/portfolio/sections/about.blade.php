@php $d = data_get($site, 'about', []); @endphp
@if (! empty($d))
<section class="section" id="about" aria-labelledby="about-title">
    <div class="container about-grid">
        <div>
            <h2 id="about-title" class="section-title">{{ $d['title'] ?? 'About' }}</h2>
            @foreach (($d['paragraphs'] ?? []) as $p)
                <p class="prose">{{ $p }}</p>
            @endforeach
            @if (! empty($d['photo_caption']))
                <p class="muted small">{{ $d['photo_caption'] }}</p>
            @endif
        </div>

        @if (! empty($d['principles']))
        <ul class="principles">
            @foreach ($d['principles'] as $p)
                <li>
                    <h3>{{ $p['title'] ?? '' }}</h3>
                    <p>{{ $p['text'] ?? '' }}</p>
                </li>
            @endforeach
        </ul>
        @endif
    </div>
</section>
@endif

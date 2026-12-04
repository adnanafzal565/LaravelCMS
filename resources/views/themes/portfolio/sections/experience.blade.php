@php $d = data_get($site, 'experience', []); @endphp
@if (! empty($d['items']))
<section class="section" id="experience" aria-labelledby="experience-title">
    <div class="container split">
        <header class="split-head">
            <h2 id="experience-title" class="section-title">{{ $d['title'] ?? 'Experience' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
        </header>

        <ol class="timeline">
            @foreach ($d['items'] as $e)
                <li class="timeline-item">
                    <p class="timeline-date">{{ $e['duration'] ?? '' }}</p>
                    <h3>{{ $e['role'] ?? '' }}<span class="muted">, {{ $e['company'] ?? '' }}</span></h3>
                    <p>{{ $e['description'] ?? '' }}</p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@endif

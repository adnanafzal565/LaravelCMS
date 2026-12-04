@php $d = data_get($site, 'projects', []); @endphp
@if (! empty($d['items']))
<section class="section section-tint" id="portfolio" aria-labelledby="projects-title">
    <div class="container">
        <header class="section-head">
            <h2 id="projects-title" class="section-title">{{ $d['title'] ?? 'Projects' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
        </header>

        <div class="project-grid">
            @foreach ($d['items'] as $p)
                <article class="project {{ ! empty($p['featured']) ? 'project-featured' : '' }}">
                    <div class="project-media">
                        @include('theme::partials.media', ['src' => $p['image'] ?? null, 'alt' => ($p['name'] ?? '') . ' screenshot', 'label' => $p['category'] ?? ($p['name'] ?? '')])
                    </div>
                    <div class="project-body">
                        @if (! empty($p['category']))<p class="tag">{{ $p['category'] }}</p>@endif
                        <h3>{{ $p['name'] ?? '' }}</h3>
                        <p>{{ $p['description'] ?? '' }}</p>
                        @if (! empty($p['technologies']))
                            <ul class="chips chips-sm">
                                @foreach ($p['technologies'] as $t)<li>{{ $t }}</li>@endforeach
                            </ul>
                        @endif
                        @if (! empty($p['url']))
                            <a class="text-link" href="{{ $p['url'] }}">{{ $p['link_label'] ?? 'View project' }}<span class="sr-only">: {{ $p['name'] ?? '' }}</span></a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>

        @if (! empty($d['button']['label']))
            <div class="section-foot"><a class="btn btn-ghost" href="{{ $d['button']['url'] ?? '#' }}">{{ $d['button']['label'] }}</a></div>
        @endif
    </div>
</section>
@endif

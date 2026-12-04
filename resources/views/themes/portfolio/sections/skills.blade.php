@php $d = data_get($site, 'skills', []); @endphp
@if (! empty($d['categories']))
<section class="section section-tint" id="skills" aria-labelledby="skills-title">
    <div class="container">
        <header class="section-head">
            <h2 id="skills-title" class="section-title">{{ $d['title'] ?? 'Skills' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif
        </header>

        <div class="skills-list">
            @foreach ($d['categories'] as $cat)
                <div class="skill-row">
                    <h3>{{ $cat['name'] ?? '' }}</h3>
                    <ul class="chips">
                        @foreach (($cat['items'] ?? []) as $item)<li>{{ $item }}</li>@endforeach
                    </ul>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

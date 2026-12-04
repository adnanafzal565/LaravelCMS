@php $items = data_get($site, 'stats.items', []); @endphp
@if (! empty($items))
<section class="stats" aria-label="Key figures">
    <div class="container">
        <dl class="stats-grid">
            @foreach ($items as $s)
                <div class="stat">
                    <dt>{{ $s['label'] ?? '' }}</dt>
                    <dd>{{ $s['value'] ?? '' }}</dd>
                </div>
            @endforeach
        </dl>
    </div>
</section>
@endif

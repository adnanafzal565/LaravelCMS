@php
    $f       = data_get($site, 'footer', []);
    $contact = data_get($site, 'contact', []);
@endphp
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand" href="{{ url('/') }}">
                <span class="brand-mark" aria-hidden="true">{{ data_get($site, 'site.logo.mark', 'A') }}</span>
                <span class="brand-text">{{ data_get($site, 'site.name') }}</span>
            </a>
            @if (! empty($f['description']))
                <p>{{ $f['description'] }}</p>
            @endif
        </div>

        @foreach (($f['columns'] ?? []) as $col)
            <nav class="footer-col" aria-label="{{ $col['title'] ?? 'Footer' }}">
                <h2>{{ $col['title'] ?? '' }}</h2>
                <ul>
                    @foreach (($col['links'] ?? []) as $l)
                        <li><a href="{{ $l['url'] ?? '#' }}">{{ $l['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            </nav>
        @endforeach

        <div class="footer-col">
            <h2>Get in touch</h2>
            <ul>
                @if (! empty($contact['email']))<li><a href="mailto:{{ $contact['email'] }}">{{ $contact['email'] }}</a></li>@endif
                @if (! empty($contact['phone']))<li><a href="tel:{{ preg_replace('/[^+\d]/', '', $contact['phone']) }}">{{ $contact['phone'] }}</a></li>@endif
                @if (! empty($contact['location']))<li>{{ $contact['location'] }}</li>@endif
            </ul>
            @if (! empty($contact['social']))
                <ul class="social-list">
                    @foreach ($contact['social'] as $s)
                        <li><a href="{{ $s['url'] ?? '#' }}" target="_blank" rel="noopener noreferrer">{{ $s['label'] ?? '' }}</a></li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    <div class="container footer-bottom">
        <p>&copy; {{ date('Y') }} {{ $f['copyright'] ?? data_get($site, 'site.name') }}</p>
    </div>
</footer>

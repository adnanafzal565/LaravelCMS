@php
    $logo   = data_get($site, 'site.logo', []);
    $links  = data_get($site, 'navigation.links', []);
    $button = data_get($site, 'navigation.button');
@endphp
<header class="site-header" id="top">
    <div class="container header-inner">
        <a class="brand" href="{{ url('/') }}" aria-label="{{ data_get($site, 'site.name') }} home">
            @if (! empty($logo['image']))
                <img src="{{ asset($logo['image']) }}" alt="{{ data_get($site, 'site.name') }}" height="32">
            @else
                <span class="brand-mark" aria-hidden="true">{{ $logo['mark'] ?? 'A' }}</span>
                <span class="brand-text">{{ $logo['text'] ?? data_get($site, 'site.name') }}</span>
            @endif
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav">
            <span class="sr-only">Menu</span>
            <span class="nav-toggle-bars" aria-hidden="true"></span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Main">
            <ul>
                @foreach ($links as $link)
                    <li><a href="{{ $link['url'] ?? '#' }}">{{ $link['label'] ?? '' }}</a></li>
                @endforeach
            </ul>
            @if (! empty($button['label']))
                <a class="btn btn-primary btn-sm" href="{{ $button['url'] ?? '#' }}">{{ $button['label'] }}</a>
            @endif
        </nav>
    </div>
</header>

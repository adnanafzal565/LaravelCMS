<!DOCTYPE html>
<html lang="{{ data_get($site, 'site.language', 'en') }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', data_get($site, 'site.name', config('app.name')) . ' | ' . data_get($site, 'site.tagline', ''))</title>
    <meta name="description" content="{{ data_get($site, 'site.meta_description', '') }}">
    <meta name="theme-color" content="#FFFFFF">
    <link rel="stylesheet" href="{{ asset('themes/' . active_theme() . '/css/home.css') }}">
    @stack('head')

    <script src="{{ asset('/js/react.development.js') }}"></script>
    <script src="{{ asset('/js/react-dom.development.js') }}"></script>
    <script src="{{ asset('/js/babel.min.js') }}"></script>
    <script src="{{ asset('/js/html-react-parser.min.js') }}"></script>
    <script src="{{ asset('/js/sweetalert2@11.js') }}"></script>
    <script src="{{ asset('/js/axios.min.js') }}"></script>
    <script src="{{ asset('/js/fontawesome.js') }}"></script>

    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-4328287883552246"
     crossorigin="anonymous"></script>
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>

    @include('theme::partials.header')

    <main id="main">
        @yield('content')
    </main>

    @include('theme::partials.footer')

    <script src="{{ asset('themes/' . active_theme() . '/js/home.js') }}" defer></script>
    @stack('scripts')
</body>
</html>

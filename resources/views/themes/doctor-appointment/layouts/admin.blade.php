@php
    $general = \App\Modules\DoctorAppointment\Services\LandingContent::section("general");
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="robots" content="noindex, nofollow" />

    <title>@yield("title", "Admin") - {{ $general["clinic_name"] }}</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('/img/favicon.ico') }}" />
    <link rel="stylesheet" href="{{ asset('/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('themes/' . active_theme() . '/css/style.css?v=' . time()) }}" />

    @stack("head")
</head>
{{-- hidden until app.js has confirmed the visitor is an administrator ("da-verified") --}}
<body class="da-admin da-ui">

    @include ("theme::layouts/globals", ["page_type" => "admin"])

    <div class="da-admin-shell">
        <aside class="da-admin-sidebar">
            {{-- like the account switcher of the Stripe dashboard: a coloured square and the name --}}
            <a class="da-admin-brand" href="{{ url('doctor-appointment/admin') }}">
                <span class="da-admin-brand-mark">{{ mb_strtoupper(mb_substr($general["clinic_name"], 0, 1)) }}</span>

                <span class="da-admin-brand-text">
                    <span class="da-admin-brand-name">{{ $general["clinic_name"] }}</span>
                    <small>Admin panel</small>
                </span>
            </a>

            @include ("DoctorAppointment::partials/admin-sidebar")
        </aside>

        <div class="da-admin-content">
            <header class="da-admin-topbar">
                <a href="{{ route('home') }}" target="_blank" class="da-topbar-link"><i class="fa-solid fa-arrow-up-right-from-square"></i> View website</a>
                <span class="da-user-name da-topbar-name"></span>
                <a href="#" class="da-topbar-link" onclick="da_logout(event)">Logout</a>
                <span class="da-avatar"></span>
            </header>

            <main class="da-admin-main">
                <div class="da-container">
                    @yield("main")
                </div>
            </main>
        </div>
    </div>

    @include ("theme::layouts/scripts")
</body>
</html>
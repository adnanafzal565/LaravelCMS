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
<body class="da-admin">

    @include ("theme::layouts/globals", ["page_type" => "admin"])

    <div class="da-admin-shell">
        <aside class="da-admin-sidebar">
            <a class="da-admin-brand" href="{{ url('doctor-appointment/admin') }}">
                <i class="fa-solid fa-user-doctor"></i>
                <span>{{ $general["clinic_name"] }}</span>
                <small>Admin panel</small>
            </a>

            @include ("DoctorAppointment::partials/admin-sidebar")
        </aside>

        <div class="da-admin-content">
            <header class="da-admin-topbar">
                <a href="{{ route('home') }}" target="_blank" class="me-3"><i class="fa-solid fa-arrow-up-right-from-square"></i> View website</a>
                <span class="da-user-name me-3"></span>
                <a href="#" onclick="da_logout(event)">Logout</a>
            </header>

            <main class="da-admin-main">
                @yield("main")
            </main>
        </div>
    </div>

    @include ("theme::layouts/scripts")
</body>
</html>
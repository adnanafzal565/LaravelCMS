@php
    $general = \App\Modules\DoctorAppointment\Services\LandingContent::section("general");
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>@yield("title", $general["clinic_name"])</title>

    @stack("meta")

    <link rel="icon" type="image/x-icon" href="{{ asset('/img/favicon.ico') }}" />
    <link rel="stylesheet" href="{{ asset('/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('themes/' . active_theme() . '/css/style.css?v=' . time()) }}" />

    @stack("head")
</head>
<body class="da-public da-ui">

    @include ("theme::layouts/globals", ["page_type" => "public"])

    <div class="da-page">
        <header class="da-header">
            <nav class="navbar navbar-expand-lg container">
                <a class="navbar-brand da-brand" href="{{ route('home') }}">
                    @if ($general["logo"] !== "")
                        <img src="{{ url($general['logo']) }}" alt="{{ $general['clinic_name'] }}" class="da-brand-logo" />
                    @else
                        <i class="fa-solid fa-user-doctor"></i>
                    @endif

                    <span>{{ $general["clinic_name"] }}</span>
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#da-menu"
                    aria-controls="da-menu" aria-expanded="false" aria-label="Menu">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="da-menu">
                    <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#about">About</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#services">Services</a></li>
                        <li class="nav-item"><a class="nav-link" href="{{ route('home') }}#contact">Contact</a></li>

                        <li class="nav-item">
                            <a class="btn da-btn-primary" href="{{ url('doctor-appointment/book') }}">Book an appointment</a>
                        </li>

                        {{-- who is logged in is only known after /api/me answered (app.js sets a class on <body>) --}}
                        <li class="nav-item da-guest-only">
                            <a class="nav-link" href="{{ route('login') }}">Login</a>
                        </li>

                        <li class="nav-item da-guest-only">
                            <a class="nav-link" href="{{ route('register') }}">Register</a>
                        </li>

                        <li class="nav-item dropdown da-user-only">
                            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="fa-solid fa-circle-user"></i> <span class="da-user-name"></span>
                            </a>

                            <ul class="dropdown-menu dropdown-menu-end">
                                {{-- the extra actions of an administrator --}}
                                <li class="da-admin-only">
                                    <a class="dropdown-item fw-semibold" href="{{ url('doctor-appointment/admin') }}">
                                        <i class="fa-solid fa-gauge"></i> Admin panel
                                    </a>
                                </li>

                                <li class="da-admin-only"><hr class="dropdown-divider" /></li>

                                <li><a class="dropdown-item" href="{{ route('profile') }}">My profile</a></li>
                                <li><a class="dropdown-item" href="#" onclick="da_logout(event)">Logout</a></li>
                            </ul>
                        </li>
                    </ul>
                </div>
            </nav>
        </header>

        <main>
            @yield("main")
        </main>

        @include ("theme::layouts/footer")
    </div>

    @include ("theme::layouts/scripts")
</body>
</html>
@php
    // Pages that set @section("app_shell") get the sidebar + top bar (logged-in app).
    // Everything else (login, register, home...) gets the simple guest layout.
    $is_shell = trim($__env->yieldContent("app_shell")) !== "";
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />

    <title>@yield("title", site_title())</title>

    <link rel="icon" type="image/x-icon" href="{{ asset('/img/favicon.ico') }}" />
    <link rel="stylesheet" href="{{ asset('/css/bootstrap.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('themes/' . active_theme() . '/css/style.css?v=' . time()) }}" />

    @stack("head")
</head>
<body class="pm-app">

    {{-- same globals as the default theme, because the copied auth pages use them --}}
    <input type="hidden" id="base_url" value="{{ env('APP_URL') }}" />
    <input type="hidden" id="route_login" value="{{ route('login') }}" />
    <input type="hidden" id="route_register" value="{{ route('register') }}" />
    <input type="hidden" id="route_profile" value="{{ route('pages.show', ['slug' => 'profile']) }}" />
    <input type="hidden" id="route_admin_dashboard" value="{{ route('admin.dashboard') }}" />
    <input type="hidden" id="route_api_keys" value="{{ route('api_keys.index') }}" />
    <input type="hidden" id="route_apps_detail" value="{{ route('apps.detail') }}" />
    <input type="hidden" id="api_key_header_key" value="{{ api_key_header_key() }}" />

    <script>
        const baseUrl = document.getElementById("base_url").value;
        const route_login = document.getElementById("route_login").value;
        const route_register = document.getElementById("route_register").value;
        const route_profile = document.getElementById("route_profile").value;
        const route_admin_dashboard = document.getElementById("route_admin_dashboard").value;
        const route_api_keys = document.getElementById("route_api_keys").value;
        const route_apps_detail = document.getElementById("route_apps_detail").value;
        const api_key_header_key = document.getElementById("api_key_header_key").value;
        const pm_is_shell = {{ $is_shell ? "true" : "false" }};
    </script>

    @if ($is_shell)
        <div class="pm-shell">
            <aside class="pm-sidebar">
                {{-- like the account switcher of the Stripe dashboard: a coloured square and the name --}}
                <a class="pm-brand" href="{{ url('project-manager') }}">
                    <span class="pm-brand-mark">{{ mb_strtoupper(mb_substr(site_title(), 0, 1)) }}</span>
                    <span class="pm-brand-name">{{ site_title() }}</span>
                </a>

                @includeIf("ProjectManager::partials/sidebar")
            </aside>

            <div class="pm-content">
                <header class="pm-topbar">
                    <span id="pm-user-name" class="pm-topbar-name"></span>
                    <a href="{{ route('profile') }}" class="pm-topbar-link">Profile</a>
                    <a href="#" class="pm-topbar-link" onclick="pm_logout(event)">Logout</a>
                    <span id="pm-user-avatar" class="pm-avatar"></span>
                </header>

                <main class="pm-main">
                    <div class="pm-container">
                        @yield("main")
                    </div>
                </main>

                @include ("theme::layouts/footer")
            </div>
        </div>
    @else
        <div class="pm-guest">
        <header class="container py-3 d-flex justify-content-between align-items-center">
            <a class="pm-brand-guest" href="{{ route('home') }}">{{ site_title() }}</a>

            <nav>
                <span class="pm-guest-only">
                    <a href="{{ route('login') }}" class="me-3">Login</a>
                    <a href="{{ route('register') }}">Register</a>
                </span>

                <span class="pm-user-only" style="display: none;">
                    <a href="{{ url('project-manager') }}" class="me-3">Open app</a>
                    <a href="{{ route('profile') }}" class="me-3">Profile</a>
                    <a href="#" onclick="pm_logout(event)">Logout</a>
                </span>
            </nav>
        </header>

        <main>
            @yield("main")
        </main>

        @include ("theme::layouts/footer")
        </div>
    @endif

    <script src="{{ asset('/js/jquery.js') }}"></script>
    <script src="{{ asset('/js/bootstrap.bundle.js') }}"></script>
    <script src="{{ asset('/js/react.development.js') }}"></script>
    <script src="{{ asset('/js/react-dom.development.js') }}"></script>
    <script src="{{ asset('/js/babel.min.js') }}"></script>
    <script src="{{ asset('/js/html-react-parser.min.js') }}"></script>
    <script src="{{ asset('/js/sweetalert2@11.js') }}"></script>
    <script src="{{ asset('/js/axios.min.js') }}"></script>
    <script src="{{ asset('/js/fontawesome.js') }}"></script>
    <script src="{{ asset('/js/script.js?v=' . time()) }}"></script>
    <script src="{{ asset('themes/' . active_theme() . '/js/app.js?v=' . time()) }}"></script>

    @stack("scripts")
</body>
</html>

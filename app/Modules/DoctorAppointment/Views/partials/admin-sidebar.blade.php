@php
    $path = trim(request()->path(), "/");

    // the pages of the free admin panel (a link is added here when its page is built)
    $free_links = [
        "doctor-appointment/admin" => ["Dashboard", "fa-gauge"],
        "doctor-appointment/admin/landing" => ["Landing page", "fa-pager"],
        "doctor-appointment/admin/schedule" => ["Schedule", "fa-calendar-days"],
    ];

    $premium_icons = [
        "chat" => "fa-comments",
        "reminders" => "fa-bell",
        "billing" => "fa-file-invoice-dollar",
        "lab-tests" => "fa-flask",
        "patient-portal" => "fa-door-open",
    ];
@endphp

<ul class="nav flex-column da-admin-nav">
    @foreach ($free_links as $uri => $link)
        <li class="nav-item">
            <a class="nav-link {{ ($uri === 'doctor-appointment/admin' ? $path === $uri : str_starts_with($path, $uri)) ? 'active' : '' }}"
                href="{{ url($uri) }}">
                <i class="fa-solid {{ $link[1] }}"></i> {{ $link[0] }}
            </a>
        </li>
    @endforeach

    {{-- the "Premium" heading only appears in the free edition, where it shows what could be bought --}}
    @if (!is_premium())
        <li class="da-admin-nav-heading">Premium</li>
    @endif

    @foreach (config("doctor_appointment.premium_features") as $key => $feature)
        <li class="nav-item">
            <a class="nav-link {{ str_starts_with($path, 'doctor-appointment/admin/' . $key) ? 'active' : '' }}"
                href="{{ url('doctor-appointment/admin/' . $key) }}">
                <i class="fa-solid {{ $premium_icons[$key] ?? 'fa-star' }}"></i> {{ $feature["name"] }}

                @if (!has_premium("doctor_appointment", $key))
                    <i class="fa-solid fa-lock da-lock"></i>
                @endif
            </a>
        </li>
    @endforeach
</ul>
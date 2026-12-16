@php
    $path = trim(request()->path(), "/");

    // free pages (links go live as each page is built)
    $free_links = [
        "project-manager" => ["Dashboard", "fa-gauge"],
        "project-manager/members" => ["Members", "fa-users"],
        "project-manager/projects" => ["Projects", "fa-folder-open"],
        "project-manager/tasks" => ["Tasks", "fa-list-check"],
        "project-manager/invoices" => ["Invoices", "fa-file-invoice-dollar"],
        "project-manager/chat" => ["Chat", "fa-comments"],
        "project-manager/ledger" => ["Ledger", "fa-book"],
    ];

    $premium_icons = [
        "time-tracking" => "fa-stopwatch",
        "ledger-reports" => "fa-scale-balanced",
        "payment-links" => "fa-credit-card",
    ];
@endphp

<ul class="nav flex-column pm-nav">
    @foreach ($free_links as $uri => $link)
        <li class="nav-item">
            <a class="nav-link {{ ($uri === 'project-manager' ? $path === $uri : str_starts_with($path, $uri)) ? 'active' : '' }}" href="{{ url($uri) }}">
                <i class="fa-solid {{ $link[1] }}"></i> {{ $link[0] }}

                @if ($uri === "project-manager/chat")
                    {{-- filled in by the theme's app.js --}}
                    <span id="pm-chat-badge" class="badge bg-danger ms-1 d-none"></span>
                @endif
            </a>
        </li>
    @endforeach

    {{-- the "Premium" heading only appears in the free edition, where it shows what could be bought --}}
    @if (!is_premium())
        <li class="pm-nav-heading">Premium</li>
    @endif

    @foreach (config("project_manager.premium_features") as $key => $feature)
        <li class="nav-item">
            <a class="nav-link {{ str_starts_with($path, 'project-manager/' . $key) ? 'active' : '' }}"
                href="{{ url('project-manager/' . $key) }}">
                <i class="fa-solid {{ $premium_icons[$key] ?? 'fa-star' }}"></i> {{ $feature["name"] }}

                @if (!has_premium("project_manager", $key))
                    <i class="fa-solid fa-lock pm-lock"></i>
                @endif
            </a>
        </li>
    @endforeach
</ul>

@extends ("theme::layouts/app")
@section ("title", "Dashboard")
@section ("app_shell", "1")

@section ("main")
    <h3 class="mb-4">Dashboard</h3>

    <div class="row g-3">
        @foreach ([
            "projects" => "Projects",
            "open_tasks" => "My open tasks",
            "unread_messages" => "Unread messages",
            "members" => "Members",
        ] as $key => $label)
            <div class="col-6 col-lg-3">
                <div class="card pm-stat">
                    <div class="card-body">
                        <div class="pm-stat-number" id="stat-{{ $key }}">-</div>
                        <div class="text-muted">{{ $label }}</div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
@endsection

{{-- @push runs after script.js is loaded, so ajax() exists --}}
@push ("scripts")
    <script>
        ajax("/api/project-manager/dashboard", null, function (response) {
            for (const key in response.stats) {
                document.getElementById("stat-" + key).innerText = response.stats[key];
            }
        });
    </script>
@endpush

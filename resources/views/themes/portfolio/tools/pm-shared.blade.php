@extends ("theme::layouts/app")
@section ("title", $project->name)

@section ("main")

  <div class="container py-5">
    <div id="pm-root">
      <p class="text-muted">Loading…</p>
    </div>
  </div>

  @php
    $config = [
      "mode" => "shared",
      "dataUrl" => route("pm.shared.data", $token),
      "currencies" => \App\Http\Controllers\ProjectManagementController::CURRENCIES,
    ];
  @endphp

  <input type="hidden" id="pm-config" value="{{ json_encode($config) }}" />

  <script>
    window.PM_CONFIG = JSON.parse(document.getElementById("pm-config").value);
  </script>

  <script type="text/babel" src="{{ asset('components/ProjectManagement.js') }}"></script>

  <script type="text/babel">
    ReactDOM.createRoot(document.getElementById('pm-root')).render(<ProjectManagement />);
  </script>

@endsection
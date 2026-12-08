@extends ("theme::layouts/app")
@section ("title", $info["name"] . " (Premium)")
@section ("app_shell", "1")

@section ("main")
    <h3 class="mb-4">{{ $info["name"] }}</h3>

    @include ("ProjectManager::partials/locked-card", ["feature" => $feature])
@endsection

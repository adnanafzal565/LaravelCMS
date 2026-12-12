@extends ("theme::layouts/admin")
@section ("title", $info["name"] . " (Premium)")

@section ("main")
    <h3 class="mb-4">{{ $info["name"] }}</h3>

    @include ("DoctorAppointment::partials/locked-card", ["feature" => $feature])
@endsection
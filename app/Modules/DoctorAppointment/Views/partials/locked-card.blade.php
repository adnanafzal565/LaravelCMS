@php
    $info = config("doctor_appointment.premium_features." . $feature);
@endphp

<div class="card text-center">
    <div class="card-body py-5">
        <h4>{{ $info["name"] }} <span class="badge bg-warning text-dark">Premium</span></h4>
        <p class="text-muted mb-0">{{ $info["description"] }}</p>
        <p class="text-muted">This feature is available in the premium edition only.</p>
    </div>
</div>
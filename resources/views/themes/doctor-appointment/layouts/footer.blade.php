@php
    $footer_general = \App\Modules\DoctorAppointment\Services\LandingContent::section("general");
    $footer_contact = \App\Modules\DoctorAppointment\Services\LandingContent::section("contact");
@endphp

<footer class="da-footer">
    <div class="container d-flex flex-column flex-md-row justify-content-between gap-2">
        <div>
            <strong>{{ $footer_general["clinic_name"] }}</strong>
            @if ($footer_general["tagline"] !== "")
                <div class="small">{{ $footer_general["tagline"] }}</div>
            @endif
        </div>

        <div class="small text-md-end">
            @if ($footer_contact["phone"] !== "")
                <div><i class="fa-solid fa-phone"></i> {{ $footer_contact["phone"] }}</div>
            @endif

            @if ($footer_contact["email"] !== "")
                <div><i class="fa-solid fa-envelope"></i> {{ $footer_contact["email"] }}</div>
            @endif

            <div>&copy; {{ date("Y") }} {{ $footer_general["clinic_name"] }}</div>
        </div>
    </div>
</footer>
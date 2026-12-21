@extends ("theme::layouts/app")

@php
    // the content is edited in the admin panel (Landing page); what was never edited shows a default
    $content = \App\Modules\DoctorAppointment\Services\LandingContent::all();

    $general = $content["general"];
    $hero = $content["hero"];
    $about = $content["about"];
    $services = $content["services"];
    $testimonials = $content["testimonials"];
    $faq = $content["faq"];
    $contact = $content["contact"];
    $seo = $content["seo"];

    // wa.me wants the number as digits only
    $whatsapp_digits = preg_replace("/\D+/", "", $contact["whatsapp"]);

    // the opening hours the doctor set in the admin panel (Schedule): empty until some hours are set
    $hours_summary = \App\Modules\DoctorAppointment\Services\ScheduleService::weeklySummary();

    $has_contact = $contact["phone"] !== "" || $contact["email"] !== "" || $whatsapp_digits !== ""
        || $contact["address"] !== "" || $contact["hours_note"] !== "" || $contact["map_embed_url"] !== ""
        || count($hours_summary) > 0;
@endphp

@section ("title", $seo["title"] !== "" ? $seo["title"] : $general["clinic_name"])

@if ($seo["description"] !== "")
    @push ("meta")
        <meta name="description" content="{{ $seo['description'] }}" />
    @endpush
@endif

@section ("main")

    {{-- ===== hero ===== --}}
    <section class="da-hero">
        <div class="container">
            <div class="row align-items-center g-5">
                <div class="col-lg-6">
                    <h1 class="da-hero-heading">{{ $hero["heading"] }}</h1>

                    @if ($hero["subheading"] !== "")
                        <p class="da-hero-sub">{{ $hero["subheading"] }}</p>
                    @endif

                    <a href="{{ url('doctor-appointment/book') }}" class="btn btn-lg da-btn-primary">
                        {{ $hero["button_text"] }}
                    </a>
                </div>

                <div class="col-lg-6 text-center">
                    @if ($hero["image"] !== "")
                        <img src="{{ url($hero['image']) }}" alt="" class="da-hero-image" />
                    @else
                        <div class="da-hero-placeholder"><i class="fa-solid fa-user-doctor"></i></div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ===== about the doctor ===== --}}
    <section class="da-section" id="about">
        <div class="container">
            <h2 class="da-title">{{ $about["title"] }}</h2>

            <div class="row g-5 align-items-center">
                <div class="col-md-4 text-center">
                    @if ($about["photo"] !== "")
                        <img src="{{ url($about['photo']) }}" alt="{{ $about['doctor_name'] }}" class="da-doctor-photo" />
                    @else
                        <div class="da-doctor-placeholder"><i class="fa-solid fa-user-doctor"></i></div>
                    @endif
                </div>

                <div class="col-md-8">
                    <h3 class="mb-1">{{ $about["doctor_name"] }}</h3>

                    @if ($about["specialty"] !== "")
                        <div class="da-accent fw-semibold">{{ $about["specialty"] }}</div>
                    @endif

                    @if ($about["experience"] !== "")
                        <div class="text-muted mb-3">{{ $about["experience"] }}</div>
                    @endif

                    @if ($about["bio"] !== "")
                        <p>{!! nl2br(e($about["bio"])) !!}</p>
                    @endif

                    @if (count($about["qualifications"]) > 0)
                        <div class="d-flex flex-wrap gap-2 mt-3">
                            @foreach ($about["qualifications"] as $qualification)
                                <span class="da-chip">{{ $qualification }}</span>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- ===== services ===== --}}
    @if (count($services["items"]) > 0)
        <section class="da-section da-section-alt" id="services">
            <div class="container">
                <h2 class="da-title">{{ $services["title"] }}</h2>

                @if ($services["intro"] !== "")
                    <p class="da-intro">{{ $services["intro"] }}</p>
                @endif

                <div class="row g-4">
                    @foreach ($services["items"] as $service)
                        <div class="col-md-6 col-lg-4">
                            <div class="da-card h-100">
                                <div class="da-card-icon"><i class="fa-solid {{ $service['icon'] ?: 'fa-stethoscope' }}"></i></div>
                                <h5>{{ $service["title"] }}</h5>

                                @if (($service["description"] ?? "") !== "")
                                    <p class="text-muted mb-0">{{ $service["description"] }}</p>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===== testimonials ===== --}}
    @if (count($testimonials["items"]) > 0)
        <section class="da-section" id="testimonials">
            <div class="container">
                <h2 class="da-title">{{ $testimonials["title"] }}</h2>

                <div class="row g-4">
                    @foreach ($testimonials["items"] as $testimonial)
                        <div class="col-md-6 col-lg-4">
                            <div class="da-card h-100">
                                <p class="fst-italic">&ldquo;{{ $testimonial["text"] }}&rdquo;</p>
                                <div class="fw-semibold">{{ $testimonial["name"] }}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===== questions ===== --}}
    @if (count($faq["items"]) > 0)
        <section class="da-section da-section-alt" id="faq">
            <div class="container da-narrow">
                <h2 class="da-title">{{ $faq["title"] }}</h2>

                <div class="accordion" id="da-faq">
                    @foreach ($faq["items"] as $index => $item)
                        <div class="accordion-item">
                            <h2 class="accordion-header">
                                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse"
                                    data-bs-target="#da-faq-{{ $index }}" aria-expanded="false">
                                    {{ $item["question"] }}
                                </button>
                            </h2>

                            <div id="da-faq-{{ $index }}" class="accordion-collapse collapse" data-bs-parent="#da-faq">
                                <div class="accordion-body">{!! nl2br(e($item["answer"])) !!}</div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    {{-- ===== contact ===== --}}
    @if ($has_contact)
        <section class="da-section" id="contact">
            <div class="container">
                <h2 class="da-title">{{ $contact["title"] }}</h2>

                <div class="row g-4">
                    <div class="col-lg-5">
                        <ul class="list-unstyled da-contact-list">
                            @if ($contact["address"] !== "")
                                <li><i class="fa-solid fa-location-dot"></i> {!! nl2br(e($contact["address"])) !!}</li>
                            @endif

                            @if ($contact["phone"] !== "")
                                <li><i class="fa-solid fa-phone"></i> <a href="tel:{{ $contact['phone'] }}">{{ $contact["phone"] }}</a></li>
                            @endif

                            @if ($whatsapp_digits !== "")
                                <li><i class="fa-brands fa-whatsapp"></i> <a href="https://wa.me/{{ $whatsapp_digits }}" target="_blank" rel="noopener">WhatsApp</a></li>
                            @endif

                            @if ($contact["email"] !== "")
                                <li><i class="fa-solid fa-envelope"></i> <a href="mailto:{{ $contact['email'] }}">{{ $contact["email"] }}</a></li>
                            @endif

                            @if ($contact["hours_note"] !== "")
                                <li><i class="fa-solid fa-clock"></i> {!! nl2br(e($contact["hours_note"])) !!}</li>
                            @endif
                        </ul>

                        @if (count($hours_summary) > 0)
                            <table class="da-hours">
                                @foreach ($hours_summary as $line)
                                    <tr class="{{ $line['text'] === 'Closed' ? 'da-hours-closed' : '' }}">
                                        <td>{{ $line["day"] }}</td>
                                        <td>{{ $line["text"] }}</td>
                                    </tr>
                                @endforeach
                            </table>
                        @endif

                        <a href="{{ url('doctor-appointment/book') }}" class="btn da-btn-primary mt-3">{{ $hero["button_text"] }}</a>
                    </div>

                    @if ($contact["map_embed_url"] !== "")
                        <div class="col-lg-7">
                            <iframe src="{{ $contact['map_embed_url'] }}" class="da-map" loading="lazy" allowfullscreen
                                referrerpolicy="no-referrer-when-downgrade" title="Map"></iframe>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif

    {{-- an extra action only an administrator sees (app.js shows it after the login check) --}}
    <a href="{{ url('doctor-appointment/admin/landing') }}" class="da-edit-fab da-admin-only">
        <i class="fa-solid fa-pen"></i> Edit this page
    </a>

@endsection
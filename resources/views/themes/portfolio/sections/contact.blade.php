@php
    $d = data_get($site, 'contact_section', []);
    $c = data_get($site, 'contact', []);
@endphp
@if (! empty($d) || ! empty($c))
<section class="section" id="contact" aria-labelledby="contact-title">
    <div class="container split">
        <header class="split-head">
            <h2 id="contact-title" class="section-title">{{ $d['title'] ?? 'Contact' }}</h2>
            @if (! empty($d['intro']))<p class="muted">{{ $d['intro'] }}</p>@endif

            <dl class="contact-list">
                @if (! empty($c['email']))<div><dt>Email</dt><dd><a href="mailto:{{ $c['email'] }}">{{ $c['email'] }}</a></dd></div>@endif
                @if (! empty($c['phone']))<div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^+\d]/', '', $c['phone']) }}">{{ $c['phone'] }}</a></dd></div>@endif
                @if (! empty($c['location']))<div><dt>Location</dt><dd>{{ $c['location'] }}</dd></div>@endif
                @if (! empty($c['response_time']))<div><dt>Response time</dt><dd>{{ $c['response_time'] }}</dd></div>@endif
            </dl>
        </header>

        @if (! empty($d['form_action']))
            <form class="form" method="post" action="{{ $d['form_action'] }}">
                @csrf
                <label>Name<input type="text" name="name" required autocomplete="name"></label>
                <label>Email<input type="email" name="email" required autocomplete="email"></label>
                <label>About your project<textarea name="message" rows="5" required></textarea></label>
                <button class="btn btn-primary" type="submit">Send message</button>
                @if (! empty($d['note']))<p class="muted small">{{ $d['note'] }}</p>@endif
            </form>
        @elseif (! empty($c['email']))
            <div class="contact-card">
                <p>{{ $c['availability'] ?? '' }}</p>
                <a class="btn btn-primary" href="mailto:{{ $c['email'] }}?subject={{ rawurlencode('Project enquiry') }}">Email me about your project</a>
                @if (! empty($d['note']))<p class="muted small">{{ $d['note'] }}</p>@endif
            </div>
        @endif
    </div>
</section>
@endif

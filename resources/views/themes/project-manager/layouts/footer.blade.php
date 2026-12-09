@php
    // the developer's name and website come from config/edition.php,
    // the contact details from the site settings (the same "email" and "whatsapp"
    // settings the default theme's footer shows)
    $developer = config("edition.developer");
    $contact = fetch_setting(["email", "whatsapp"]);

    $contact_links = [];

    if ($contact["email"] !== "")
    {
        $contact_links[] = ["label" => $contact["email"], "url" => "mailto:" . $contact["email"]];
    }

    // wa.me wants the number as digits only
    $whatsapp_digits = preg_replace("/\D+/", "", $contact["whatsapp"]);

    if ($whatsapp_digits !== "")
    {
        $contact_links[] = ["label" => "WhatsApp", "url" => "https://wa.me/" . $whatsapp_digits];
    }

    // nothing saved in the settings: send people to the developer's contact page
    if (count($contact_links) === 0)
    {
        $contact_links[] = ["label" => "Contact page", "url" => rtrim($developer["website"], "/") . "/contact"];
    }
@endphp

<footer class="pm-footer">
    <div>
        Developed by
        <a href="{{ $developer['website'] }}" target="_blank" rel="noopener">{{ $developer["name"] }}</a>
    </div>

    {{-- only the free edition advertises the premium version --}}
    @if (!is_premium())
        <div class="pm-footer-premium">
            Contact {{ $developer["name"] }} to buy the premium version:

            @foreach ($contact_links as $link)
                <a href="{{ $link['url'] }}" target="_blank" rel="noopener">{{ $link["label"] }}</a>@if (!$loop->last) &middot; @endif
            @endforeach
        </div>
    @endif
</footer>
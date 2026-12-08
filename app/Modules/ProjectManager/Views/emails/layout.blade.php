{{--
    Shared layout of every email sent by this module.

    Sections:  preheader (inbox preview text), heading, content, footer_note
    Table-based with inline CSS because email apps ignore most modern CSS.
--}}
@php
    $brand_color = "#4f46e5";
    $font = "-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif";
@endphp
<!DOCTYPE html>
<html lang="en" xmlns="http://www.w3.org/1999/xhtml">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <meta name="color-scheme" content="light" />
    <meta name="supported-color-schemes" content="light" />
    <title>@yield("heading")</title>

    <style>
        @media only screen and (max-width: 620px) {
            .email-card { padding: 28px 20px !important; }
            .email-container { width: 100% !important; }
            .email-heading { font-size: 22px !important; }
        }
    </style>
</head>
<body style="margin: 0; padding: 0; background-color: #f3f4f8;">

    {{-- inbox preview text, hidden inside the email itself --}}
    <div style="display: none; max-height: 0; overflow: hidden; opacity: 0; color: #f3f4f8; font-size: 1px; line-height: 1px;">
        @yield("preheader")
        &#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;&#847;&zwnj;&nbsp;
    </div>

    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" bgcolor="#f3f4f8">
        <tr>
            <td align="center" style="padding: 32px 12px;">

                <table role="presentation" class="email-container" width="560" border="0" cellpadding="0" cellspacing="0" style="width: 560px; max-width: 560px;">

                    {{-- brand header --}}
                    <tr>
                        <td align="center" style="padding: 0 0 20px 0; font-family: {!! $font !!}; font-size: 20px; font-weight: 700; color: #1e1b4b;">
                            <a href="{{ url('/') }}" style="color: #1e1b4b; text-decoration: none;">{{ site_title() }}</a>
                        </td>
                    </tr>

                    {{-- card --}}
                    <tr>
                        <td class="email-card" bgcolor="#ffffff" style="background-color: #ffffff; border-radius: 12px; border-top: 4px solid {{ $brand_color }}; padding: 40px 40px 32px 40px; font-family: {!! $font !!}; color: #374151; font-size: 16px; line-height: 1.6;">

                            <h1 class="email-heading" style="margin: 0 0 16px 0; font-size: 26px; line-height: 1.3; color: #111827; font-weight: 700;">
                                @yield("heading")
                            </h1>

                            @yield("content")

                        </td>
                    </tr>

                    {{-- footer --}}
                    <tr>
                        <td align="center" style="padding: 24px 20px 0 20px; font-family: {!! $font !!}; font-size: 13px; line-height: 1.6; color: #6b7280;">
                            @hasSection("footer_note")
                                <p style="margin: 0 0 8px 0;">@yield("footer_note")</p>
                            @endif

                            <p style="margin: 0;">&copy; {{ date("Y") }} {{ site_title() }}</p>
                        </td>
                    </tr>

                </table>

            </td>
        </tr>
    </table>

</body>
</html>

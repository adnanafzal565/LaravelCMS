{{-- usage: @include("ProjectManager::emails/partials/button", ["url" => $url, "label" => "Open"]) --}}
<table role="presentation" border="0" cellpadding="0" cellspacing="0" style="margin: 28px 0;">
    <tr>
        <td align="center" bgcolor="#4f46e5" style="border-radius: 8px; background-color: #4f46e5;">
            <a href="{{ $url }}" target="_blank"
                style="display: inline-block; padding: 14px 32px; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; font-size: 16px; font-weight: 600; color: #ffffff; text-decoration: none; border-radius: 8px;">
                {{ $label }}
            </a>
        </td>
    </tr>
</table>

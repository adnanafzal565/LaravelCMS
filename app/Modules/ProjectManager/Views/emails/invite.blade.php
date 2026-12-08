@extends ("ProjectManager::emails/layout")

@section ("preheader", $invited_by . " added you to " . site_title() . ". Set your password to get started.")

@section ("heading", "You're invited to " . site_title())

@section ("content")
    <p style="margin: 0 0 16px 0;">Hi {{ $name }},</p>

    <p style="margin: 0 0 16px 0;">
        <strong>{{ $invited_by }}</strong> added you to <strong>{{ site_title() }}</strong>
        as a
        <span style="display: inline-block; padding: 2px 10px; background-color: #eef2ff; color: #4338ca; border-radius: 999px; font-size: 14px; font-weight: 600;">{{ ucwords(str_replace("_", " ", $role)) }}</span>.
    </p>

    <p style="margin: 0;">
        Choose a password to activate your account. After that you can follow
        your projects, tasks and conversations in one place.
    </p>

    @include ("ProjectManager::emails/partials/button", [
        "url" => $set_password_url,
        "label" => "Set my password",
    ])

    <p style="margin: 0 0 20px 0; font-size: 14px; color: #6b7280;">
        This link expires in <strong>{{ $expires_in }}</strong>. If it has expired,
        ask {{ $invited_by }} to send you a new invitation.
    </p>

    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0">
        <tr>
            <td bgcolor="#f9fafb" style="background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 14px 16px; font-size: 13px; line-height: 1.5; color: #6b7280;">
                Button not working? Copy and paste this link into your browser:<br>
                <a href="{{ $set_password_url }}" style="color: #4f46e5; word-break: break-all;">{{ $set_password_url }}</a>
            </td>
        </tr>
    </table>
@endsection

@section ("footer_note", "You received this email because someone added you to " . site_title() . ". If you were not expecting it, you can safely ignore it.")

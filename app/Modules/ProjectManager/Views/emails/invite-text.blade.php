Hi {{ $name }},

{{ $invited_by }} added you to {{ site_title() }} as a {{ ucwords(str_replace("_", " ", $role)) }}.

Choose your password to activate your account:
{{ $set_password_url }}

This link expires in {{ $expires_in }}. If it has expired, ask {{ $invited_by }} to send you a new invitation.

If you were not expecting this email, you can safely ignore it.

{{ site_title() }}

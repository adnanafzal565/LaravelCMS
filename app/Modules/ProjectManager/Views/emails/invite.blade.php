<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Invitation</title>
</head>
<body style="font-family: Arial, sans-serif; background: #f6f6f6; padding: 20px;">

    <div style="max-width: 600px; margin: auto; background: #ffffff; padding: 20px; border-radius: 8px;">

        <h2 style="color: #333;">Hi {{ $name }},</h2>

        <p>
            {{ $invited_by }} has added you to {{ site_title() }}
            as <strong>{{ ucwords(str_replace("_", " ", $role)) }}</strong>.
        </p>

        <p>Click the button below to choose your password and log in.</p>

        <p>
            <a href="{{ $set_password_url }}"
                style="display: inline-block; padding: 10px 18px; background: #4f46e5; color: #ffffff; text-decoration: none; border-radius: 6px;">
                Set my password
            </a>
        </p>

        <p style="font-size: 12px; color: #888;">
            If the button does not work, copy this link into your browser:<br>
            {{ $set_password_url }}
        </p>

    </div>

</body>
</html>

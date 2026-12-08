<?php

namespace App\Modules\ProjectManager\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class InviteMail extends Mailable
{
    use SerializesModels;

    public function __construct(
        public string $name,
        public string $invited_by,
        public string $role,
        public string $set_password_url,
        public string $expires_in
    ) {
    }

    public function build()
    {
        // an HTML version and a plain-text version, so every mail app can show it
        return $this->subject($this->invited_by . " invited you to " . site_title())
            ->view("ProjectManager::emails/invite")
            ->text("ProjectManager::emails/invite-text");
    }
}

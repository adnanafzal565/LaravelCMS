<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Models\PasswordResetToken;
use App\Models\User;
use App\Modules\ProjectManager\Mail\InviteMail;
use App\Modules\ProjectManager\Models\Member;

use DB;
use Str;
use Mail;
use Validator;

class MemberController extends ModuleController
{
    // page shell, the list is loaded by fetch() below
    public function index()
    {
        return view("ProjectManager::members");
    }

    public function fetch()
    {
        // whereHas("user") skips members whose site account was deleted
        $members = Member::with("user")
            ->whereHas("user")
            ->get()
            ->sortBy(fn (Member $member) => mb_strtolower($member->user->name))
            ->values()
            ->map(fn (Member $member) => [
                "user_id" => $member->user_id,
                "name" => $member->user->name,
                "email" => $member->user->email,
                "role" => $member->role,
                "company" => $member->company,
                "phone" => $member->phone,
                "created_at" => $member->created_at,
            ]);

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "members" => $members,
            "roles" => Member::ROLES,
            "me" => [
                "user_id" => $this->member()->user_id,
                "role" => $this->member()->role,
            ],
        ]);
    }

    public function invite()
    {
        if ($denied = $this->manager_only()) return $denied;

        $validator = Validator::make(request()->all(), [
            "name" => "required|max:255",
            "email" => "required|email|max:255",
            "role" => "required|in:" . implode(",", Member::ROLES),
            "company" => "nullable|max:255",
            "phone" => "nullable|max:50",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $name = trim(request()->name);
        $email = Str::lower(trim(request()->email));

        $user = User::withTrashed()->where("email", $email)->first();
        $is_new_user = false;

        if ($user?->trashed())
        {
            return $this->error("This email belongs to a deleted account.");
        }

        if ($user)
        {
            if (Member::forUser($user->id))
            {
                return $this->error("This person is already a member.");
            }
        }
        else
        {
            // the random password is hashed by the User model; the person
            // chooses their own through the invitation link
            $user = User::create([
                "name" => $name,
                "username" => strtok($email, "@") . "_" . Str::lower(Str::random(6)),
                "email" => $email,
                "password" => Str::random(40),
                "type" => "user",
                "email_verified_at" => now(),
            ]);

            $is_new_user = true;
        }

        Member::create([
            "user_id" => $user->id,
            "role" => request()->role,
            "company" => request()->company,
            "phone" => request()->phone,
        ]);

        $message = "Member has been added.";

        if ($is_new_user)
        {
            $message .= $this->send_invite($user, request()->role)
                ? " An invitation email has been sent."
                : " The invitation email could not be sent, use \"Resend invite\" once email is working.";
        }

        return response()->json([
            "status" => "success",
            "message" => $message,
        ]);
    }

    public function resend_invite()
    {
        if ($denied = $this->manager_only()) return $denied;

        $member = Member::with("user")->where("user_id", request()->user_id)->first();

        if (!$member?->user)
        {
            return $this->error("Member not found.");
        }

        if (!$this->send_invite($member->user, $member->role))
        {
            return $this->error("The email could not be sent. Check your mail settings.");
        }

        return response()->json([
            "status" => "success",
            "message" => "Invitation has been sent.",
        ]);
    }

    public function update()
    {
        if ($denied = $this->manager_only()) return $denied;

        $validator = Validator::make(request()->all(), [
            "user_id" => "required",
            "name" => "required|max:255",
            "role" => "required|in:" . implode(",", Member::ROLES),
            "company" => "nullable|max:255",
            "phone" => "nullable|max:50",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $member = Member::with("user")->where("user_id", request()->user_id)->first();

        if (!$member?->user)
        {
            return $this->error("Member not found.");
        }

        // there must always be at least one manager
        if ($member->isManager() && request()->role !== "manager" && Member::managerCount() <= 1)
        {
            return $this->error("There must be at least one manager.");
        }

        DB::transaction(function () use ($member) {
            $member->update([
                "role" => request()->role,
                "company" => request()->company,
                "phone" => request()->phone,
            ]);

            $member->user->update(["name" => trim(request()->name)]);
        });

        return response()->json([
            "status" => "success",
            "message" => "Member has been updated.",
        ]);
    }

    public function remove()
    {
        if ($denied = $this->manager_only()) return $denied;

        $member = Member::where("user_id", request()->user_id)->first();

        if (!$member)
        {
            return $this->error("Member not found.");
        }

        if ((int) $member->user_id === (int) $this->member()->user_id)
        {
            return $this->error("You cannot remove yourself.");
        }

        if ($member->isManager() && Member::managerCount() <= 1)
        {
            return $this->error("There must be at least one manager.");
        }

        // removes the person from the workspace only; their site account stays
        DB::transaction(function () use ($member) {
            $member->projects()->detach();
            $member->tasks()->detach();
            $member->delete();
        });

        return response()->json([
            "status" => "success",
            "message" => "Member has been removed.",
        ]);
    }

    // Emails a "set your password" link (same token table and route as "Forgot password").
    // Returns false when the email could not be sent.
    private function send_invite(User $user, string $role): bool
    {
        $token = PasswordResetToken::issue($user->email);

        try
        {
            Mail::to($user->email)->send(new InviteMail(
                name: $user->name,
                invited_by: auth()->user()->name,
                role: $role,
                set_password_url: route("password.reset", ["email" => $user->email, "token" => $token]),
                expires_in: PasswordResetToken::expiryForHumans()
            ));
        }
        catch (\Throwable $exp)
        {
            report($exp);

            return false;
        }

        return true;
    }
}

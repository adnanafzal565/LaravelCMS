<?php

namespace App\Modules\ProjectManager\Controllers;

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
        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "members" => Member::allWithUsers(),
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

        $user = DB::table("users")->where("email", $email)->first();
        $is_new_user = false;

        if ($user && $user->deleted_at)
        {
            return $this->error("This email belongs to a deleted account.");
        }

        if ($user)
        {
            if (Member::findByUser($user->id))
            {
                return $this->error("This person is already a member.");
            }
        }
        else
        {
            // same fields as UserController::register(), but with a random password:
            // the person sets their own through the invitation link
            $user_id = DB::table("users")->insertGetId([
                "name" => $name,
                "username" => strtok($email, "@") . "_" . Str::lower(Str::random(6)),
                "email" => $email,
                "password" => password_hash(Str::random(40), PASSWORD_DEFAULT),
                "type" => "user",
                "email_verified_at" => now()->utc(),
                "created_at" => now()->utc(),
                "updated_at" => now()->utc(),
            ]);

            $user = DB::table("users")->where("id", $user_id)->first();
            $is_new_user = true;
        }

        Member::insert([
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

        $member = Member::findByUser(request()->user_id);

        if (!$member)
        {
            return $this->error("Member not found.");
        }

        $user = DB::table("users")->where("id", $member->user_id)->first();

        if (!$this->send_invite($user, $member->role))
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

        $member = Member::findByUser(request()->user_id);

        if (!$member)
        {
            return $this->error("Member not found.");
        }

        // there must always be at least one manager
        if ($member->role === "manager" && request()->role !== "manager" && Member::managerCount() <= 1)
        {
            return $this->error("There must be at least one manager.");
        }

        DB::transaction(function () use ($member) {
            Member::update($member->id, [
                "role" => request()->role,
                "company" => request()->company,
                "phone" => request()->phone,
            ]);

            DB::table("users")->where("id", $member->user_id)->update([
                "name" => trim(request()->name),
                "updated_at" => now()->utc(),
            ]);
        });

        return response()->json([
            "status" => "success",
            "message" => "Member has been updated.",
        ]);
    }

    public function remove()
    {
        if ($denied = $this->manager_only()) return $denied;

        $member = Member::findByUser(request()->user_id);

        if (!$member)
        {
            return $this->error("Member not found.");
        }

        if ($member->user_id === $this->member()->user_id)
        {
            return $this->error("You cannot remove yourself.");
        }

        if ($member->role === "manager" && Member::managerCount() <= 1)
        {
            return $this->error("There must be at least one manager.");
        }

        // removes the person from the workspace only; their site account stays
        DB::transaction(function () use ($member) {
            DB::table("project_manager_project_members")->where("user_id", $member->user_id)->delete();
            DB::table("project_manager_task_assignees")->where("user_id", $member->user_id)->delete();

            Member::delete($member->id);
        });

        return response()->json([
            "status" => "success",
            "message" => "Member has been removed.",
        ]);
    }

    // Emails a "set your password" link, using the same table and route as "Forgot password".
    // Returns false when the email could not be sent.
    private function send_invite($user, $role)
    {
        DB::table("password_reset_tokens")->where("email", $user->email)->delete();

        $token = Str::random(60);

        DB::table("password_reset_tokens")->insert([
            "email" => $user->email,
            "token" => $token,
            "created_at" => now()->utc(),
        ]);

        try
        {
            Mail::to($user->email)->send(new InviteMail(
                $user->name,
                auth()->user()->name,
                $role,
                route("password.reset", ["email" => $user->email, "token" => $token])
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

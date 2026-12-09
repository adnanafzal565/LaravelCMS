<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Models\Message;
use App\Modules\ProjectManager\Services\AttachmentService;

use DB;
use Str;
use Validator;

// Private (one-to-one) chat between members.
// The browser polls these endpoints every few seconds.
class ChatController extends ModuleController
{
    // page shell, everything is loaded by the endpoints below
    public function index()
    {
        return view("ProjectManager::chat");
    }

    // everyone I can talk to, with the last message and my unread count for each
    public function conversations()
    {
        $me = $this->member()->user_id;

        // id of the newest message of every conversation I am in
        $last_ids = Message::involving($me)
            ->selectRaw("MAX(id) as id")
            ->groupByRaw("CASE WHEN sender_id = ? THEN receiver_id ELSE sender_id END", [$me])
            ->pluck("id");

        $last_messages = Message::whereIn("id", $last_ids)
            ->get()
            ->keyBy(fn (Message $message) => (int) $message->sender_id === (int) $me
                ? $message->receiver_id
                : $message->sender_id);

        // unread messages per sender
        $unread = Message::unreadFor($me)
            ->selectRaw("sender_id, COUNT(*) as total")
            ->groupBy("sender_id")
            ->pluck("total", "sender_id");

        $people = Member::with("user:id,name,email")
            ->whereHas("user")
            ->where("user_id", "!=", $me)
            ->get()
            ->map(function (Member $member) use ($me, $last_messages, $unread) {
                $last = $last_messages->get($member->user_id);

                return [
                    "user_id" => $member->user_id,
                    "name" => $member->user->name,
                    "email" => $member->user->email,
                    "role" => $member->role,
                    "unread" => (int) $unread->get($member->user_id, 0),
                    "last_id" => $last?->id ?? 0,
                    "last_message" => $last ? [
                        "body" => $last->body !== "" ? Str::limit($last->body, 60) : "Sent an attachment",
                        "mine" => (int) $last->sender_id === (int) $me,
                        "created_at" => $last->created_at,
                    ] : null,
                ];
            })
            // people I talked to recently first, then everyone else A-Z
            ->sortBy([["last_id", "desc"], ["name", "asc"]])
            ->values();

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "people" => $people,
            "me" => ["user_id" => $me],
        ]);
    }

    // The thread with one person.
    //   without after_id: the latest 100 messages (first load)
    //   with after_id:    only messages newer than that id (polling)
    public function messages()
    {
        $partner = $this->partner(request()->user_id);

        if (!$partner)
        {
            return $this->error("Member not found.");
        }

        $me = $this->member()->user_id;
        $query = Message::between($me, $partner->user_id)->with("attachments");

        if (request()->filled("after_id"))
        {
            $messages = $query->where("id", ">", (int) request()->after_id)->orderBy("id")->get();
        }
        else
        {
            $messages = $query->latest("id")->limit(100)->get()->reverse()->values();
        }

        // everything this person sent me is now read
        Message::where("sender_id", $partner->user_id)
            ->where("receiver_id", $me)
            ->whereNull("read_at")
            ->update(["read_at" => now()]);

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "messages" => $messages->map(fn (Message $message) => $this->message_json($message))->values(),
        ]);
    }

    public function send()
    {
        $validator = Validator::make(request()->all(), [
            "user_id" => "required",
            "body" => "nullable|string|max:5000",
            ...AttachmentService::rules(),
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $partner = $this->partner(request()->user_id);

        if (!$partner)
        {
            return $this->error("Member not found.");
        }

        $body = trim((string) request()->body);
        $files = request()->file("attachments", []);

        if ($body === "" && count($files) === 0)
        {
            return $this->error("Write a message or attach a file.");
        }

        // the message and its files are saved together or not at all
        $message = DB::transaction(function () use ($partner, $body, $files) {
            $message = Message::create([
                "sender_id" => $this->member()->user_id,
                "receiver_id" => $partner->user_id,
                "body" => $body,
            ]);

            AttachmentService::store($message, $files);

            return $message;
        });

        $message->load("attachments");

        return response()->json([
            "status" => "success",
            "message" => "Message has been sent.",
            "chat_message" => $this->message_json($message),
        ]);
    }

    // number shown on the sidebar badge
    public function unread()
    {
        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "unread" => Message::unreadFor($this->member()->user_id)->count(),
        ]);
    }

    // another member (never myself) whose site account still exists, or null
    private function partner($user_id): ?Member
    {
        if ((int) $user_id === (int) $this->member()->user_id)
        {
            return null;
        }

        return Member::whereHas("user")->where("user_id", $user_id)->first();
    }

    private function message_json(Message $message): array
    {
        return [
            "id" => $message->id,
            "sender_id" => $message->sender_id,
            "body" => $message->body,
            "attachments" => AttachmentService::json($message),
            "created_at" => $message->created_at,
        ];
    }
}
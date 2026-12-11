<?php

namespace App\Modules\ProjectManager\Controllers;

use App\Modules\ProjectManager\Models\Invoice;
use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Services\LedgerService;

// The ledger of a client.
//   managers: pick any client
//   clients:  see their own account
class LedgerController extends ModuleController
{
    // page shell, the data comes from fetch() below
    public function index()
    {
        return view("ProjectManager::ledger");
    }

    public function fetch()
    {
        $me = $this->member();

        if (!$me->isManager() && $me->role !== "client")
        {
            return $this->error("The ledger is available to managers and clients only.");
        }

        // a client can only ever see their own ledger, whatever id the browser sends
        $client_id = $me->isManager() ? (int) request()->client_id : (int) $me->user_id;

        $client = null;
        $ledgers = [];

        if ($client_id)
        {
            $member = Member::with("user:id,name,email")
                ->whereHas("user")
                ->where("user_id", $client_id)
                ->where("role", "client")
                ->first();

            if (!$member)
            {
                return $this->error("Client not found.");
            }

            $client = [
                "id" => $member->user_id,
                "name" => $member->user->name,
                "email" => $member->user->email,
                "company" => $member->company,
            ];

            $ledgers = LedgerService::forClient($client_id);
        }

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "is_manager" => $me->isManager(),
            "clients" => $me->isManager() ? $this->client_options() : [],
            "client" => $client,
            "ledgers" => $ledgers,
        ]);
    }

    private function client_options()
    {
        return Member::with("user:id,name")
            ->whereHas("user")
            ->where("role", "client")
            ->get()
            ->map(fn (Member $member) => [
                "id" => $member->user_id,
                "name" => $member->user->name,
                "company" => $member->company,
            ])
            ->sortBy("name", SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
    }
}
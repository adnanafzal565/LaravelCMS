<?php

namespace App\Modules\ProjectManager\Controllers;

use Carbon\Carbon;
use Illuminate\Validation\Rule;

use App\Modules\ProjectManager\Mail\InvoiceMail;
use App\Modules\ProjectManager\Models\Invoice;
use App\Modules\ProjectManager\Models\Member;
use App\Modules\ProjectManager\Models\Project;
use App\Modules\ProjectManager\Services\InvoiceMath;
use App\Modules\ProjectManager\Services\LedgerService;

use DB;
use Mail;
use Validator;

// Invoices for clients.
//   managers: create, edit (drafts), send, mark as paid, void, delete (drafts)
//   clients:  see the invoices that were sent to them (read-only)
class InvoiceController extends ModuleController
{
    // the list page (shell, the data comes from fetch())
    public function index()
    {
        return view("ProjectManager::invoices");
    }

    // the page of a single invoice (shell, the data comes from show())
    public function page($id)
    {
        return view("ProjectManager::invoice", ["invoice_id" => (int) $id]);
    }

    // ------------------------------------------------------------------ read

    public function fetch()
    {
        if ($denied = $this->managers_and_clients_only()) return $denied;

        $me = $this->member();

        $invoices = Invoice::with(["client:id,name", "project:id,name"])
            ->visibleTo($me)
            ->latest("id")
            ->limit(500)
            ->get()
            ->map(fn (Invoice $invoice) => $this->invoice_json($invoice));

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "invoices" => $invoices,
            "is_manager" => $me->isManager(),
            "options" => $me->isManager() ? [
                "clients" => $this->client_options(),
                "projects" => Project::whereNotNull("client_id")->orderBy("name")->get(["id", "name", "client_id"]),
                "currencies" => Invoice::CURRENCIES,
            ] : null,
        ]);
    }

    public function show()
    {
        if ($denied = $this->managers_and_clients_only()) return $denied;

        $invoice = Invoice::with(["client:id,name,email", "project:id,name", "items"])
            ->visibleTo($this->member())
            ->find(request()->id);

        if (!$invoice)
        {
            return $this->error("Invoice not found.");
        }

        return response()->json([
            "status" => "success",
            "message" => "Data has been fetched.",
            "invoice" => $this->invoice_json($invoice, true),
            "from" => ["name" => site_title()],
            "is_manager" => $this->member()->isManager(),
        ]);
    }

    // ------------------------------------------------------------- write

    public function store()
    {
        if ($denied = $this->manager_only()) return $denied;

        return $this->save(null);
    }

    public function update()
    {
        if ($denied = $this->manager_only()) return $denied;

        $invoice = Invoice::find(request()->id);

        if (!$invoice)
        {
            return $this->error("Invoice not found.");
        }

        if ($invoice->status !== "draft")
        {
            return $this->error("Only draft invoices can be edited.");
        }

        return $this->save($invoice);
    }

    // draft -> sent. With notify = 1 the invoice is also emailed to the client.
    // A sent invoice can be sent again (the email is sent again).
    public function send()
    {
        if ($denied = $this->manager_only()) return $denied;

        $invoice = Invoice::with(["client", "items", "project"])->find(request()->id);

        if (!$invoice || !in_array($invoice->status, ["draft", "sent"], true))
        {
            return $this->error("This invoice cannot be sent.");
        }

        $notify = request()->boolean("notify");

        if ($notify)
        {
            try
            {
                // premium: a link to pay the invoice online, if Stripe is set up
                $payments = $this->payments();

                Mail::to($invoice->client->email)->send(new InvoiceMail(
                    invoice: $invoice,
                    url: url("project-manager/invoices/" . $invoice->id),
                    pay_url: $payments ? $payments::urlFor($invoice) : null
                ));
            }
            catch (\Throwable $exp)
            {
                report($exp);

                return $this->error("The email could not be sent. Check your mail settings, or use \"Mark as sent only\".");
            }
        }

        $invoice->update([
            "status" => "sent",
            "sent_at" => $invoice->sent_at ?? now(),
        ]);

        return response()->json([
            "status" => "success",
            "message" => $notify ? "Invoice has been emailed to the client." : "Invoice has been marked as sent.",
        ]);
    }

    public function pay()
    {
        if ($denied = $this->manager_only()) return $denied;

        $validator = Validator::make(request()->all(), [
            "paid_on" => "required|date",
            "note" => "nullable|max:255",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        $invoice = Invoice::find(request()->id);

        if (!$invoice || $invoice->status !== "sent")
        {
            return $this->error("Only a sent invoice can be marked as paid.");
        }

        $invoice->update([
            "status" => "paid",
            // noon UTC, so the date stays the same in (almost) every timezone
            "paid_at" => Carbon::parse(request()->paid_on, "UTC")->setTime(12, 0),
            "payment_note" => trim((string) request()->note) ?: null,
        ]);

        return response()->json([
            "status" => "success",
            "message" => "Invoice has been marked as paid.",
        ]);
    }

    // a voided invoice stays in the list (for the numbering) but its hours can be billed again
    public function void()
    {
        if ($denied = $this->manager_only()) return $denied;

        $invoice = Invoice::find(request()->id);

        if (!$invoice || !in_array($invoice->status, ["draft", "sent"], true))
        {
            return $this->error("Only a draft or sent invoice can be voided.");
        }

        // premium: payments were recorded on this invoice, they have to be deleted first
        if (($ledger = LedgerService::advanced()) && $ledger::hasPayments($invoice))
        {
            return $this->error("This invoice has recorded payments. Delete them in the ledger first.");
        }

        DB::transaction(function () use ($invoice) {
            $invoice->update(["status" => "void"]);
            
            // premium: the tracked hours of this invoice can be billed again
            if ($billing = $this->billing())
            {
                $billing::release($invoice);
            }
        });

        return response()->json([
            "status" => "success",
            "message" => "Invoice has been voided.",
        ]);
    }

    public function delete()
    {
        if ($denied = $this->manager_only()) return $denied;

        $invoice = Invoice::find(request()->id);

        if (!$invoice || $invoice->status !== "draft")
        {
            return $this->error("Only draft invoices can be deleted. Void a sent invoice instead.");
        }

        DB::transaction(function () use ($invoice) {
            // premium: the tracked hours of this invoice can be billed again
            if ($billing = $this->billing())
            {
                $billing::release($invoice);
            }
            $invoice->delete();
        });

        return response()->json([
            "status" => "success",
            "message" => "Invoice has been deleted.",
        ]);
    }

    // --------------------------------------------------------------- helpers

    // creates ($invoice = null) or updates a draft invoice from the request
    private function save(?Invoice $invoice)
    {
        // the items arrive as JSON text because they are a list of objects
        $items = json_decode((string) request()->items, true);

        $validator = Validator::make([...request()->all(), "items" => $items], [
            "client_id" => ["required", Rule::exists("project_manager_members", "user_id")->where("role", "client")],
            "project_id" => "nullable|integer|exists:project_manager_projects,id",
            "issue_date" => "required|date",
            "due_date" => "required|date|after_or_equal:issue_date",
            "currency" => ["required", Rule::in(Invoice::CURRENCIES)],
            "tax_percent" => "nullable|numeric|min:0|max:100",
            "notes" => "nullable|max:2000",
            "items" => "required|array|min:1|max:100",
            "items.*.description" => "required|string|max:255",
            "items.*.quantity" => "required|numeric|gt:0|max:1000000",
            "items.*.unit_price" => "required|numeric|min:0|max:99999999",
            "items.*.time_entry_ids" => "nullable|array|max:5000",
            "items.*.time_entry_ids.*" => "integer",
        ]);

        if ($validator->fails())
        {
            return $this->error($validator->errors()->first());
        }

        // an invoice for a project must go to that project's client
        if (request()->filled("project_id"))
        {
            $project = Project::find(request()->project_id);

            if ((int) $project->client_id !== (int) request()->client_id)
            {
                return $this->error("This project belongs to a different client.");
            }
        }

        // numbered 0, 1, 2... so the position of a line matches its calculated amounts
        $items = array_values($items);

        $math = InvoiceMath::calculate($items, request()->input("tax_percent", 0));

        // premium: lines made from tracked hours remember which time entries they bill.
        // In the free edition there is no such thing, whatever the browser sends.
        $billing = $this->billing();

        $entry_ids = $billing
            ? collect($items)->pluck("time_entry_ids")->flatten()->filter()->unique()->values()->all()
            : [];

        $invoice = DB::transaction(function () use ($invoice, $items, $math, $entry_ids, $billing) {
            $fields = [
                "client_id" => request()->client_id,
                "project_id" => request()->project_id ?: null,
                "issue_date" => request()->issue_date,
                "due_date" => request()->due_date,
                "currency" => request()->currency,
                "tax_percent" => request()->input("tax_percent", 0) ?: 0,
                "subtotal_cents" => $math["subtotal_cents"],
                "tax_cents" => $math["tax_cents"],
                "total_cents" => $math["total_cents"],
                "notes" => request()->notes,
            ];

            if ($invoice)
            {
                $invoice->update($fields);
                $invoice->items()->delete();
            }
            else
            {
                $invoice = Invoice::create([
                    ...$fields,
                    "number" => $this->next_number(Carbon::parse(request()->issue_date)),
                    "status" => "draft",
                    "created_by" => $this->member()->user_id,
                ]);
            }

            foreach ($items as $position => $item)
            {
                $invoice->items()->create([
                    "description" => trim($item["description"]),
                    "quantity" => $item["quantity"],
                    "unit_price_cents" => $math["lines"][$position]["unit_price_cents"],
                    "amount_cents" => $math["lines"][$position]["amount_cents"],
                    "time_entry_ids" => $billing ? ($item["time_entry_ids"] ?? null) : null,
                    "position" => $position,
                ]);
            }

            // premium: hours removed from this invoice are free again, the listed
            // hours that are still unbilled now belong to this invoice
            if ($billing)
            {
                $billing::sync($invoice, $entry_ids);
            }

            return $invoice;
        });

        return response()->json([
            "status" => "success",
            "message" => "Invoice " . $invoice->number . " has been saved.",
            "id" => $invoice->id,
        ]);
    }

    // The premium "bill tracked hours" code (needs time tracking), or null in the free edition.
    // Returns the class name, its methods are static: $billing::sync(...), $billing::release(...)
    private function billing(): ?string
    {
        $class = \App\Modules\ProjectManager\Premium\Services\BillableHours::class;

        return has_premium("project_manager", "time-tracking") && class_exists($class) ? $class : null;
    }

    // The premium online-payment code (Stripe payment links), or null in the free edition.
    private function payments(): ?string
    {
        $class = \App\Modules\ProjectManager\Premium\Services\PaymentLinks::class;

        return has_premium("project_manager", "payment-links") && class_exists($class) ? $class : null;
    }

    // INV-2026-0001, INV-2026-0002, ... (counting restarts every year)
    private function next_number(Carbon $issue_date): string
    {
        $prefix = "INV-" . $issue_date->format("Y") . "-";

        $last = Invoice::where("number", "like", $prefix . "%")
            ->lockForUpdate()
            ->orderByDesc("number")
            ->value("number");

        $next = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix . str_pad($next, 4, "0", STR_PAD_LEFT);
    }

    private function managers_and_clients_only()
    {
        if (!$this->member()->isManager() && $this->member()->role !== "client")
        {
            return $this->error("Invoices are available to managers and clients only.");
        }

        return null;
    }

    private function client_options()
    {
        return Member::with("user:id,name,email")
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

    private function invoice_json(Invoice $invoice, bool $full = false): array
    {
        $json = [
            "id" => $invoice->id,
            "number" => $invoice->number,
            "status" => $invoice->status,
            "display_status" => $invoice->displayStatus(),
            "client" => ["id" => $invoice->client_id, "name" => $invoice->client?->name],
            "project" => $invoice->project ? ["id" => $invoice->project->id, "name" => $invoice->project->name] : null,
            "issue_date" => $invoice->issue_date->format("Y-m-d"),
            "due_date" => $invoice->due_date->format("Y-m-d"),
            "currency" => $invoice->currency,
            "total_cents" => $invoice->total_cents,
        ];

        if ($full)
        {
            $member = Member::forUser($invoice->client_id);

            $json["client"]["email"] = $invoice->client?->email;
            $json["client"]["company"] = $member?->company;
            $json["tax_percent"] = $invoice->tax_percent;
            $json["subtotal_cents"] = $invoice->subtotal_cents;
            $json["tax_cents"] = $invoice->tax_cents;
            $json["notes"] = $invoice->notes;
            $json["sent_at"] = $invoice->sent_at;
            $json["paid_at"] = $invoice->paid_at;
            $json["payment_note"] = $invoice->payment_note;
            $json["items"] = $invoice->items->map(fn ($item) => [
                "description" => $item->description,
                "quantity" => $item->quantity,
                "unit_price_cents" => $item->unit_price_cents,
                "amount_cents" => $item->amount_cents,
                "time_entry_ids" => $item->time_entry_ids ?? [],
            ])->values();
        }

        return $json;
    }
}
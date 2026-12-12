@extends ("ProjectManager::emails/layout")

@section ("preheader", "Invoice " . $invoice->number . " for " . $invoice->money($invoice->total_cents) . ", due " . $invoice->due_date->format("M j, Y") . ".")

@section ("heading", "Invoice " . $invoice->number)

@section ("content")
    <p style="margin: 0 0 16px 0;">Hi {{ $invoice->client->name }},</p>

    <p style="margin: 0 0 20px 0;">
        {{ site_title() }} has sent you a new invoice.
        @if ($invoice->project) It is for the project <strong>{{ $invoice->project->name }}</strong>. @endif
    </p>

    {{-- summary --}}
    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="margin: 0 0 20px 0;">
        <tr>
            <td bgcolor="#f9fafb" style="background-color: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px;">
                <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="font-size: 15px; line-height: 1.8;">
                    <tr>
                        <td style="color: #6b7280;">Invoice number</td>
                        <td align="right"><strong>{{ $invoice->number }}</strong></td>
                    </tr>
                    <tr>
                        <td style="color: #6b7280;">Issued</td>
                        <td align="right">{{ $invoice->issue_date->format("M j, Y") }}</td>
                    </tr>
                    <tr>
                        <td style="color: #6b7280;">Due</td>
                        <td align="right">{{ $invoice->due_date->format("M j, Y") }}</td>
                    </tr>
                    <tr>
                        <td style="color: #6b7280; padding-top: 8px; border-top: 1px solid #e5e7eb;">Amount due</td>
                        <td align="right" style="padding-top: 8px; border-top: 1px solid #e5e7eb; font-size: 20px;"><strong>{{ $invoice->money($invoice->total_cents) }}</strong></td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    {{-- line items --}}
    <table role="presentation" width="100%" border="0" cellpadding="0" cellspacing="0" style="font-size: 14px; margin: 0 0 8px 0;">
        @foreach ($invoice->items as $item)
            <tr>
                <td style="padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                    {{ $item->description }}
                    <span style="color: #9ca3af;">&times; {{ rtrim(rtrim(number_format($item->quantity, 2), "0"), ".") }}</span>
                </td>
                <td align="right" style="padding: 8px 0; border-bottom: 1px solid #f3f4f6; white-space: nowrap;">
                    {{ $invoice->money($item->amount_cents) }}
                </td>
            </tr>
        @endforeach

        @if ($invoice->tax_cents > 0)
            <tr>
                <td style="padding: 8px 0; color: #6b7280;">Tax ({{ rtrim(rtrim(number_format($invoice->tax_percent, 2), "0"), ".") }}%)</td>
                <td align="right" style="padding: 8px 0; color: #6b7280;">{{ $invoice->money($invoice->tax_cents) }}</td>
            </tr>
        @endif
    </table>

    @if ($pay_url)
        @include ("ProjectManager::emails/partials/button", [
            "url" => $pay_url,
            "label" => "Pay " . $invoice->money($invoice->total_cents) . " now",
        ])

        <p style="margin: 0 0 20px 0; font-size: 14px;">
            or <a href="{{ $url }}" style="color: #4f46e5;">view the invoice</a>
        </p>
    @else
        @include ("ProjectManager::emails/partials/button", [
            "url" => $url,
            "label" => "View invoice",
        ])
    @endif

    @if ($invoice->notes)
        <p style="margin: 0; font-size: 14px; color: #6b7280;">{{ $invoice->notes }}</p>
    @endif
@endsection

@section ("footer_note", "You received this email because " . site_title() . " issued you an invoice. Log in to see all your invoices.")
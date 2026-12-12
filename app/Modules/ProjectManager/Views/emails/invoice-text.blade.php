Hi {{ $invoice->client->name }},

{{ site_title() }} has sent you a new invoice.

Invoice number: {{ $invoice->number }}
Issued:         {{ $invoice->issue_date->format("M j, Y") }}
Due:            {{ $invoice->due_date->format("M j, Y") }}
Amount due:     {{ $invoice->money($invoice->total_cents) }}

@foreach ($invoice->items as $item)
- {{ $item->description }} (x {{ rtrim(rtrim(number_format($item->quantity, 2), "0"), ".") }}): {{ $invoice->money($item->amount_cents) }}
@endforeach
@if ($invoice->tax_cents > 0)
- Tax: {{ $invoice->money($invoice->tax_cents) }}
@endif

@if ($pay_url)
Pay online:
{{ $pay_url }}

@endif
View the invoice:
{{ $url }}

{{ site_title() }}
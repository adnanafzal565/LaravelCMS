@extends ("theme::layouts/app")
@section ("title", "Invoice")
@section ("app_shell", "1")

{{-- printing (or "Save as PDF" in the print dialog) shows only the invoice --}}
@push ("head")
    <style>
        @media print {
            .pm-sidebar, .pm-topbar, .pm-footer, .no-print { display: none !important; }
            .pm-main { padding: 0 !important; }
            body { background: #fff !important; }
            .card { border: 0 !important; box-shadow: none !important; }
        }
    </style>
@endpush

@section ("main")
    <div id="invoice-app" data-invoice-id="{{ $invoice_id }}"></div>
@endsection

{{-- PREMIUM: one invoice, readable and printable --}}
@push ("scripts")
    {{-- premium: defines InvoicePay (it does not exist in the free edition) --}}
    @if (has_premium("project_manager", "payment-links"))
        @includeIf ("ProjectManagerPremium::invoice-pay")
    @endif

    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            document: { maxWidth: "820px" },
            number: { width: "110px" }
        };

        const status_badges = {
            draft: "bg-secondary",
            sent: "bg-primary",
            paid: "bg-success",
            void: "bg-dark",
            overdue: "bg-danger"
        };

        function money(cents, currency) {
            return new Intl.NumberFormat(undefined, { style: "currency", currency: currency }).format(cents / 100);
        }

        function InvoiceApp() {
            const invoice_id = document.getElementById("invoice-app").dataset.invoiceId;

            const [data, set_data] = React.useState(null);
            const [loading, set_loading] = React.useState(true);

            const load = React.useCallback(async function () {
                await ajax("/api/project-manager/invoices/show", to_form_data({
                    id: invoice_id
                }), function (response) {
                    set_data(response);
                });

                set_loading(false);
            }, [invoice_id]);

            React.useEffect(function () {
                load();
            }, [load]);

            if (loading) {
                return <p className="text-muted">Loading...</p>;
            }

            if (!data) {
                return <p className="text-muted">Invoice not found.</p>;
            }

            const invoice = data.invoice;

            return (
                <>
                    <div className="d-flex justify-content-between align-items-center mb-3 no-print">
                        <a href={ baseUrl + "/project-manager/invoices" } className="text-decoration-none small">
                            &larr; All invoices
                        </a>

                        <button type="button" className="btn btn-outline-primary" onClick={ function () { window.print(); } }>
                            Print / Save as PDF
                        </button>
                    </div>

                    { typeof InvoicePay !== "undefined" && invoice.status === "sent" && <InvoicePay invoice={ invoice } /> }

                    <div className="card" style={ style.document }>
                        <div className="card-body p-4 p-md-5">
                            <div className="d-flex justify-content-between align-items-start mb-4">
                                <div>
                                    <h2 className="mb-1">Invoice</h2>
                                    <div className="text-muted">{ invoice.number }</div>
                                </div>

                                <div className="text-end">
                                    <div className="fw-bold fs-5">{ data.from.name }</div>
                                    <span className={ "badge " + status_badges[invoice.display_status] }>
                                        { invoice.display_status }
                                    </span>
                                </div>
                            </div>

                            <div className="row mb-4">
                                <div className="col-sm-6">
                                    <div className="text-muted small">Billed to</div>
                                    <div className="fw-semibold">{ invoice.client.name }</div>
                                    { invoice.client.company && <div>{ invoice.client.company }</div> }
                                    <div className="text-muted">{ invoice.client.email }</div>
                                </div>

                                <div className="col-sm-6 text-sm-end">
                                    <div><span className="text-muted">Issued:</span> { format_date(invoice.issue_date) }</div>
                                    <div><span className="text-muted">Due:</span> { format_date(invoice.due_date) }</div>
                                    { invoice.project && <div><span className="text-muted">Project:</span> { invoice.project.name }</div> }
                                    { invoice.paid_at && (
                                        <div className="text-success">
                                            Paid on { new Date(invoice.paid_at).toLocaleDateString(undefined, { month: "short", day: "numeric", year: "numeric" }) }
                                        </div>
                                    ) }
                                </div>
                            </div>

                            <div className="table-responsive">
                                <table className="table align-middle">
                                    <thead>
                                        <tr>
                                            <th>Description</th>
                                            <th className="text-end">Qty</th>
                                            <th className="text-end">Unit price</th>
                                            <th className="text-end">Amount</th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        { invoice.items.map(function (item, index) {
                                            return (
                                                <tr key={ index }>
                                                    <td>{ item.description }</td>
                                                    <td className="text-end">{ item.quantity }</td>
                                                    <td className="text-end">{ money(item.unit_price_cents, invoice.currency) }</td>
                                                    <td className="text-end">{ money(item.amount_cents, invoice.currency) }</td>
                                                </tr>
                                            );
                                        }) }
                                    </tbody>
                                </table>
                            </div>

                            <div className="d-flex justify-content-end">
                                <div className="col-sm-6 col-md-5">
                                    <div className="d-flex justify-content-between">
                                        <span>Subtotal</span><span>{ money(invoice.subtotal_cents, invoice.currency) }</span>
                                    </div>

                                    <div className="d-flex justify-content-between">
                                        <span>Tax ({ invoice.tax_percent }%)</span><span>{ money(invoice.tax_cents, invoice.currency) }</span>
                                    </div>

                                    <div className="d-flex justify-content-between fw-bold fs-5 border-top mt-1 pt-1">
                                        <span>Total</span><span>{ money(invoice.total_cents, invoice.currency) }</span>
                                    </div>
                                </div>
                            </div>

                            { invoice.notes && (
                                <div className="mt-4 text-muted">{ invoice.notes }</div>
                            ) }

                            { invoice.payment_note && (
                                <div className="mt-2 small text-muted">Payment: { invoice.payment_note }</div>
                            ) }
                        </div>
                    </div>
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("invoice-app")).render(<InvoiceApp />);
    </script>
@endpush
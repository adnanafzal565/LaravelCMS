@extends ("theme::layouts/app")
@section ("title", "Ledger")
@section ("app_shell", "1")

@section ("main")
    <div id="ledger-app"></div>
@endsection

{{-- The ledger of a client. @push runs after script.js and the theme's app.js are loaded --}}
@push ("scripts")
    {{-- premium: defines LedgerRecordPanel and LedgerRowAction (they do not exist in the free edition) --}}
    @if (has_premium("project_manager", "ledger-reports"))
        @includeIf ("ProjectManagerPremium::ledger-premium")
    @endif

    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            clientSelect: { maxWidth: "320px" },
            money: { whiteSpace: "nowrap" }
        };

        // 123456 -> "$1,234.56" (in the visitor's language)
        function money(cents, currency) {
            return new Intl.NumberFormat(undefined, { style: "currency", currency: currency }).format(cents / 100);
        }

        function LedgerApp() {
            const [data, set_data] = React.useState(null);
            const [client_id, set_client_id] = React.useState("");
            const [loading, set_loading] = React.useState(true);

            const load = React.useCallback(async function () {
                await ajax("/api/project-manager/ledger/fetch", to_form_data({
                    client_id: client_id
                }), function (response) {
                    set_data(response);
                });

                set_loading(false);
            }, [client_id]);

            React.useEffect(function () {
                load();
            }, [load]);

            if (loading) {
                return <p className="text-muted">Loading...</p>;
            }

            if (!data) {
                return <p className="text-muted">The ledger could not be loaded.</p>;
            }

            const has_premium_tools = typeof LedgerRecordPanel !== "undefined";

            return (
                <>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <h3 className="mb-0">Ledger</h3>

                        <a href={ baseUrl + "/project-manager/ledger-reports" } className="btn btn-outline-primary">
                            { !has_premium_tools && <i className="fa-solid fa-lock me-1"></i> }
                            Statements &amp; reports
                        </a>
                    </div>

                    { data.is_manager && (
                        <div className="mb-4">
                            <label className="form-label">Client</label>
                            <select className="form-select" style={ style.clientSelect } value={ client_id }
                                onChange={ function (event) { set_client_id(event.target.value); } }>
                                <option value="">Choose a client</option>
                                { data.clients.map(function (client) {
                                    return (
                                        <option key={ client.id } value={ client.id }>
                                            { client.name }{ client.company ? " (" + client.company + ")" : "" }
                                        </option>
                                    );
                                }) }
                            </select>
                        </div>
                    ) }

                    { !data.client && (
                        <p className="text-muted">
                            { data.clients.length === 0
                                ? "Add a member with the Client role first. Their invoices and payments will show up here."
                                : "Choose a client to see their account." }
                        </p>
                    ) }

                    { data.client && (
                        <>
                            <h5 className="mb-3">
                                { data.client.name }
                                { data.client.company && <span className="text-muted fw-normal"> ({ data.client.company })</span> }
                            </h5>

                            { data.is_manager && (has_premium_tools
                                ? <LedgerRecordPanel client_id={ data.client.id } on_saved={ load } />
                                : (
                                    <div className="border rounded p-3 mb-4 bg-light text-muted">
                                        <i className="fa-solid fa-lock"></i> Recording partial payments, credit notes and extra charges
                                        is a premium feature.{ " " }
                                        <a href={ baseUrl + "/project-manager/ledger-reports" } className="text-decoration-none">Learn more</a>
                                    </div>
                                )) }

                            { data.ledgers.length === 0 && (
                                <p className="text-muted">No invoices have been sent to this client yet.</p>
                            ) }

                            { data.ledgers.map(function (ledger) {
                                return (
                                    <div key={ ledger.currency } className="mb-5">
                                        <h6 className="text-muted mb-3">{ ledger.currency } account</h6>

                                        <div className="row g-3 mb-3">
                                            <div className="col-6 col-lg-3">
                                                <div className="card h-100"><div className="card-body">
                                                    <div className="text-muted small">Billed</div>
                                                    <div className="fs-5 fw-semibold">{ money(ledger.debit_cents, ledger.currency) }</div>
                                                </div></div>
                                            </div>

                                            <div className="col-6 col-lg-3">
                                                <div className="card h-100"><div className="card-body">
                                                    <div className="text-muted small">Received</div>
                                                    <div className="fs-5 fw-semibold text-success">{ money(ledger.credit_cents, ledger.currency) }</div>
                                                </div></div>
                                            </div>

                                            <div className="col-6 col-lg-3">
                                                <div className="card h-100"><div className="card-body">
                                                    <div className="text-muted small">{ ledger.balance_cents < 0 ? "Client credit" : "Balance due" }</div>
                                                    <div className="fs-5 fw-semibold">{ money(Math.abs(ledger.balance_cents), ledger.currency) }</div>
                                                </div></div>
                                            </div>

                                            <div className="col-6 col-lg-3">
                                                <div className="card h-100"><div className="card-body">
                                                    <div className="text-muted small">Overdue</div>
                                                    <div className={ "fs-5 fw-semibold " + (ledger.overdue_cents > 0 ? "text-danger" : "") }>
                                                        { money(ledger.overdue_cents, ledger.currency) }
                                                    </div>
                                                </div></div>
                                            </div>
                                        </div>

                                        <div className="card">
                                            <div className="table-responsive">
                                                <table className="table table-hover align-middle mb-0">
                                                    <thead>
                                                        <tr>
                                                            <th>Date</th>
                                                            <th>Description</th>
                                                            <th className="text-end">Billed</th>
                                                            <th className="text-end">Received</th>
                                                            <th className="text-end">Balance</th>
                                                            <th></th>
                                                        </tr>
                                                    </thead>

                                                    <tbody>
                                                        { ledger.entries.map(function (entry, index) {
                                                            return (
                                                                <tr key={ index }>
                                                                    <td className="small" style={ style.money }>{ format_date(entry.date) }</td>

                                                                    <td>
                                                                        { entry.invoice_id && entry.type === "invoice"
                                                                            ? (
                                                                                <a href={ baseUrl + "/project-manager/invoices/" + entry.invoice_id }
                                                                                    className="text-decoration-none">
                                                                                    { entry.description }
                                                                                </a>
                                                                            )
                                                                            : entry.description }

                                                                        { (entry.method || entry.note) && (
                                                                            <div className="text-muted small">
                                                                                { [entry.method, entry.note].filter(Boolean).join(" - ") }
                                                                            </div>
                                                                        ) }
                                                                    </td>

                                                                    <td className="text-end" style={ style.money }>
                                                                        { entry.debit_cents > 0 ? money(entry.debit_cents, ledger.currency) : "" }
                                                                    </td>

                                                                    <td className="text-end text-success" style={ style.money }>
                                                                        { entry.credit_cents > 0 ? money(entry.credit_cents, ledger.currency) : "" }
                                                                    </td>

                                                                    <td className="text-end fw-semibold" style={ style.money }>
                                                                        { money(entry.balance_cents, ledger.currency) }
                                                                    </td>

                                                                    <td className="text-end">
                                                                        { data.is_manager && entry.entry_id && typeof LedgerRowAction !== "undefined"
                                                                            && <LedgerRowAction entry={ entry } on_changed={ load } /> }
                                                                    </td>
                                                                </tr>
                                                            );
                                                        }) }
                                                    </tbody>
                                                </table>
                                            </div>
                                        </div>
                                    </div>
                                );
                            }) }
                        </>
                    ) }
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("ledger-app")).render(<LedgerApp />);
    </script>
@endpush
@extends ("theme::layouts/app")
@section ("title", "Invoices")
@section ("app_shell", "1")

@section ("main")
    <div id="invoices-app"></div>
@endsection

{{-- Invoices list + editor. ... --}}
@push ("scripts")
    {{-- premium: defines InvoiceBillableHours (it does not exist in the free edition) --}}
    @if (has_premium("project_manager", "time-tracking"))
        @includeIf ("ProjectManagerPremium::invoice-billable-hours")
    @endif

    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            search: { maxWidth: "260px" },
            statusFilter: { maxWidth: "180px" },
            description: { minWidth: "220px" },
            number: { maxWidth: "110px" },
            actions: { whiteSpace: "nowrap" }
        };

        const status_badges = {
            draft: "bg-secondary",
            sent: "bg-primary",
            paid: "bg-success",
            void: "bg-dark",
            overdue: "bg-danger"
        };

        // 123456 -> "$1,234.56" (in the visitor's language)
        function money(cents, currency) {
            return new Intl.NumberFormat(undefined, { style: "currency", currency: currency }).format(cents / 100);
        }

        // the same arithmetic as the server (money in cents, rounded per line)
        function calculate(items, tax_percent) {
            const subtotal = items.reduce(function (sum, item) {
                const unit_price_cents = Math.round((parseFloat(item.unit_price) || 0) * 100);

                return sum + Math.round((parseFloat(item.quantity) || 0) * unit_price_cents);
            }, 0);

            const tax = Math.round(subtotal * (parseFloat(tax_percent) || 0) / 100);

            return { subtotal: subtotal, tax: tax, total: subtotal + tax };
        }

        function add_days(date_string, days) {
            const date = new Date(date_string + "T00:00:00");
            date.setDate(date.getDate() + days);

            return date.toLocaleDateString("en-CA");
        }

        function InvoicesApp() {
            const today = new Date().toLocaleDateString("en-CA");

            const [invoices, set_invoices] = React.useState([]);
            const [options, set_options] = React.useState(null);
            const [is_manager, set_is_manager] = React.useState(false);
            const [loading, set_loading] = React.useState(true);
            const [search, set_search] = React.useState("");
            const [status_filter, set_status_filter] = React.useState("");
            const [form, set_form] = React.useState(null);
            const [saving, set_saving] = React.useState(false);

            const fetch_invoices = React.useCallback(async function () {
                await ajax("/api/project-manager/invoices/fetch", null, function (response) {
                    set_invoices(response.invoices);
                    set_options(response.options);
                    set_is_manager(response.is_manager);
                });

                set_loading(false);
            }, []);

            React.useEffect(function () {
                fetch_invoices();
            }, [fetch_invoices]);

            const visible_invoices = React.useMemo(function () {
                const term = search.trim().toLowerCase();

                return invoices.filter(function (invoice) {
                    if (status_filter && invoice.display_status !== status_filter) {
                        return false;
                    }

                    return !term
                        || invoice.number.toLowerCase().includes(term)
                        || (invoice.client.name || "").toLowerCase().includes(term)
                        || (invoice.project?.name || "").toLowerCase().includes(term);
                });
            }, [invoices, search, status_filter]);

            const totals = React.useMemo(function () {
                return form ? calculate(form.items, form.tax_percent) : null;
            }, [form]);

            // the projects of the chosen client
            const client_projects = React.useMemo(function () {
                if (!form || !options) {
                    return [];
                }

                return options.projects.filter(function (project) {
                    return String(project.client_id) === String(form.client_id);
                });
            }, [form, options]);

            // ------------------------------------------------------------ form

            function open_add() {

                set_form({
                    mode: "add",
                    id: "",
                    client_id: "",
                    project_id: "",
                    issue_date: today,
                    due_date: add_days(today, 14),
                    currency: options.currencies[0],
                    tax_percent: "0",
                    notes: "",
                    items: [{ description: "", quantity: "1", unit_price: "", time_entry_ids: [] }]
                });
            }

            async function open_edit(invoice) {
                await ajax("/api/project-manager/invoices/show", to_form_data({
                    id: invoice.id
                }), function (response) {
                    const full = response.invoice;

                    set_form({
                        mode: "edit",
                        id: full.id,
                        client_id: full.client.id,
                        project_id: full.project?.id || "",
                        issue_date: full.issue_date,
                        due_date: full.due_date,
                        currency: full.currency,
                        tax_percent: String(full.tax_percent),
                        notes: full.notes || "",
                        items: full.items.map(function (item) {
                            return {
                                description: item.description,
                                quantity: String(item.quantity),
                                unit_price: (item.unit_price_cents / 100).toFixed(2),
                                time_entry_ids: item.time_entry_ids
                            };
                        })
                    });
                });
            }

            function change_field(event) {
                set_form({
                    ...form,
                    [event.target.name]: event.target.value
                });
            }

            function change_item(index, name, value) {
                set_form({
                    ...form,
                    items: form.items.map(function (item, position) {
                        return position === index ? { ...item, [name]: value } : item;
                    })
                });
            }

            function add_item() {
                set_form({
                    ...form,
                    items: [...form.items, { description: "", quantity: "1", unit_price: "", time_entry_ids: [] }]
                });
            }

            function remove_item(index) {
                set_form({
                    ...form,
                    items: form.items.filter(function (item, position) { return position !== index; })
                });
            }

            async function save(event) {
                event.preventDefault();

                const url = form.mode === "add"
                    ? "/api/project-manager/invoices/store"
                    : "/api/project-manager/invoices/update";

                set_saving(true);

                await ajax(url, to_form_data({
                    id: form.id,
                    client_id: form.client_id,
                    project_id: form.project_id,
                    issue_date: form.issue_date,
                    due_date: form.due_date,
                    currency: form.currency,
                    tax_percent: form.tax_percent,
                    notes: form.notes,
                    // a list of objects travels as JSON text
                    items: JSON.stringify(form.items)
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                    set_form(null);
                    fetch_invoices();
                });

                set_saving(false);
            }

            // ------------------------------------------------- billable hours

            // called by the premium "Bill tracked hours" section when the user adds its line
            function add_hours_line(line) {
                set_form({
                    ...form,
                    project_id: form.project_id || line.project_id,
                    items: [...form.items.filter(function (item) {
                        // drop the empty starter line
                        return item.description.trim() !== "" || item.unit_price !== "";
                    }), {
                        description: line.description,
                        quantity: line.quantity,
                        unit_price: line.unit_price,
                        time_entry_ids: line.time_entry_ids
                    }]
                });
            }

            // ---------------------------------------------------------- actions

            async function send(invoice) {
                const result = await swal.fire({
                    title: "Send invoice " + invoice.number + "?",
                    text: "Email it to the client, or only mark it as sent.",
                    icon: "question",
                    showCancelButton: true,
                    showDenyButton: true,
                    confirmButtonText: "Send email",
                    denyButtonText: "Mark as sent only"
                });

                if (result.isDismissed) {
                    return;
                }

                await ajax("/api/project-manager/invoices/send", to_form_data({
                    id: invoice.id,
                    notify: result.isConfirmed ? 1 : 0
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                    fetch_invoices();
                });
            }

            async function mark_paid(invoice) {
                const result = await swal.fire({
                    title: "Mark " + invoice.number + " as paid",
                    html: '<input id="paid-on" type="date" class="swal2-input" value="' + today + '">'
                        + '<input id="paid-note" type="text" class="swal2-input" placeholder="Note (e.g. bank transfer)">',
                    showCancelButton: true,
                    confirmButtonText: "Mark as paid",
                    preConfirm: function () {
                        return {
                            paid_on: document.getElementById("paid-on").value,
                            note: document.getElementById("paid-note").value
                        };
                    }
                });

                if (!result.isConfirmed) {
                    return;
                }

                await ajax("/api/project-manager/invoices/pay", to_form_data({
                    id: invoice.id,
                    paid_on: result.value.paid_on,
                    note: result.value.note
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                    fetch_invoices();
                });
            }

            async function confirm_and_call(invoice, url, title, text, button) {
                const result = await swal.fire({
                    title: title,
                    text: text,
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: button
                });

                if (!result.isConfirmed) {
                    return;
                }

                await ajax("/api/project-manager/invoices/" + url, to_form_data({
                    id: invoice.id
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                    fetch_invoices();
                });
            }

            return (
                <>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <h3 className="mb-0">Invoices</h3>

                        { is_manager && !form && (
                            <button type="button" className="btn btn-primary" onClick={ open_add }
                                disabled={ !options || options.clients.length === 0 }>
                                New invoice
                            </button>
                        ) }
                    </div>

                    { is_manager && options && options.clients.length === 0 && (
                        <div className="alert alert-info">
                            Add a member with the Client role first, then you can invoice them.
                        </div>
                    ) }

                    { form && (
                        <form className="card mb-4" onSubmit={ save }>
                            <div className="card-body">
                                <h5 className="mb-3">{ form.mode === "add" ? "New invoice" : "Edit invoice" }</h5>

                                <div className="row g-3">
                                    <div className="col-md-4">
                                        <label className="form-label">Client</label>
                                        <select name="client_id" className="form-select" required
                                            value={ form.client_id }
                                            onChange={ function (event) {
                                                // a different client has different projects
                                                set_form({ ...form, client_id: event.target.value, project_id: "" });
                                            } }>
                                            <option value="">Choose a client</option>
                                            { options.clients.map(function (client) {
                                                return (
                                                    <option key={ client.id } value={ client.id }>
                                                        { client.name }{ client.company ? " (" + client.company + ")" : "" }
                                                    </option>
                                                );
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Project (optional)</label>
                                        <select name="project_id" className="form-select"
                                            value={ form.project_id } onChange={ change_field }
                                            disabled={ !form.client_id }>
                                            <option value="">No project</option>
                                            { client_projects.map(function (project) {
                                                return <option key={ project.id } value={ project.id }>{ project.name }</option>;
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Currency</label>
                                        <select name="currency" className="form-select"
                                            value={ form.currency } onChange={ change_field }>
                                            { options.currencies.map(function (currency) {
                                                return <option key={ currency } value={ currency }>{ currency }</option>;
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Issue date</label>
                                        <input type="date" name="issue_date" className="form-control"
                                            value={ form.issue_date } onChange={ change_field } required />
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Due date</label>
                                        <input type="date" name="due_date" className="form-control"
                                            value={ form.due_date } onChange={ change_field } required />
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Tax (%)</label>
                                        <input type="number" name="tax_percent" min="0" max="100" step="0.01"
                                            className="form-control" value={ form.tax_percent } onChange={ change_field } />
                                    </div>
                                </div>

                                { form.client_id && (typeof InvoiceBillableHours !== "undefined"
                                    ? <InvoiceBillableHours client_projects={ client_projects } on_add_line={ add_hours_line } />
                                    : (
                                        <div className="border rounded p-3 mt-4 bg-light text-muted">
                                            <i className="fa-solid fa-lock"></i> Bill tracked hours is a premium feature.{ " " }
                                            <a href={ baseUrl + "/project-manager/time-tracking" } className="text-decoration-none">
                                                Learn more
                                            </a>
                                        </div>
                                    )) }

                                <div className="table-responsive mt-4">
                                    <table className="table table-sm align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>Description</th>
                                                <th>Quantity</th>
                                                <th>Unit price</th>
                                                <th className="text-end">Amount</th>
                                                <th></th>
                                            </tr>
                                        </thead>

                                        <tbody>
                                            { form.items.map(function (item, index) {
                                                const line = calculate([item], 0).total;

                                                return (
                                                    <tr key={ index }>
                                                        <td style={ style.description }>
                                                            <input type="text" className="form-control form-control-sm" maxLength="255" required
                                                                value={ item.description }
                                                                onChange={ function (event) { change_item(index, "description", event.target.value); } } />

                                                            { item.time_entry_ids.length > 0 && (
                                                                <div className="text-muted small">Bills { item.time_entry_ids.length } tracked entries</div>
                                                            ) }
                                                        </td>

                                                        <td style={ style.number }>
                                                            <input type="number" min="0.01" step="0.01" className="form-control form-control-sm" required
                                                                value={ item.quantity }
                                                                onChange={ function (event) { change_item(index, "quantity", event.target.value); } } />
                                                        </td>

                                                        <td style={ style.number }>
                                                            <input type="number" min="0" step="0.01" className="form-control form-control-sm" required
                                                                value={ item.unit_price }
                                                                onChange={ function (event) { change_item(index, "unit_price", event.target.value); } } />
                                                        </td>

                                                        <td className="text-end">{ money(line, form.currency) }</td>

                                                        <td className="text-end">
                                                            { form.items.length > 1 && (
                                                                <button type="button" className="btn btn-sm btn-link text-danger p-0"
                                                                    onClick={ function () { remove_item(index); } }>
                                                                    &times;
                                                                </button>
                                                            ) }
                                                        </td>
                                                    </tr>
                                                );
                                            }) }
                                        </tbody>
                                    </table>
                                </div>

                                <button type="button" className="btn btn-sm btn-outline-secondary mt-2" onClick={ add_item }>
                                    Add line
                                </button>

                                <div className="row mt-4">
                                    <div className="col-md-7">
                                        <label className="form-label">Notes (optional)</label>
                                        <textarea name="notes" className="form-control" rows="3" maxLength="2000"
                                            placeholder="Payment instructions, thank you note..."
                                            value={ form.notes } onChange={ change_field }></textarea>
                                    </div>

                                    <div className="col-md-5">
                                        <div className="d-flex justify-content-between"><span>Subtotal</span><span>{ money(totals.subtotal, form.currency) }</span></div>
                                        <div className="d-flex justify-content-between"><span>Tax</span><span>{ money(totals.tax, form.currency) }</span></div>
                                        <div className="d-flex justify-content-between fw-bold fs-5 border-top mt-1 pt-1">
                                            <span>Total</span><span>{ money(totals.total, form.currency) }</span>
                                        </div>
                                    </div>
                                </div>

                                <div className="mt-4">
                                    <button type="submit" className="btn btn-primary me-2" disabled={ saving }>
                                        { saving ? "Saving..." : "Save as draft" }
                                    </button>

                                    <button type="button" className="btn btn-outline-secondary"
                                        onClick={ function () { set_form(null); } }>
                                        Cancel
                                    </button>
                                </div>
                            </div>
                        </form>
                    ) }

                    <div className="d-flex flex-wrap gap-2 mb-3">
                        <input type="search" className="form-control" style={ style.search }
                            placeholder="Search number, client or project"
                            value={ search } onChange={ function (event) { set_search(event.target.value); } } />

                        <select className="form-select" style={ style.statusFilter }
                            value={ status_filter } onChange={ function (event) { set_status_filter(event.target.value); } }>
                            <option value="">All statuses</option>
                            { ["draft", "sent", "overdue", "paid", "void"].map(function (status) {
                                return <option key={ status } value={ status }>{ status }</option>;
                            }) }
                        </select>
                    </div>

                    <div className="card">
                        <div className="table-responsive">
                            <table className="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Number</th>
                                        <th>Client</th>
                                        <th>Project</th>
                                        <th>Issued</th>
                                        <th>Due</th>
                                        <th className="text-end">Total</th>
                                        <th>Status</th>
                                        <th></th>
                                    </tr>
                                </thead>

                                <tbody>
                                    { loading && (
                                        <tr><td colSpan="8" className="text-center text-muted py-4">Loading...</td></tr>
                                    ) }

                                    { !loading && visible_invoices.length === 0 && (
                                        <tr><td colSpan="8" className="text-center text-muted py-4">No invoices found.</td></tr>
                                    ) }

                                    { visible_invoices.map(function (invoice) {
                                        return (
                                            <tr key={ invoice.id }>
                                                <td>
                                                    <a href={ baseUrl + "/project-manager/invoices/" + invoice.id }
                                                        className="fw-semibold text-decoration-none">
                                                        { invoice.number }
                                                    </a>
                                                </td>
                                                <td>{ invoice.client.name }</td>
                                                <td>{ invoice.project?.name || "-" }</td>
                                                <td className="small">{ format_date(invoice.issue_date) }</td>
                                                <td className="small">{ format_date(invoice.due_date) }</td>
                                                <td className="text-end">{ money(invoice.total_cents, invoice.currency) }</td>
                                                <td>
                                                    <span className={ "badge " + status_badges[invoice.display_status] }>
                                                        { invoice.display_status }
                                                    </span>
                                                </td>

                                                <td className="text-end" style={ style.actions }>
                                                    { is_manager && invoice.status === "draft" && (
                                                        <button type="button" className="btn btn-sm btn-link py-0"
                                                            onClick={ function () { open_edit(invoice); } }>Edit</button>
                                                    ) }

                                                    { is_manager && (invoice.status === "draft" || invoice.status === "sent") && (
                                                        <button type="button" className="btn btn-sm btn-link py-0"
                                                            onClick={ function () { send(invoice); } }>
                                                            { invoice.status === "draft" ? "Send" : "Resend" }
                                                        </button>
                                                    ) }

                                                    { is_manager && invoice.status === "sent" && (
                                                        <button type="button" className="btn btn-sm btn-link py-0"
                                                            onClick={ function () { mark_paid(invoice); } }>Mark paid</button>
                                                    ) }

                                                    { is_manager && (invoice.status === "draft" || invoice.status === "sent") && (
                                                        <button type="button" className="btn btn-sm btn-link text-danger py-0"
                                                            onClick={ function () {
                                                                confirm_and_call(invoice, "void", "Void " + invoice.number + "?",
                                                                    "Its tracked hours can be billed again.", "Void invoice");
                                                            } }>Void</button>
                                                    ) }

                                                    { is_manager && invoice.status === "draft" && (
                                                        <button type="button" className="btn btn-sm btn-link text-danger py-0"
                                                            onClick={ function () {
                                                                confirm_and_call(invoice, "delete", "Delete " + invoice.number + "?",
                                                                    "This draft will be removed for good.", "Delete");
                                                            } }>Delete</button>
                                                    ) }
                                                </td>
                                            </tr>
                                        );
                                    }) }
                                </tbody>
                            </table>
                        </div>
                    </div>
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("invoices-app")).render(<InvoicesApp />);
    </script>
@endpush
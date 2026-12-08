@extends ("theme::layouts/app")
@section ("title", "Members")
@section ("app_shell", "1")

@section ("main")
    <div id="members-app"></div>
@endsection

{{-- @push runs after script.js is loaded, so ajax() exists --}}
@push ("scripts")
    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            search: { maxWidth: "260px" },
            roleFilter: { maxWidth: "180px" },
            actions: { whiteSpace: "nowrap" }
        };

        const role_labels = {
            manager: "Manager",
            developer: "Developer",
            team_member: "Team member",
            client: "Client"
        };

        const role_badges = {
            manager: "bg-dark",
            developer: "bg-primary",
            team_member: "bg-info text-dark",
            client: "bg-success"
        };

        function to_form_data(values) {
            const formData = new FormData();

            for (const key in values) {
                formData.append(key, values[key] ?? "");
            }

            return formData;
        }

        function MembersApp() {
            const [members, set_members] = React.useState([]);
            const [roles, set_roles] = React.useState([]);
            const [me, set_me] = React.useState(null);
            const [loading, set_loading] = React.useState(true);
            const [search, set_search] = React.useState("");
            const [role_filter, set_role_filter] = React.useState("");
            const [form, set_form] = React.useState(null);
            const [saving, set_saving] = React.useState(false);

            const is_manager = me?.role === "manager";

            const fetch_members = React.useCallback(async function () {
                await ajax("/api/project-manager/members/fetch", null, function (response) {
                    set_members(response.members);
                    set_roles(response.roles);
                    set_me(response.me);
                });

                set_loading(false);
            }, []);

            React.useEffect(function () {
                fetch_members();
            }, [fetch_members]);

            const visible_members = React.useMemo(function () {
                const term = search.trim().toLowerCase();

                return members.filter(function (member) {
                    if (role_filter && member.role !== role_filter) {
                        return false;
                    }

                    return !term
                        || member.name.toLowerCase().includes(term)
                        || member.email.toLowerCase().includes(term)
                        || (member.company || "").toLowerCase().includes(term);
                });
            }, [members, search, role_filter]);

            function open_add() {
                set_form({
                    mode: "add",
                    user_id: "",
                    name: "",
                    email: "",
                    role: "team_member",
                    company: "",
                    phone: ""
                });
            }

            function open_edit(member) {
                set_form({
                    mode: "edit",
                    user_id: member.user_id,
                    name: member.name,
                    email: member.email,
                    role: member.role,
                    company: member.company || "",
                    phone: member.phone || ""
                });
            }

            function change_field(event) {
                set_form({
                    ...form,
                    [event.target.name]: event.target.value
                });
            }

            async function save(event) {
                event.preventDefault();

                const url = form.mode === "add"
                    ? "/api/project-manager/members/invite"
                    : "/api/project-manager/members/update";

                set_saving(true);

                await ajax(url, to_form_data(form), function (response) {
                    swal.fire("Success", response.message, "success");
                    set_form(null);
                    fetch_members();
                });

                set_saving(false);
            }

            async function remove(member) {
                const result = await swal.fire({
                    title: "Remove " + member.name + "?",
                    text: "They will lose access to projects and tasks. Their account stays.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Remove"
                });

                if (!result.isConfirmed) {
                    return;
                }

                await ajax("/api/project-manager/members/remove", to_form_data({
                    user_id: member.user_id
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                    fetch_members();
                });
            }

            async function resend_invite(member) {
                await ajax("/api/project-manager/members/resend_invite", to_form_data({
                    user_id: member.user_id
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                });
            }

            return (
                <>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <h3 className="mb-0">Members</h3>

                        { is_manager && !form && (
                            <button type="button" className="btn btn-primary" onClick={ open_add }>
                                Add member
                            </button>
                        ) }
                    </div>

                    { form && (
                        <form className="card mb-4" onSubmit={ save }>
                            <div className="card-body">
                                <h5 className="mb-3">
                                    { form.mode === "add" ? "Add member" : "Edit member" }
                                </h5>

                                <div className="row g-3">
                                    <div className="col-md-6">
                                        <label className="form-label">Name</label>
                                        <input type="text" name="name" className="form-control"
                                            value={ form.name } onChange={ change_field } required />
                                    </div>

                                    <div className="col-md-6">
                                        <label className="form-label">Email</label>
                                        <input type="email" name="email" className="form-control"
                                            value={ form.email } onChange={ change_field }
                                            disabled={ form.mode === "edit" } required />
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Role</label>
                                        <select name="role" className="form-select"
                                            value={ form.role } onChange={ change_field }>
                                            { roles.map(function (role) {
                                                return (
                                                    <option key={ role } value={ role }>
                                                        { role_labels[role] }
                                                    </option>
                                                );
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Company (optional)</label>
                                        <input type="text" name="company" className="form-control"
                                            value={ form.company } onChange={ change_field } />
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Phone (optional)</label>
                                        <input type="text" name="phone" className="form-control"
                                            value={ form.phone } onChange={ change_field } />
                                    </div>
                                </div>

                                { form.mode === "add" && (
                                    <p className="text-muted small mt-3 mb-0">
                                        New people receive an email with a link to choose their password.
                                    </p>
                                ) }

                                <div className="mt-3">
                                    <button type="submit" className="btn btn-primary me-2" disabled={ saving }>
                                        { saving ? "Saving..." : "Save" }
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
                            placeholder="Search name, email or company"
                            value={ search } onChange={ function (event) { set_search(event.target.value); } } />

                        <select className="form-select" style={ style.roleFilter }
                            value={ role_filter } onChange={ function (event) { set_role_filter(event.target.value); } }>
                            <option value="">All roles</option>
                            { roles.map(function (role) {
                                return <option key={ role } value={ role }>{ role_labels[role] }</option>;
                            }) }
                        </select>
                    </div>

                    <div className="card">
                        <div className="table-responsive">
                            <table className="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>Email</th>
                                        <th>Role</th>
                                        <th>Company</th>
                                        <th>Phone</th>
                                        { is_manager && <th></th> }
                                    </tr>
                                </thead>

                                <tbody>
                                    { loading && (
                                        <tr><td colSpan="6" className="text-center text-muted py-4">Loading...</td></tr>
                                    ) }

                                    { !loading && visible_members.length === 0 && (
                                        <tr><td colSpan="6" className="text-center text-muted py-4">No members found.</td></tr>
                                    ) }

                                    { visible_members.map(function (member) {
                                        return (
                                            <tr key={ member.user_id }>
                                                <td>{ member.name }</td>
                                                <td>{ member.email }</td>
                                                <td>
                                                    <span className={ "badge " + role_badges[member.role] }>
                                                        { role_labels[member.role] }
                                                    </span>
                                                </td>
                                                <td>{ member.company }</td>
                                                <td>{ member.phone }</td>

                                                { is_manager && (
                                                    <td className="text-end" style={ style.actions }>
                                                        <button type="button" className="btn btn-sm btn-outline-primary me-1"
                                                            onClick={ function () { open_edit(member); } }>
                                                            Edit
                                                        </button>

                                                        <button type="button" className="btn btn-sm btn-outline-secondary me-1"
                                                            onClick={ function () { resend_invite(member); } }>
                                                            Resend invite
                                                        </button>

                                                        { member.user_id !== me.user_id && (
                                                            <button type="button" className="btn btn-sm btn-outline-danger"
                                                                onClick={ function () { remove(member); } }>
                                                                Remove
                                                            </button>
                                                        ) }
                                                    </td>
                                                ) }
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

        ReactDOM.createRoot(document.getElementById("members-app")).render(<MembersApp />);
    </script>
@endpush

@extends ("theme::layouts/app")
@section ("title", "Projects")
@section ("app_shell", "1")

@section ("main")
    <div id="projects-app"></div>
@endsection

{{-- @push runs after script.js is loaded, so ajax() exists --}}
@push ("scripts")
    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            search: { maxWidth: "260px" },
            statusFilter: { maxWidth: "180px" },
            description: { maxWidth: "280px" },
            teamBox: { maxHeight: "170px", overflowY: "auto" },
            actions: { whiteSpace: "nowrap" }
        };

        const status_labels = {
            active: "Active",
            on_hold: "On hold",
            completed: "Completed"
        };

        const status_badges = {
            active: "bg-success",
            on_hold: "bg-warning text-dark",
            completed: "bg-secondary"
        };

        const empty_form = {
            mode: "add",
            id: "",
            name: "",
            description: "",
            client_id: "",
            status: "active",
            start_date: "",
            due_date: "",
            team_ids: []
        };

        function to_form_data(values) {
            const formData = new FormData();

            for (const key in values) {
                const value = values[key];

                if (Array.isArray(value)) {
                    value.forEach(function (item) {
                        formData.append(key + "[]", item);
                    });
                } else {
                    formData.append(key, value ?? "");
                }
            }

            return formData;
        }

        function format_date(value) {
            if (!value) {
                return "";
            }

            return new Date(value + "T00:00:00").toLocaleDateString(undefined, {
                year: "numeric",
                month: "short",
                day: "numeric"
            });
        }

        function is_overdue(project) {
            if (!project.due_date || project.status === "completed") {
                return false;
            }

            const today = new Date().toISOString().slice(0, 10);

            return project.due_date < today;
        }

        function ProjectsApp() {
            const [projects, set_projects] = React.useState([]);
            const [statuses, set_statuses] = React.useState([]);
            const [options, set_options] = React.useState({ clients: [], team: [] });
            const [me, set_me] = React.useState(null);
            const [loading, set_loading] = React.useState(true);
            const [search, set_search] = React.useState("");
            const [status_filter, set_status_filter] = React.useState("");
            const [form, set_form] = React.useState(null);
            const [saving, set_saving] = React.useState(false);

            const is_manager = me?.role === "manager";

            const fetch_projects = React.useCallback(async function () {
                await ajax("/api/project-manager/projects/fetch", null, function (response) {
                    set_projects(response.projects);
                    set_statuses(response.statuses);
                    set_options(response.options);
                    set_me(response.me);
                });

                set_loading(false);
            }, []);

            React.useEffect(function () {
                fetch_projects();
            }, [fetch_projects]);

            const visible_projects = React.useMemo(function () {
                const term = search.trim().toLowerCase();

                return projects.filter(function (project) {
                    if (status_filter && project.status !== status_filter) {
                        return false;
                    }

                    return !term
                        || project.name.toLowerCase().includes(term)
                        || (project.client?.name || "").toLowerCase().includes(term);
                });
            }, [projects, search, status_filter]);

            function open_edit(project) {
                set_form({
                    mode: "edit",
                    id: project.id,
                    name: project.name,
                    description: project.description || "",
                    client_id: project.client?.id || "",
                    status: project.status,
                    start_date: project.start_date || "",
                    due_date: project.due_date || "",
                    team_ids: project.members.map(function (member) { return member.id; })
                });
            }

            function change_field(event) {
                set_form({
                    ...form,
                    [event.target.name]: event.target.value
                });
            }

            function toggle_team_member(user_id) {
                const selected = form.team_ids.includes(user_id);

                set_form({
                    ...form,
                    team_ids: selected
                        ? form.team_ids.filter(function (id) { return id !== user_id; })
                        : [...form.team_ids, user_id]
                });
            }

            async function save(event) {
                event.preventDefault();

                const url = form.mode === "add"
                    ? "/api/project-manager/projects/store"
                    : "/api/project-manager/projects/update";

                set_saving(true);

                await ajax(url, to_form_data(form), function (response) {
                    swal.fire("Success", response.message, "success");
                    set_form(null);
                    fetch_projects();
                });

                set_saving(false);
            }

            async function remove(project) {
                const result = await swal.fire({
                    title: "Delete " + project.name + "?",
                    text: "Its tasks and task chats will be deleted too. This cannot be undone.",
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Delete"
                });

                if (!result.isConfirmed) {
                    return;
                }

                await ajax("/api/project-manager/projects/delete", to_form_data({
                    id: project.id
                }), function (response) {
                    swal.fire("Success", response.message, "success");
                    fetch_projects();
                });
            }

            return (
                <>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <h3 className="mb-0">Projects</h3>

                        { is_manager && !form && (
                            <button type="button" className="btn btn-primary"
                                onClick={ function () { set_form(empty_form); } }>
                                New project
                            </button>
                        ) }
                    </div>

                    { form && (
                        <form className="card mb-4" onSubmit={ save }>
                            <div className="card-body">
                                <h5 className="mb-3">
                                    { form.mode === "add" ? "New project" : "Edit project" }
                                </h5>

                                <div className="row g-3">
                                    <div className="col-md-8">
                                        <label className="form-label">Name</label>
                                        <input type="text" name="name" className="form-control"
                                            value={ form.name } onChange={ change_field } required />
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Status</label>
                                        <select name="status" className="form-select"
                                            value={ form.status } onChange={ change_field }>
                                            { statuses.map(function (status) {
                                                return <option key={ status } value={ status }>{ status_labels[status] }</option>;
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label">Description (optional)</label>
                                        <textarea name="description" className="form-control" rows="3"
                                            value={ form.description } onChange={ change_field }></textarea>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Client (optional)</label>
                                        <select name="client_id" className="form-select"
                                            value={ form.client_id } onChange={ change_field }>
                                            <option value="">No client</option>
                                            { options.clients.map(function (client) {
                                                return <option key={ client.id } value={ client.id }>{ client.name }</option>;
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Start date</label>
                                        <input type="date" name="start_date" className="form-control"
                                            value={ form.start_date } onChange={ change_field } />
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Due date</label>
                                        <input type="date" name="due_date" className="form-control"
                                            value={ form.due_date } onChange={ change_field } />
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label">Team</label>

                                        <div className="border rounded p-2" style={ style.teamBox }>
                                            { options.team.length === 0 && (
                                                <span className="text-muted small">
                                                    Add developers or team members on the Members page first.
                                                </span>
                                            ) }

                                            { options.team.map(function (person) {
                                                return (
                                                    <div className="form-check" key={ person.id }>
                                                        <input type="checkbox" className="form-check-input"
                                                            id={ "team-" + person.id }
                                                            checked={ form.team_ids.includes(person.id) }
                                                            onChange={ function () { toggle_team_member(person.id); } } />

                                                        <label className="form-check-label" htmlFor={ "team-" + person.id }>
                                                            { person.name } ({ person.email })
                                                        </label>
                                                    </div>
                                                );
                                            }) }
                                        </div>
                                    </div>
                                </div>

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
                            placeholder="Search project or client"
                            value={ search } onChange={ function (event) { set_search(event.target.value); } } />

                        <select className="form-select" style={ style.statusFilter }
                            value={ status_filter } onChange={ function (event) { set_status_filter(event.target.value); } }>
                            <option value="">All statuses</option>
                            { statuses.map(function (status) {
                                return <option key={ status } value={ status }>{ status_labels[status] }</option>;
                            }) }
                        </select>
                    </div>

                    <div className="card">
                        <div className="table-responsive">
                            <table className="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Project</th>
                                        <th>Client</th>
                                        <th>Status</th>
                                        <th>Dates</th>
                                        <th>Team</th>
                                        <th>Tasks</th>
                                        { is_manager && <th></th> }
                                    </tr>
                                </thead>

                                <tbody>
                                    { loading && (
                                        <tr><td colSpan="7" className="text-center text-muted py-4">Loading...</td></tr>
                                    ) }

                                    { !loading && visible_projects.length === 0 && (
                                        <tr><td colSpan="7" className="text-center text-muted py-4">No projects found.</td></tr>
                                    ) }

                                    { visible_projects.map(function (project) {
                                        return (
                                            <tr key={ project.id }>
                                                <td>
                                                    <a href={ baseUrl + "/project-manager/projects/" + project.id }
                                                        className="fw-semibold text-decoration-none">
                                                        { project.name }
                                                    </a>

                                                    { project.description && (
                                                        <div className="text-muted small text-truncate" style={ style.description }>
                                                            { project.description }
                                                        </div>
                                                    ) }
                                                </td>

                                                <td>{ project.client?.name || "-" }</td>

                                                <td>
                                                    <span className={ "badge " + status_badges[project.status] }>
                                                        { status_labels[project.status] }
                                                    </span>
                                                </td>

                                                <td className="small">
                                                    { project.start_date && <div>Start: { format_date(project.start_date) }</div> }

                                                    { project.due_date && (
                                                        <div className={ is_overdue(project) ? "text-danger fw-semibold" : "" }>
                                                            Due: { format_date(project.due_date) }
                                                            { is_overdue(project) && " (overdue)" }
                                                        </div>
                                                    ) }

                                                    { !project.start_date && !project.due_date && "-" }
                                                </td>

                                                <td className="small">
                                                    { project.members.length > 0
                                                        ? project.members.map(function (member) { return member.name; }).join(", ")
                                                        : "-" }
                                                </td>

                                                <td>{ project.tasks_count }</td>

                                                { is_manager && (
                                                    <td className="text-end" style={ style.actions }>
                                                        <button type="button" className="btn btn-sm btn-outline-primary me-1"
                                                            onClick={ function () { open_edit(project); } }>
                                                            Edit
                                                        </button>

                                                        <button type="button" className="btn btn-sm btn-outline-danger"
                                                            onClick={ function () { remove(project); } }>
                                                            Delete
                                                        </button>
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

        ReactDOM.createRoot(document.getElementById("projects-app")).render(<ProjectsApp />);
    </script>
@endpush

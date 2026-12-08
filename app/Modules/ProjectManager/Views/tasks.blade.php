@extends ("theme::layouts/app")
@section ("title", "Tasks")
@section ("app_shell", "1")

@section ("main")
    <div id="tasks-app"></div>
@endsection

{{-- @push runs after script.js and the theme's app.js are loaded --}}
@push ("scripts")
    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            search: { maxWidth: "260px" },
            statusFilter: { maxWidth: "180px" }
        };

        const status_labels = {
            todo: "To do",
            in_progress: "In progress",
            review: "Review",
            done: "Done"
        };

        const status_badges = {
            todo: "bg-secondary",
            in_progress: "bg-primary",
            review: "bg-warning text-dark",
            done: "bg-success"
        };

        const priority_badges = {
            low: "bg-secondary",
            medium: "bg-info text-dark",
            high: "bg-danger"
        };

        function TasksApp() {
            const [tasks, set_tasks] = React.useState([]);
            const [statuses, set_statuses] = React.useState([]);
            const [me, set_me] = React.useState(null);
            const [loading, set_loading] = React.useState(true);
            const [search, set_search] = React.useState("");
            const [status_filter, set_status_filter] = React.useState("");
            const [only_mine, set_only_mine] = React.useState(false);

            const fetch_tasks = React.useCallback(async function () {
                await ajax("/api/project-manager/tasks/list", null, function (response) {
                    set_tasks(response.tasks);
                    set_statuses(response.statuses);
                    set_me(response.me);
                });

                set_loading(false);
            }, []);

            React.useEffect(function () {
                fetch_tasks();
            }, [fetch_tasks]);

            const visible_tasks = React.useMemo(function () {
                const term = search.trim().toLowerCase();

                return tasks.filter(function (task) {
                    if (status_filter && task.status !== status_filter) {
                        return false;
                    }

                    if (only_mine && !task.assignees.some(function (user) { return user.id === me?.user_id; })) {
                        return false;
                    }

                    return !term
                        || task.title.toLowerCase().includes(term)
                        || (task.project?.name || "").toLowerCase().includes(term);
                });
            }, [tasks, search, status_filter, only_mine, me]);

            return (
                <>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
                        <h3 className="mb-0">Tasks</h3>

                        <a href={ baseUrl + "/project-manager/projects" } className="btn btn-outline-primary">
                            Add tasks from a project
                        </a>
                    </div>

                    <div className="d-flex flex-wrap align-items-center gap-2 mb-3">
                        <input type="search" className="form-control" style={ style.search }
                            placeholder="Search task or project"
                            value={ search } onChange={ function (event) { set_search(event.target.value); } } />

                        <select className="form-select" style={ style.statusFilter }
                            value={ status_filter } onChange={ function (event) { set_status_filter(event.target.value); } }>
                            <option value="">All statuses</option>
                            { statuses.map(function (status) {
                                return <option key={ status } value={ status }>{ status_labels[status] }</option>;
                            }) }
                        </select>

                        <div className="form-check mb-0 ms-2">
                            <input type="checkbox" className="form-check-input" id="only-mine"
                                checked={ only_mine }
                                onChange={ function (event) { set_only_mine(event.target.checked); } } />
                            <label className="form-check-label" htmlFor="only-mine">Only my tasks</label>
                        </div>
                    </div>

                    <div className="card">
                        <div className="table-responsive">
                            <table className="table table-hover align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Task</th>
                                        <th>Project</th>
                                        <th>Status</th>
                                        <th>Priority</th>
                                        <th>Due</th>
                                        <th>Assigned to</th>
                                    </tr>
                                </thead>

                                <tbody>
                                    { loading && (
                                        <tr><td colSpan="6" className="text-center text-muted py-4">Loading...</td></tr>
                                    ) }

                                    { !loading && visible_tasks.length === 0 && (
                                        <tr><td colSpan="6" className="text-center text-muted py-4">No tasks found.</td></tr>
                                    ) }

                                    { visible_tasks.map(function (task) {
                                        return (
                                            <tr key={ task.id }>
                                                <td className="fw-semibold">{ task.title }</td>

                                                <td>
                                                    <a href={ baseUrl + "/project-manager/projects/" + task.project.id }
                                                        className="text-decoration-none">
                                                        { task.project.name }
                                                    </a>
                                                </td>

                                                <td>
                                                    <span className={ "badge " + status_badges[task.status] }>
                                                        { status_labels[task.status] }
                                                    </span>
                                                </td>

                                                <td>
                                                    <span className={ "badge " + priority_badges[task.priority] }>
                                                        { task.priority }
                                                    </span>
                                                </td>

                                                <td className={ is_past_due(task.due_date, task.status === "done") ? "text-danger fw-semibold" : "" }>
                                                    { task.due_date ? format_date(task.due_date) : "-" }
                                                </td>

                                                <td className="small">
                                                    { task.assignees.length > 0
                                                        ? task.assignees.map(function (user) { return user.name; }).join(", ")
                                                        : "Unassigned" }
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

        ReactDOM.createRoot(document.getElementById("tasks-app")).render(<TasksApp />);
    </script>
@endpush
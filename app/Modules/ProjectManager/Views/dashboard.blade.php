@extends ("theme::layouts/app")
@section ("title", "Overview")
@section ("app_shell", "1")

@section ("main")
    <div id="dashboard-app"></div>
@endsection

{{-- @push runs after script.js and the theme's app.js are loaded, so ajax() exists --}}
@push ("scripts")
    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX).
        // The values that depend on the data (a width, a colour, a position) are small functions.
        const style = {
            dot: function (color) { return { backgroundColor: color }; },
            segment: function (percent, color) { return { width: percent + "%", backgroundColor: color }; },
            progress: function (percent) { return { width: percent + "%" }; },
            tooltip: function (percent) {
                return {
                    left: percent + "%",
                    // near the right edge the box opens to the left of the cursor
                    transform: percent > 62 ? "translateX(calc(-100% - 12px))" : "translateX(12px)"
                };
            },
            cursor: { cursor: "crosshair" }
        };

        const status_labels = {
            todo: "To do",
            in_progress: "In progress",
            review: "Review",
            done: "Done"
        };

        const status_colors = {
            todo: "#c1c9d2",
            in_progress: "#635bff",
            review: "#f5a524",
            done: "#09825d"
        };

        const project_status_badges = {
            active: "bg-success",
            on_hold: "bg-warning",
            completed: "bg-secondary"
        };

        const periods = [
            { days: 7, label: "7 days" },
            { days: 30, label: "30 days" },
            { days: 90, label: "90 days" }
        ];

        // "2026-12-05" -> "Dec 5"
        function short_date(value) {
            return new Date(value + "T00:00:00").toLocaleDateString(undefined, { month: "short", day: "numeric" });
        }

        // how far away a due date is, and how loud to say it
        function due_label(value) {
            const today = new Date();
            today.setHours(0, 0, 0, 0);

            const days = Math.round((new Date(value + "T00:00:00") - today) / 86400000);

            if (days < 0) {
                return { text: (-days) + (days === -1 ? " day" : " days") + " overdue", badge: "bg-danger" };
            }

            if (days === 0) {
                return { text: "Today", badge: "bg-warning" };
            }

            if (days === 1) {
                return { text: "Tomorrow", badge: "bg-secondary" };
            }

            return { text: "In " + days + " days", badge: "bg-secondary" };
        }

        // the +12% / -8% pill. delta === null: the period before had nothing to compare with
        function Delta(props) {
            if (props.value === null) {
                return <span className="pm-delta pm-delta-up">New</span>;
            }

            if (props.value === 0) {
                return <span className="pm-delta pm-delta-flat">0%</span>;
            }

            const up = props.value > 0;

            return (
                <span className={ "pm-delta " + (up ? "pm-delta-up" : "pm-delta-down") }>
                    <i className={ "fa-solid " + (up ? "fa-arrow-up" : "fa-arrow-down") }></i>
                    { Math.abs(props.value) }%
                </span>
            );
        }

        // The line chart: this period (solid, with a soft area) against the period before (dashed).
        // Move the mouse over it to read the numbers. props: labels, previous_labels, current, previous
        function LineChart(props) {
            const width = 720;
            const height = 240;
            const pad = { left: 36, right: 12, top: 12, bottom: 28 };

            const [hover, set_hover] = React.useState(null);

            const count = props.current.length;
            const highest = Math.max(1, ...props.current, ...props.previous);

            // four grid steps, always whole numbers (these are counts of tasks)
            const step = Math.max(1, Math.ceil(highest / 4));
            const max = step * 4;

            const inner_width = width - pad.left - pad.right;
            const inner_height = height - pad.top - pad.bottom;
            const bottom = pad.top + inner_height;

            function x(index) {
                return pad.left + (count <= 1 ? 0 : (index / (count - 1)) * inner_width);
            }

            function y(value) {
                return pad.top + (1 - value / max) * inner_height;
            }

            // a smooth line through the points
            function line(values) {
                return values.map(function (value, index) {
                    if (index === 0) {
                        return "M" + x(0) + "," + y(value);
                    }

                    const middle = (x(index - 1) + x(index)) / 2;

                    return "C" + middle + "," + y(values[index - 1]) + " " + middle + "," + y(value) + " " + x(index) + "," + y(value);
                }).join(" ");
            }

            function move(event) {
                const box = event.currentTarget.getBoundingClientRect();
                const position = ((event.clientX - box.left) / box.width) * width;
                const index = Math.round(((position - pad.left) / inner_width) * (count - 1));

                set_hover(Math.min(count - 1, Math.max(0, index)));
            }

            // the date labels under the chart: first, middle, last
            const tick_indexes = count > 2 ? [0, Math.floor((count - 1) / 2), count - 1] : [0, count - 1];

            return (
                <div className="pm-chart">
                    <svg viewBox={ "0 0 " + width + " " + height } style={ style.cursor }
                        onMouseMove={ move } onMouseLeave={ function () { set_hover(null); } }>

                        <defs>
                            <linearGradient id="pm-chart-area" x1="0" y1="0" x2="0" y2="1">
                                <stop offset="0%" stopColor="#635bff" stopOpacity="0.16" />
                                <stop offset="100%" stopColor="#635bff" stopOpacity="0" />
                            </linearGradient>
                        </defs>

                        { [0, 1, 2, 3, 4].map(function (k) {
                            return (
                                <g key={ k }>
                                    <line className="pm-chart-grid" x1={ pad.left } x2={ width - pad.right } y1={ y(step * k) } y2={ y(step * k) } />
                                    <text className="pm-chart-axis" x={ pad.left - 8 } y={ y(step * k) + 4 } textAnchor="end">{ step * k }</text>
                                </g>
                            );
                        }) }

                        { tick_indexes.map(function (index, position) {
                            return (
                                <text key={ index } className="pm-chart-axis" y={ height - 8 } x={ x(index) }
                                    textAnchor={ position === 0 ? "start" : (position === tick_indexes.length - 1 ? "end" : "middle") }>
                                    { short_date(props.labels[index]) }
                                </text>
                            );
                        }) }

                        <path d={ line(props.current) + " L" + x(count - 1) + "," + bottom + " L" + x(0) + "," + bottom + " Z" } fill="url(#pm-chart-area)" />
                        <path className="pm-chart-prev" d={ line(props.previous) } />
                        <path className="pm-chart-line" d={ line(props.current) } />

                        { hover !== null && (
                            <g>
                                <line className="pm-chart-cursor" x1={ x(hover) } x2={ x(hover) } y1={ pad.top } y2={ bottom } />
                                <circle className="pm-chart-dot" cx={ x(hover) } cy={ y(props.current[hover]) } r="4" />
                            </g>
                        ) }
                    </svg>

                    { hover !== null && (
                        <div className="pm-chart-tooltip" style={ style.tooltip((x(hover) / width) * 100) }>
                            <div className="fw-semibold mb-1">{ short_date(props.labels[hover]) }</div>

                            <div className="d-flex justify-content-between gap-3">
                                <span><span className="pm-dot" style={ style.dot("#635bff") }></span>This period</span>
                                <strong>{ props.current[hover] }</strong>
                            </div>

                            <div className="d-flex justify-content-between gap-3 text-muted">
                                <span><span className="pm-dot" style={ style.dot("#c1c9d2") }></span>{ short_date(props.previous_labels[hover]) }</span>
                                <span>{ props.previous[hover] }</span>
                            </div>
                        </div>
                    ) }
                </div>
            );
        }

        function DashboardApp() {
            const [days, set_days] = React.useState(30);
            const [data, set_data] = React.useState(null);

            const load = React.useCallback(async function () {
                await ajax("/api/project-manager/dashboard", to_form_data({
                    days: days
                }), function (response) {
                    set_data(response);
                });
            }, [days]);

            React.useEffect(function () {
                load();
            }, [load]);

            const status_total = React.useMemo(function () {
                return data ? Object.values(data.by_status).reduce(function (sum, count) { return sum + count; }, 0) : 0;
            }, [data]);

            if (!data) {
                return <p className="text-muted">Loading...</p>;
            }

            const stats = data.stats;
            const completed = data.completed;

            return (
                <>
                    <div className="pm-page-header">
                        <h3>Overview</h3>

                        <div className="d-flex align-items-center gap-2">
                            <span className="text-muted">Last</span>

                            <div className="pm-seg">
                                { periods.map(function (period) {
                                    return (
                                        <button type="button" key={ period.days } className={ days === period.days ? "active" : "" }
                                            onClick={ function () { set_days(period.days); } }>
                                            { period.label }
                                        </button>
                                    );
                                }) }
                            </div>
                        </div>
                    </div>

                    <div className="row g-3 mb-3">
                        <div className="col-6 col-lg-3">
                            <div className="card h-100"><div className="card-body">
                                <div className="pm-kpi-label">Active projects</div>
                                <div className="pm-kpi-value">{ stats.projects_active }</div>
                                <div className="pm-kpi-sub">{ stats.projects_total } in total</div>
                            </div></div>
                        </div>

                        <div className="col-6 col-lg-3">
                            <div className="card h-100"><div className="card-body">
                                <div className="pm-kpi-label">Your open tasks</div>
                                <div className="pm-kpi-value">{ stats.open_tasks }</div>
                                <div className="pm-kpi-sub">
                                    { stats.overdue_tasks > 0
                                        ? <span className="badge bg-danger">{ stats.overdue_tasks } overdue</span>
                                        : "Nothing is overdue" }
                                </div>
                            </div></div>
                        </div>

                        <div className="col-6 col-lg-3">
                            <div className="card h-100"><div className="card-body">
                                <div className="pm-kpi-label">Completed, last { days } days</div>
                                <div className="pm-kpi-value">{ completed.total }</div>
                                <div className="pm-kpi-sub"><Delta value={ completed.delta } /> <span>vs the { days } days before</span></div>
                            </div></div>
                        </div>

                        <div className="col-6 col-lg-3">
                            <div className="card h-100"><div className="card-body">
                                <div className="pm-kpi-label">Unread messages</div>
                                <div className="pm-kpi-value">{ stats.unread_messages }</div>
                                <div className="pm-kpi-sub"><a href={ baseUrl + "/project-manager/chat" }>Open chat</a></div>
                            </div></div>
                        </div>
                    </div>

                    <div className="row g-3 mb-3">
                        <div className="col-lg-8">
                            <div className="card h-100"><div className="card-body">
                                <div className="d-flex justify-content-between align-items-start mb-3">
                                    <div>
                                        <h6 className="pm-card-title">Tasks completed</h6>
                                        <div className="d-flex align-items-center gap-2 mt-1">
                                            <span className="pm-kpi-value">{ completed.total }</span>
                                            <Delta value={ completed.delta } />
                                        </div>
                                    </div>

                                    <div className="pm-legend">
                                        <span><span className="pm-dot" style={ style.dot("#635bff") }></span>This period</span>
                                        <span><span className="pm-dot" style={ style.dot("#c1c9d2") }></span>Period before</span>
                                    </div>
                                </div>

                                <LineChart labels={ completed.labels } previous_labels={ completed.previous_labels }
                                    current={ completed.current } previous={ completed.previous } />
                            </div></div>
                        </div>

                        <div className="col-lg-4">
                            <div className="card h-100"><div className="card-body">
                                <h6 className="pm-card-title">Tasks by status</h6>

                                <div className="pm-statusbar">
                                    { Object.keys(data.by_status).map(function (status) {
                                        return data.by_status[status] > 0
                                            ? <span key={ status } style={ style.segment((data.by_status[status] / status_total) * 100, status_colors[status]) }></span>
                                            : null;
                                    }) }
                                </div>

                                { Object.keys(data.by_status).map(function (status) {
                                    return (
                                        <div className="pm-status-row" key={ status }>
                                            <span><span className="pm-dot" style={ style.dot(status_colors[status]) }></span>{ status_labels[status] }</span>
                                            <span>
                                                <strong>{ data.by_status[status] }</strong>
                                                <span className="text-muted ms-2">
                                                    { status_total > 0 ? Math.round((data.by_status[status] / status_total) * 100) : 0 }%
                                                </span>
                                            </span>
                                        </div>
                                    );
                                }) }

                                { status_total === 0 && <p className="text-muted mt-2 mb-0">No tasks yet.</p> }
                            </div></div>
                        </div>
                    </div>

                    <div className="row g-3">
                        <div className="col-lg-5">
                            <div className="card h-100">
                                <div className="card-header">Upcoming deadlines</div>

                                { data.upcoming.length === 0 && (
                                    <div className="pm-empty">No task is due in the next two weeks.</div>
                                ) }

                                { data.upcoming.map(function (task) {
                                    const due = due_label(task.due_date);

                                    return (
                                        <div className="pm-row" key={ task.id }>
                                            <div>
                                                <a href={ baseUrl + "/project-manager/projects/" + task.project.id } className="pm-row-title">{ task.title }</a>
                                                <div className="text-muted small">
                                                    { task.project.name }{ task.assignees.length > 0 ? " · " + task.assignees.slice(0, 2).join(", ") : "" }
                                                </div>
                                            </div>

                                            <span className={ "badge " + due.badge }>{ due.text }</span>
                                        </div>
                                    );
                                }) }
                            </div>
                        </div>

                        <div className="col-lg-7">
                            <div className="card h-100">
                                <div className="card-header d-flex justify-content-between align-items-center">
                                    <span>Recent projects</span>
                                    <a href={ baseUrl + "/project-manager/projects" } className="small">View all</a>
                                </div>

                                { data.projects.length === 0 && (
                                    <div className="pm-empty">No project yet.</div>
                                ) }

                                { data.projects.length > 0 && (
                                    <div className="table-responsive">
                                        <table className="table align-middle">
                                            <thead>
                                                <tr>
                                                    <th>Project</th>
                                                    <th>Status</th>
                                                    <th>Progress</th>
                                                    <th>Due</th>
                                                </tr>
                                            </thead>

                                            <tbody>
                                                { data.projects.map(function (project) {
                                                    return (
                                                        <tr key={ project.id }>
                                                            <td>
                                                                <a href={ baseUrl + "/project-manager/projects/" + project.id } className="fw-semibold">{ project.name }</a>
                                                                { project.client && <div className="text-muted small">{ project.client }</div> }
                                                            </td>

                                                            <td>
                                                                <span className={ "badge " + project_status_badges[project.status] }>
                                                                    { project.status.replace("_", " ") }
                                                                </span>
                                                            </td>

                                                            <td>
                                                                <div className="pm-progress"><span style={ style.progress(project.progress) }></span></div>
                                                                <div className="text-muted small mt-1">{ project.done_tasks_count } of { project.tasks_count } tasks</div>
                                                            </td>

                                                            <td className="small">{ project.due_date ? format_date(project.due_date) : "-" }</td>
                                                        </tr>
                                                    );
                                                }) }
                                            </tbody>
                                        </table>
                                    </div>
                                ) }
                            </div>
                        </div>
                    </div>
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("dashboard-app")).render(<DashboardApp />);
    </script>
@endpush
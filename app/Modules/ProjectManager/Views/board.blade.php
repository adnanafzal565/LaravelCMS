@extends ("theme::layouts/app")
@section ("title", "Project")
@section ("app_shell", "1")

@section ("main")
    <div id="board-app" data-project-id="{{ $project_id }}"></div>
@endsection

{{-- @push runs after script.js and the theme's app.js are loaded --}}
@push ("scripts")
    @include ("ProjectManager::partials/attachments-ui")

    {{-- premium: defines the TaskTime component (it does not exist in the free edition) --}}
    @if (has_premium("project_manager", "time-tracking"))
        @include ("ProjectManagerPremium::task-time")
    @endif

    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            description: {
                display: "-webkit-box",
                WebkitLineClamp: 2,
                WebkitBoxOrient: "vertical",
                overflow: "hidden"
            },
            columnBody: { minHeight: "90px" },
            teamBox: { maxHeight: "170px", overflowY: "auto" },
            actions: { whiteSpace: "nowrap" },
            chatBox: { height: "320px", overflowY: "auto" },
            bubble: { maxWidth: "75%", whiteSpace: "pre-wrap", wordBreak: "break-word" },
            draft: { resize: "none" }
        };

        const status_labels = {
            todo: "To do",
            in_progress: "In progress",
            review: "Review",
            done: "Done"
        };

        const priority_badges = {
            low: "bg-secondary",
            medium: "bg-info text-dark",
            high: "bg-danger"
        };

        const project_status_badges = {
            active: "bg-success",
            on_hold: "bg-warning text-dark",
            completed: "bg-secondary"
        };

        // The chat of one task. Polls for new messages while it is open.
        function TaskChat(props) {
            const task = props.task;

            const [messages, set_messages] = React.useState([]);
            const [can_post, set_can_post] = React.useState(false);
            const [draft, set_draft] = React.useState("");
            const [sending, set_sending] = React.useState(false);
            const [files, set_files] = React.useState([]);

            const last_id_ref = React.useRef(0);
            const box_ref = React.useRef(null);

            // adds messages we do not have yet and remembers the newest id
            const add_messages = React.useCallback(function (new_messages) {
                set_messages(function (current) {
                    const known = new Set(current.map(function (message) { return message.id; }));
                    const added = new_messages.filter(function (message) { return !known.has(message.id); });

                    return added.length > 0 ? [...current, ...added] : current;
                });

                new_messages.forEach(function (message) {
                    last_id_ref.current = Math.max(last_id_ref.current, message.id);
                });
            }, []);

            // silent = true for background polling (no error popups)
            const load_messages = React.useCallback(async function (silent) {
                const values = { task_id: task.id };

                if (silent) {
                    values.after_id = last_id_ref.current;
                }

                const on_success = function (response) {
                    set_can_post(response.can_post);
                    add_messages(response.messages);
                };

                if (silent) {
                    await ajax_silent("/api/project-manager/task-chat/messages", values, on_success);
                } else {
                    await ajax("/api/project-manager/task-chat/messages", to_form_data(values), on_success);
                }
            }, [task.id, add_messages]);

            async function send(event) {
                event.preventDefault();

                const body = draft.trim();

                if (!body && files.length === 0) {
                    return;
                }

                set_sending(true);

                await ajax("/api/project-manager/task-chat/send", to_form_data({
                    task_id: task.id,
                    body: body,
                    attachments: files
                }), function (response) {
                    set_draft("");
                    set_files([]);
                    add_messages([response.chat_message]);
                });

                set_sending(false);
            }

            // Enter sends, Shift+Enter adds a new line
            function on_draft_key_down(event) {
                if (event.key === "Enter" && !event.shiftKey) {
                    send(event);
                }
            }

            React.useEffect(function () {
                load_messages(false);

                const timer = setInterval(function () {
                    load_messages(true);
                }, 4000);

                return function () {
                    clearInterval(timer);
                };
            }, [load_messages]);

            // keep the newest message in view
            React.useEffect(function () {
                const box = box_ref.current;

                if (box) {
                    box.scrollTop = box.scrollHeight;
                }
            }, [messages]);

            return (
                <div className="card mb-4">
                    <div className="card-header d-flex justify-content-between align-items-center">
                        <span>Chat: <strong>{ task.title }</strong></span>

                        <button type="button" className="btn btn-sm btn-outline-secondary" onClick={ props.on_close }>
                            Close
                        </button>
                    </div>

                    <div className="card-body" style={ style.chatBox } ref={ box_ref }>
                        { messages.length === 0 && (
                            <p className="text-muted text-center my-4">No messages on this task yet.</p>
                        ) }

                        { messages.map(function (message) {
                            const mine = message.sender_id === props.me.user_id;

                            return (
                                <div key={ message.id } className={ "d-flex flex-column mb-2 " + (mine ? "align-items-end" : "align-items-start") }>
                                    <span className="text-muted small">{ mine ? "You" : message.sender_name }</span>

                                    <div style={ style.bubble }
                                        className={ "rounded px-3 py-2 " + (mine ? "bg-primary text-white" : "bg-light border") }>
                                        { message.body }
                                        <AttachmentList attachments={ message.attachments } mine={ mine } />
                                    </div>

                                    <span className="text-muted small">
                                        { new Date(message.created_at).toLocaleString([], { month: "short", day: "numeric", hour: "2-digit", minute: "2-digit" }) }
                                    </span>
                                </div>
                            );
                        }) }
                    </div>

                    { can_post && (
                        <form className="card-footer" onSubmit={ send }>
                            <AttachmentPicker files={ files } on_change={ set_files } disabled={ sending } />

                            <div className="d-flex gap-2">
                                <textarea className="form-control" rows="2" style={ style.draft }
                                    placeholder="Write a message (Enter to send, Shift+Enter for a new line)"
                                    value={ draft }
                                    onChange={ function (event) { set_draft(event.target.value); } }
                                    onKeyDown={ on_draft_key_down }></textarea>

                                <button type="submit" className="btn btn-primary" disabled={ sending || (!draft.trim() && files.length === 0) }>
                                    Send
                                </button>
                            </div>
                        </form>
                    ) }
                </div>
            );
        }

        function BoardApp() {
            const project_id = document.getElementById("board-app").dataset.projectId;

            const [project, set_project] = React.useState(null);
            const [tasks, set_tasks] = React.useState([]);
            const [statuses, set_statuses] = React.useState([]);
            const [priorities, set_priorities] = React.useState([]);
            const [can_edit, set_can_edit] = React.useState(false);
            const [me, set_me] = React.useState(null);
            const [loading, set_loading] = React.useState(true);
            const [only_mine, set_only_mine] = React.useState(false);
            const [form, set_form] = React.useState(null);
            const [saving, set_saving] = React.useState(false);
            const [chat_task, set_chat_task] = React.useState(null);
            const [time_task, set_time_task] = React.useState(null);

            const fetch_board = React.useCallback(async function () {
                await ajax("/api/project-manager/tasks/fetch", to_form_data({
                    project_id: project_id
                }), function (response) {
                    set_project(response.project);
                    set_tasks(response.tasks);
                    set_statuses(response.statuses);
                    set_priorities(response.priorities);
                    set_can_edit(response.can_edit);
                    set_me(response.me);
                });

                set_loading(false);
            }, [project_id]);

            React.useEffect(function () {
                fetch_board();
            }, [fetch_board]);

            // the tasks of each column, optionally only the ones assigned to me
            const columns = React.useMemo(function () {
                const result = {};

                statuses.forEach(function (status) {
                    result[status] = tasks.filter(function (task) {
                        if (task.status !== status) {
                            return false;
                        }

                        return !only_mine || task.assignees.some(function (user) {
                            return user.id === me?.user_id;
                        });
                    });
                });

                return result;
            }, [tasks, statuses, only_mine, me]);

            function open_add(status) {
                set_form({
                    mode: "add",
                    id: "",
                    project_id: project_id,
                    title: "",
                    description: "",
                    status: status,
                    priority: "medium",
                    due_date: "",
                    assignee_ids: []
                });
            }

            function open_edit(task) {
                set_form({
                    mode: "edit",
                    id: task.id,
                    project_id: project_id,
                    title: task.title,
                    description: task.description || "",
                    status: task.status,
                    priority: task.priority,
                    due_date: task.due_date || "",
                    assignee_ids: task.assignees.map(function (user) { return user.id; })
                });
            }

            function change_field(event) {
                set_form({
                    ...form,
                    [event.target.name]: event.target.value
                });
            }

            function toggle_assignee(user_id) {
                const selected = form.assignee_ids.includes(user_id);

                set_form({
                    ...form,
                    assignee_ids: selected
                        ? form.assignee_ids.filter(function (id) { return id !== user_id; })
                        : [...form.assignee_ids, user_id]
                });
            }

            async function save(event) {
                event.preventDefault();

                const url = form.mode === "add"
                    ? "/api/project-manager/tasks/store"
                    : "/api/project-manager/tasks/update";

                set_saving(true);

                await ajax(url, to_form_data(form), function () {
                    set_form(null);
                    fetch_board();
                });

                set_saving(false);
            }

            // direction: -1 = one column to the left, 1 = one column to the right
            async function move(task, direction) {
                const next_status = statuses[statuses.indexOf(task.status) + direction];

                if (!next_status) {
                    return;
                }

                await ajax("/api/project-manager/tasks/move", to_form_data({
                    id: task.id,
                    status: next_status
                }), function () {
                    fetch_board();
                });
            }

            async function remove(task) {
                const result = await swal.fire({
                    title: "Delete this task?",
                    text: task.title,
                    icon: "warning",
                    showCancelButton: true,
                    confirmButtonText: "Delete"
                });

                if (!result.isConfirmed) {
                    return;
                }

                await ajax("/api/project-manager/tasks/delete", to_form_data({
                    id: task.id
                }), function () {
                    fetch_board();
                });
            }

            if (loading) {
                return <p className="text-muted">Loading...</p>;
            }

            if (!project) {
                return <p className="text-muted">Project not found.</p>;
            }

            return (
                <>
                    <a href={ baseUrl + "/project-manager/projects" } className="text-decoration-none small">
                        &larr; All projects
                    </a>

                    <div className="d-flex flex-wrap justify-content-between align-items-start mt-2 mb-4 gap-2">
                        <div>
                            <h3 className="mb-1">
                                { project.name }
                                <span className={ "badge ms-2 fs-6 " + project_status_badges[project.status] }>
                                    { project.status.replace("_", " ") }
                                </span>
                            </h3>

                            <div className="text-muted small">
                                { project.client && <span className="me-3">Client: { project.client.name }</span> }
                                { project.due_date && <span className="me-3">Due: { format_date(project.due_date) }</span> }
                                <span>
                                    Team: { project.members.length > 0
                                        ? project.members.map(function (user) { return user.name; }).join(", ")
                                        : "nobody yet" }
                                </span>
                            </div>
                        </div>

                        <div className="d-flex align-items-center gap-3">
                            <div className="form-check mb-0">
                                <input type="checkbox" className="form-check-input" id="only-mine"
                                    checked={ only_mine }
                                    onChange={ function (event) { set_only_mine(event.target.checked); } } />
                                <label className="form-check-label" htmlFor="only-mine">Only my tasks</label>
                            </div>

                            { can_edit && !form && (
                                <button type="button" className="btn btn-primary"
                                    onClick={ function () { open_add("todo"); } }>
                                    New task
                                </button>
                            ) }
                        </div>
                    </div>

                    { form && (
                        <form className="card mb-4" onSubmit={ save }>
                            <div className="card-body">
                                <h5 className="mb-3">{ form.mode === "add" ? "New task" : "Edit task" }</h5>

                                <div className="row g-3">
                                    <div className="col-12">
                                        <label className="form-label">Title</label>
                                        <input type="text" name="title" className="form-control"
                                            value={ form.title } onChange={ change_field } required />
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label">Description (optional)</label>
                                        <textarea name="description" className="form-control" rows="3"
                                            value={ form.description } onChange={ change_field }></textarea>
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

                                    <div className="col-md-4">
                                        <label className="form-label">Priority</label>
                                        <select name="priority" className="form-select"
                                            value={ form.priority } onChange={ change_field }>
                                            { priorities.map(function (priority) {
                                                return <option key={ priority } value={ priority }>{ priority }</option>;
                                            }) }
                                        </select>
                                    </div>

                                    <div className="col-md-4">
                                        <label className="form-label">Due date</label>
                                        <input type="date" name="due_date" className="form-control"
                                            value={ form.due_date } onChange={ change_field } />
                                    </div>

                                    <div className="col-12">
                                        <label className="form-label">Assigned to</label>

                                        <div className="border rounded p-2" style={ style.teamBox }>
                                            { project.members.length === 0 && (
                                                <span className="text-muted small">
                                                    Add people to this project's team first (Projects &rarr; Edit).
                                                </span>
                                            ) }

                                            { project.members.map(function (user) {
                                                return (
                                                    <div className="form-check" key={ user.id }>
                                                        <input type="checkbox" className="form-check-input"
                                                            id={ "assignee-" + user.id }
                                                            checked={ form.assignee_ids.includes(user.id) }
                                                            onChange={ function () { toggle_assignee(user.id); } } />

                                                        <label className="form-check-label" htmlFor={ "assignee-" + user.id }>
                                                            { user.name } ({ user.email })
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

                    { chat_task && (
                        <TaskChat key={ chat_task.id } task={ chat_task } me={ me }
                            on_close={ function () { set_chat_task(null); fetch_board(); } } />
                    ) }

                    { time_task && typeof TaskTime !== "undefined" && (
                        <TaskTime key={ time_task.id } task={ time_task } me={ me }
                            on_close={ function () { set_time_task(null); } } />
                    ) }

                    <div className="row g-3">
                        { statuses.map(function (status, status_index) {
                            return (
                                <div className="col-12 col-md-6 col-xl-3" key={ status }>
                                    <div className="card h-100">
                                        <div className="card-header d-flex justify-content-between align-items-center">
                                            <strong>{ status_labels[status] }</strong>

                                            <span>
                                                <span className="badge bg-light text-dark border me-1">
                                                    { columns[status].length }
                                                </span>

                                                { can_edit && (
                                                    <button type="button" className="btn btn-sm btn-outline-primary py-0"
                                                        title="Add a task here"
                                                        onClick={ function () { open_add(status); } }>
                                                        +
                                                    </button>
                                                ) }
                                            </span>
                                        </div>

                                        <div className="card-body p-2" style={ style.columnBody }>
                                            { columns[status].length === 0 && (
                                                <p className="text-muted small text-center my-3">No tasks</p>
                                            ) }

                                            { columns[status].map(function (task) {
                                                const can_delete = me.role === "manager" || task.created_by === me.user_id;

                                                return (
                                                    <div className="card mb-2" key={ task.id }>
                                                        <div className="card-body p-2">
                                                            <div className="d-flex justify-content-between gap-2">
                                                                <div className="fw-semibold">{ task.title }</div>

                                                                <span className={ "badge align-self-start " + priority_badges[task.priority] }>
                                                                    { task.priority }
                                                                </span>
                                                            </div>

                                                            { task.description && (
                                                                <div className="text-muted small mt-1" style={ style.description }>
                                                                    { task.description }
                                                                </div>
                                                            ) }

                                                            <div className="small mt-2">
                                                                { task.due_date && (
                                                                    <div className={ is_past_due(task.due_date, task.status === "done") ? "text-danger fw-semibold" : "text-muted" }>
                                                                        Due { format_date(task.due_date) }
                                                                    </div>
                                                                ) }

                                                                <div className="text-muted">
                                                                    { task.assignees.length > 0
                                                                        ? task.assignees.map(function (user) { return user.name; }).join(", ")
                                                                        : "Unassigned" }
                                                                </div>
                                                            </div>

                                                            <div className="mt-2">
                                                                <button type="button" className="btn btn-sm btn-link p-0"
                                                                    onClick={ function () { set_chat_task(task); } }>
                                                                    Chat ({ task.messages_count })
                                                                </button>

                                                                { can_edit && (typeof TaskTime !== "undefined"
                                                                    ? (
                                                                        <button type="button" className="btn btn-sm btn-link p-0 ms-3"
                                                                            onClick={ function () { set_time_task(task); } }>
                                                                            Time
                                                                        </button>
                                                                    )
                                                                    : (
                                                                        <a href={ baseUrl + "/project-manager/time-tracking" }
                                                                            className="btn btn-sm btn-link p-0 ms-3 text-muted text-decoration-none"
                                                                            title="Time tracking is a premium feature">
                                                                            <i className="fa-solid fa-lock"></i> Time
                                                                        </a>
                                                                    )) }
                                                            </div>

                                                            { can_edit && (
                                                                <div className="d-flex justify-content-between mt-2" style={ style.actions }>
                                                                    <span>
                                                                        <button type="button" className="btn btn-sm btn-outline-secondary py-0 me-1"
                                                                            title="Move left" disabled={ status_index === 0 }
                                                                            onClick={ function () { move(task, -1); } }>
                                                                            &lsaquo;
                                                                        </button>

                                                                        <button type="button" className="btn btn-sm btn-outline-secondary py-0"
                                                                            title="Move right" disabled={ status_index === statuses.length - 1 }
                                                                            onClick={ function () { move(task, 1); } }>
                                                                            &rsaquo;
                                                                        </button>
                                                                    </span>

                                                                    <span>
                                                                        <button type="button" className="btn btn-sm btn-link py-0"
                                                                            onClick={ function () { open_edit(task); } }>
                                                                            Edit
                                                                        </button>

                                                                        { can_delete && (
                                                                            <button type="button" className="btn btn-sm btn-link text-danger py-0"
                                                                                onClick={ function () { remove(task); } }>
                                                                                Delete
                                                                            </button>
                                                                        ) }
                                                                    </span>
                                                                </div>
                                                            ) }
                                                        </div>
                                                    </div>
                                                );
                                            }) }
                                        </div>
                                    </div>
                                </div>
                            );
                        }) }
                    </div>
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("board-app")).render(<BoardApp />);
    </script>
@endpush
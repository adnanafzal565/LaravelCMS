@extends ("theme::layouts/app")
@section ("title", "Chat")
@section ("app_shell", "1")

@section ("main")
    <div id="chat-app"></div>
@endsection

{{-- @push runs after script.js and the theme's app.js are loaded --}}
@push ("scripts")
    @include ("ProjectManager::partials/attachments-ui")

    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            people: { maxHeight: "520px", overflowY: "auto" },
            messages: { height: "420px", overflowY: "auto" },
            bubble: { maxWidth: "75%", whiteSpace: "pre-wrap", wordBreak: "break-word" },
            preview: { maxWidth: "210px" },
            draft: { resize: "none" }
        };

        const role_labels = {
            manager: "Manager",
            developer: "Developer",
            team_member: "Team member",
            client: "Client"
        };

        // how often the browser asks the server for new messages (milliseconds)
        const POLL_INTERVAL = 4000;

        function format_time(value) {
            return new Date(value).toLocaleTimeString([], { hour: "2-digit", minute: "2-digit" });
        }

        function format_day(value) {
            return new Date(value).toLocaleDateString(undefined, { month: "short", day: "numeric" });
        }

        function ChatApp() {
            const [people, set_people] = React.useState([]);
            const [me, set_me] = React.useState(null);
            const [active, set_active] = React.useState(null);
            const [messages, set_messages] = React.useState([]);
            const [draft, set_draft] = React.useState("");
            const [search, set_search] = React.useState("");
            const [loading, set_loading] = React.useState(true);
            const [sending, set_sending] = React.useState(false);
            const [files, set_files] = React.useState([]);

            // refs keep the newest values for the polling timer (state would be stale inside it)
            const active_ref = React.useRef(null);
            const last_id_ref = React.useRef(0);
            const messages_box_ref = React.useRef(null);

            // silent = true for background polling (no error popups)
            const load_people = React.useCallback(async function (silent) {
                const request = silent ? ajax_silent : ajax;

                await request("/api/project-manager/chat/conversations", null, function (response) {
                    set_people(response.people);
                    set_me(response.me);

                    const unread = response.people.reduce(function (sum, person) {
                        return sum + person.unread;
                    }, 0);

                    pm_update_chat_badge(unread);
                });

                set_loading(false);
            }, []);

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

            // polling: only the messages newer than the last one we have
            const load_new_messages = React.useCallback(async function () {
                const partner_id = active_ref.current;

                if (!partner_id) {
                    return;
                }

                await ajax_silent("/api/project-manager/chat/messages", {
                    user_id: partner_id,
                    after_id: last_id_ref.current
                }, function (response) {
                    if (active_ref.current === partner_id) {
                        add_messages(response.messages);
                    }
                });
            }, [add_messages]);

            async function open_chat(person) {
                active_ref.current = person.user_id;
                last_id_ref.current = 0;

                set_active(person);
                set_messages([]);

                await ajax("/api/project-manager/chat/messages", to_form_data({
                    user_id: person.user_id
                }), function (response) {
                    if (active_ref.current === person.user_id) {
                        add_messages(response.messages);
                    }
                });

                // opening the thread marked its messages as read
                load_people(true);
            }

            async function send(event) {
                event.preventDefault();

                const body = draft.trim();

                if ((!body && files.length === 0) || !active) {
                    return;
                }

                set_sending(true);

                await ajax("/api/project-manager/chat/send", to_form_data({
                    user_id: active.user_id,
                    body: body,
                    attachments: files
                }), function (response) {
                    set_draft("");
                    set_files([]);
                    add_messages([response.chat_message]);
                    load_people(true);
                });

                set_sending(false);
            }

            // Enter sends, Shift+Enter adds a new line
            function on_draft_key_down(event) {
                if (event.key === "Enter" && !event.shiftKey) {
                    send(event);
                }
            }

            // first load (and open the person from ?user=ID when given)
            React.useEffect(function () {
                load_people(false);
            }, [load_people]);

            React.useEffect(function () {
                const user_id = new URLSearchParams(window.location.search).get("user");

                if (user_id && !active_ref.current) {
                    const person = people.find(function (item) { return String(item.user_id) === user_id; });

                    if (person) {
                        open_chat(person);
                    }
                }
            }, [people]);

            // background polling
            React.useEffect(function () {
                const timer = setInterval(function () {
                    load_people(true);
                    load_new_messages();
                }, POLL_INTERVAL);

                return function () {
                    clearInterval(timer);
                };
            }, [load_people, load_new_messages]);

            // keep the newest message in view
            React.useEffect(function () {
                const box = messages_box_ref.current;

                if (box) {
                    box.scrollTop = box.scrollHeight;
                }
            }, [messages]);

            const visible_people = React.useMemo(function () {
                const term = search.trim().toLowerCase();

                return people.filter(function (person) {
                    return !term
                        || person.name.toLowerCase().includes(term)
                        || person.email.toLowerCase().includes(term);
                });
            }, [people, search]);

            return (
                <>
                    <h3 className="mb-4">Chat</h3>

                    <div className="row g-3">
                        <div className="col-12 col-md-4">
                            <div className="card">
                                <div className="card-body pb-2">
                                    <input type="search" className="form-control" placeholder="Search people"
                                        value={ search }
                                        onChange={ function (event) { set_search(event.target.value); } } />
                                </div>

                                <div className="list-group list-group-flush" style={ style.people }>
                                    { loading && <div className="p-3 text-muted">Loading...</div> }

                                    { !loading && visible_people.length === 0 && (
                                        <div className="p-3 text-muted">
                                            { people.length === 0
                                                ? "There is nobody to chat with yet. Add members first."
                                                : "No one found." }
                                        </div>
                                    ) }

                                    { visible_people.map(function (person) {
                                        const is_active = active?.user_id === person.user_id;

                                        return (
                                            <button type="button" key={ person.user_id }
                                                className={ "list-group-item list-group-item-action " + (is_active ? "active" : "") }
                                                onClick={ function () { open_chat(person); } }>

                                                <div className="d-flex justify-content-between align-items-center">
                                                    <span className="fw-semibold">{ person.name }</span>

                                                    { person.unread > 0 && (
                                                        <span className="badge bg-danger rounded-pill">{ person.unread }</span>
                                                    ) }
                                                </div>

                                                <div className={ "small " + (is_active ? "" : "text-muted") }>
                                                    { role_labels[person.role] }
                                                </div>

                                                { person.last_message && (
                                                    <div className={ "small text-truncate " + (is_active ? "" : "text-muted") } style={ style.preview }>
                                                        { person.last_message.mine ? "You: " : "" }{ person.last_message.body }
                                                    </div>
                                                ) }
                                            </button>
                                        );
                                    }) }
                                </div>
                            </div>
                        </div>

                        <div className="col-12 col-md-8">
                            <div className="card">
                                { !active && (
                                    <div className="card-body text-center text-muted py-5">
                                        Choose someone from the list to start chatting.
                                    </div>
                                ) }

                                { active && (
                                    <>
                                        <div className="card-header">
                                            <strong>{ active.name }</strong>
                                            <span className="text-muted small ms-2">{ active.email }</span>
                                        </div>

                                        <div className="card-body" style={ style.messages } ref={ messages_box_ref }>
                                            { messages.length === 0 && (
                                                <p className="text-muted text-center my-4">
                                                    No messages yet. Say hello!
                                                </p>
                                            ) }

                                            { messages.map(function (message) {
                                                const mine = message.sender_id === me?.user_id;

                                                return (
                                                    <div key={ message.id } className={ "d-flex flex-column mb-2 " + (mine ? "align-items-end" : "align-items-start") }>
                                                        <div style={ style.bubble }
                                                            className={ "rounded px-3 py-2 " + (mine ? "bg-primary text-white" : "bg-light border") }>
                                                            { message.body }
                                                            <AttachmentList attachments={ message.attachments } mine={ mine } />
                                                        </div>

                                                        <span className="text-muted small">
                                                            { format_day(message.created_at) } { format_time(message.created_at) }
                                                        </span>
                                                    </div>
                                                );
                                            }) }
                                        </div>

                                        <form className="card-footer" onSubmit={ send }>
                                            <AttachmentPicker files={ files } on_change={ set_files } disabled={ sending } />

                                            <div className="d-flex gap-2">
                                                <textarea className="form-control" rows="2" style={ style.draft }
                                                    placeholder="Type a message (Enter to send, Shift+Enter for a new line)"
                                                    value={ draft }
                                                    onChange={ function (event) { set_draft(event.target.value); } }
                                                    onKeyDown={ on_draft_key_down }></textarea>

                                                <button type="submit" className="btn btn-primary" disabled={ sending || (!draft.trim() && files.length === 0) }>
                                                    Send
                                                </button>
                                            </div>
                                        </form>
                                    </>
                                ) }
                            </div>
                        </div>
                    </div>
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("chat-app")).render(<ChatApp />);
    </script>
@endpush
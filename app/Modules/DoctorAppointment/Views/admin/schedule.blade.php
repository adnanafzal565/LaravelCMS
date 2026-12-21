@extends ("theme::layouts/admin")
@section ("title", "Schedule")

@section ("main")
    <div id="schedule-app"></div>
@endsection

{{-- Schedule management. @push runs after script.js and the theme's app.js are loaded --}}
@push ("scripts")
    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            dayName: { width: "150px", flexShrink: 0 },
            time: { width: "130px" },
            field: { maxWidth: "280px" },
            narrow: { maxWidth: "140px" },
            date: { maxWidth: "180px" }
        };

        // ISO weekdays, like the server: 1 = Monday ... 7 = Sunday
        const weekdays = [
            [1, "Monday"], [2, "Tuesday"], [3, "Wednesday"], [4, "Thursday"],
            [5, "Friday"], [6, "Saturday"], [7, "Sunday"]
        ];

        // the server sends {} or [] (when nothing is set yet); the page works with an array per weekday
        function to_days(hours) {
            const days = {};

            weekdays.forEach(function (day) {
                days[day[0]] = (hours && hours[day[0]]) ? hours[day[0]].map(function (shift) { return { ...shift }; }) : [];
            });

            return days;
        }

        // "13:00" + 4 hours -> "17:00" (never past the end of the day)
        function plus_hours(time, hours) {
            const parts = time.split(":");
            const minutes = Math.min(23 * 60 + 59, parseInt(parts[0], 10) * 60 + parseInt(parts[1], 10) + hours * 60);

            return String(Math.floor(minutes / 60)).padStart(2, "0") + ":" + String(minutes % 60).padStart(2, "0");
        }

        // ---------------------------------------------------------- weekly hours

        function WeeklyHours(props) {
            const [days, set_days] = React.useState(function () { return to_days(props.hours); });
            const [saving, set_saving] = React.useState(false);

            function change(weekday, shifts) {
                set_days({ ...days, [weekday]: shifts });
            }

            function toggle(weekday) {
                change(weekday, days[weekday].length > 0 ? [] : [{ start: "09:00", end: "17:00" }]);
            }

            function change_shift(weekday, index, field, value) {
                change(weekday, days[weekday].map(function (shift, position) {
                    return position === index ? { ...shift, [field]: value } : shift;
                }));
            }

            function add_shift(weekday) {
                const last = days[weekday][days[weekday].length - 1];

                change(weekday, [...days[weekday], { start: last.end, end: plus_hours(last.end, 4) }]);
            }

            function remove_shift(weekday, index) {
                change(weekday, days[weekday].filter(function (shift, position) { return position !== index; }));
            }

            // Monday's shifts for Tuesday to Friday
            function copy_monday() {
                const copy = { ...days };

                [2, 3, 4, 5].forEach(function (weekday) {
                    copy[weekday] = days[1].map(function (shift) { return { ...shift }; });
                });

                set_days(copy);
            }

            async function save() {
                const payload = {};

                weekdays.forEach(function (day) {
                    if (days[day[0]].length > 0) {
                        payload[day[0]] = days[day[0]];
                    }
                });

                set_saving(true);

                await ajax("/api/doctor-appointment/admin/schedule/hours", to_form_data({
                    // the shifts of every day travel as JSON text
                    days: JSON.stringify(payload)
                }), function (response) {
                    set_days(to_days(response.hours));
                    swal.fire("Saved", response.message, "success");
                });

                set_saving(false);
            }

            return (
                <div className="card mb-4">
                    <div className="card-header">Weekly hours</div>

                    <div className="card-body">
                        <p className="text-muted">
                            When you see patients. A day can have several shifts, for example a morning and an evening one.
                            Patients can only book inside these hours.
                        </p>

                        { weekdays.map(function (day) {
                            const weekday = day[0];
                            const shifts = days[weekday];

                            return (
                                <div className="da-day-row" key={ weekday }>
                                    <div style={ style.dayName }>
                                        <div className="form-check form-switch">
                                            <input type="checkbox" className="form-check-input" role="switch" id={ "day-" + weekday }
                                                checked={ shifts.length > 0 } onChange={ function () { toggle(weekday); } } />
                                            <label className="form-check-label fw-semibold" htmlFor={ "day-" + weekday }>{ day[1] }</label>
                                        </div>
                                    </div>

                                    <div className="flex-grow-1">
                                        { shifts.length === 0 && <span className="text-muted">Closed</span> }

                                        { shifts.map(function (shift, index) {
                                            return (
                                                <div className="d-flex align-items-center gap-2 mb-2" key={ index }>
                                                    <input type="time" className="form-control form-control-sm" style={ style.time } value={ shift.start }
                                                        onChange={ function (event) { change_shift(weekday, index, "start", event.target.value); } } />
                                                    <span className="text-muted">to</span>
                                                    <input type="time" className="form-control form-control-sm" style={ style.time } value={ shift.end }
                                                        onChange={ function (event) { change_shift(weekday, index, "end", event.target.value); } } />

                                                    <button type="button" className="btn btn-sm btn-link text-danger" title="Remove this shift"
                                                        onClick={ function () { remove_shift(weekday, index); } }>
                                                        &times;
                                                    </button>
                                                </div>
                                            );
                                        }) }

                                        { shifts.length > 0 && shifts.length < 4 && (
                                            <button type="button" className="btn btn-sm btn-link p-0" onClick={ function () { add_shift(weekday); } }>
                                                + Add a shift
                                            </button>
                                        ) }

                                        { weekday === 1 && shifts.length > 0 && (
                                            <button type="button" className="btn btn-sm btn-link p-0 ms-3" onClick={ copy_monday }>
                                                Copy to Tuesday - Friday
                                            </button>
                                        ) }
                                    </div>
                                </div>
                            );
                        }) }

                        <button type="button" className="btn btn-primary mt-3" disabled={ saving } onClick={ save }>
                            { saving ? "Saving..." : "Save weekly hours" }
                        </button>
                    </div>
                </div>
            );
        }

        // ------------------------------------------------------------ settings

        function Settings(props) {
            const [form, set_form] = React.useState({ ...props.settings });
            const [saving, set_saving] = React.useState(false);

            function change(name, value) {
                set_form({ ...form, [name]: value });
            }

            async function save(event) {
                event.preventDefault();

                set_saving(true);

                await ajax("/api/doctor-appointment/admin/schedule/settings", to_form_data({
                    ...form,
                    auto_confirm: form.auto_confirm ? 1 : 0
                }), function (response) {
                    set_form({ ...response.settings });
                    props.on_saved(response);
                    swal.fire("Saved", response.message, "success");
                });

                set_saving(false);
            }

            return (
                <form className="card mb-4" onSubmit={ save }>
                    <div className="card-header">Appointment settings</div>

                    <div className="card-body">
                        <div className="row g-3">
                            <div className="col-md-4">
                                <label className="form-label">Length of one appointment</label>
                                <select className="form-select" value={ form.slot_minutes }
                                    onChange={ function (event) { change("slot_minutes", parseInt(event.target.value, 10)); } }>
                                    { props.slot_options.map(function (minutes) {
                                        return <option key={ minutes } value={ minutes }>{ minutes } minutes</option>;
                                    }) }
                                </select>
                            </div>

                            <div className="col-md-4">
                                <label className="form-label">Patients can book up to</label>
                                <div className="input-group">
                                    <input type="number" min="1" max="365" className="form-control" value={ form.booking_days_ahead }
                                        onChange={ function (event) { change("booking_days_ahead", event.target.value); } } />
                                    <span className="input-group-text">days ahead</span>
                                </div>
                            </div>

                            <div className="col-md-4">
                                <label className="form-label">Minimum notice</label>
                                <div className="input-group">
                                    <input type="number" min="0" max="168" className="form-control" value={ form.min_notice_hours }
                                        onChange={ function (event) { change("min_notice_hours", event.target.value); } } />
                                    <span className="input-group-text">hours</span>
                                </div>
                                <div className="form-text">A patient cannot book something that starts sooner than this.</div>
                            </div>

                            <div className="col-md-6">
                                <label className="form-label">Clinic timezone</label>
                                <select className="form-select" value={ form.timezone }
                                    onChange={ function (event) { change("timezone", event.target.value); } }>
                                    { props.timezones.map(function (zone) {
                                        return <option key={ zone } value={ zone }>{ zone }</option>;
                                    }) }
                                </select>
                                <div className="form-text">Clinic time now: <strong>{ props.now }</strong>. All hours on this page use this timezone.</div>
                            </div>

                            <div className="col-md-6">
                                <label className="form-label">New bookings</label>

                                <div className="form-check form-switch">
                                    <input type="checkbox" className="form-check-input" role="switch" id="auto-confirm"
                                        checked={ !!form.auto_confirm } onChange={ function (event) { change("auto_confirm", event.target.checked); } } />
                                    <label className="form-check-label" htmlFor="auto-confirm">Confirm automatically</label>
                                </div>

                                <div className="form-text">When off, you confirm every booking yourself.</div>
                            </div>
                        </div>

                        <button type="submit" className="btn btn-primary mt-3" disabled={ saving }>
                            { saving ? "Saving..." : "Save settings" }
                        </button>
                    </div>
                </form>
            );
        }

        // ------------------------------------------------------------ days off

        function DaysOff(props) {
            const [list, set_list] = React.useState(props.days_off);
            const [form, set_form] = React.useState({ date_from: "", date_to: "", reason: "" });
            const [saving, set_saving] = React.useState(false);

            const today = props.today;

            function change(name, value) {
                // the last day cannot be before the first one
                const next = { ...form, [name]: value };

                if (name === "date_from" && (next.date_to === "" || next.date_to < value)) {
                    next.date_to = value;
                }

                set_form(next);
            }

            async function add(event) {
                event.preventDefault();

                set_saving(true);

                await ajax("/api/doctor-appointment/admin/schedule/days-off/store", to_form_data(form), function (response) {
                    set_list(response.days_off);
                    set_form({ date_from: "", date_to: "", reason: "" });
                });

                set_saving(false);
            }

            async function remove(item) {
                await ajax("/api/doctor-appointment/admin/schedule/days-off/delete", to_form_data({
                    id: item.id
                }), function (response) {
                    set_list(response.days_off);
                });
            }

            return (
                <div className="card mb-4">
                    <div className="card-header">Days off</div>

                    <div className="card-body">
                        <p className="text-muted">Holidays, conferences, any time you are away. Patients cannot book these days.</p>

                        <form className="row g-2 align-items-end mb-3" onSubmit={ add }>
                            <div className="col-auto">
                                <label className="form-label small mb-0">From</label>
                                <input type="date" className="form-control form-control-sm" style={ style.date } value={ form.date_from } required
                                    onChange={ function (event) { change("date_from", event.target.value); } } />
                            </div>

                            <div className="col-auto">
                                <label className="form-label small mb-0">To (last day away)</label>
                                <input type="date" className="form-control form-control-sm" style={ style.date } value={ form.date_to } min={ form.date_from } required
                                    onChange={ function (event) { change("date_to", event.target.value); } } />
                            </div>

                            <div className="col">
                                <label className="form-label small mb-0">Reason (optional)</label>
                                <input type="text" className="form-control form-control-sm" maxLength="120" value={ form.reason }
                                    onChange={ function (event) { change("reason", event.target.value); } } />
                            </div>

                            <div className="col-auto">
                                <button type="submit" className="btn btn-sm btn-primary" disabled={ saving }>Add</button>
                            </div>
                        </form>

                        { list.length === 0 && <p className="text-muted mb-0">No days off yet.</p> }

                        { list.length > 0 && (
                            <div className="table-responsive">
                                <table className="table table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>From</th>
                                            <th>To</th>
                                            <th>Reason</th>
                                            <th></th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        { list.map(function (item) {
                                            const over = item.date_to < today;

                                            return (
                                                <tr key={ item.id } className={ over ? "text-muted" : "" }>
                                                    <td>{ format_date(item.date_from) }</td>
                                                    <td>{ format_date(item.date_to) }</td>
                                                    <td>
                                                        { item.reason || "-" }
                                                        { over && <span className="badge bg-secondary ms-2">over</span> }
                                                    </td>
                                                    <td className="text-end">
                                                        <button type="button" className="btn btn-sm btn-link text-danger p-0" onClick={ function () { remove(item); } }>Remove</button>
                                                    </td>
                                                </tr>
                                            );
                                        }) }
                                    </tbody>
                                </table>
                            </div>
                        ) }
                    </div>
                </div>
            );
        }

        // ------------------------------------------------------------- preview

        // what a patient would see on one day
        function Preview(props) {
            const [date, set_date] = React.useState(props.today);
            const [result, set_result] = React.useState(null);
            const [loading, set_loading] = React.useState(false);

            async function show() {
                set_loading(true);

                await ajax("/api/doctor-appointment/admin/schedule/preview", to_form_data({
                    date: date
                }), function (response) {
                    set_result(response);
                });

                set_loading(false);
            }

            return (
                <div className="card">
                    <div className="card-header">Preview</div>

                    <div className="card-body">
                        <p className="text-muted">Pick a day to see the times a patient could choose, with the hours, days off and settings above.</p>

                        <div className="d-flex align-items-end gap-2 mb-3">
                            <div>
                                <label className="form-label small mb-0">Day</label>
                                <input type="date" className="form-control form-control-sm" style={ style.date } value={ date }
                                    onChange={ function (event) { set_date(event.target.value); } } />
                            </div>

                            <button type="button" className="btn btn-sm btn-outline-primary" disabled={ loading || date === "" } onClick={ show }>
                                Show times
                            </button>
                        </div>

                        { result && (
                            <>
                                <div className={ "mb-2 " + (result.state === "open" ? "fw-semibold" : "text-muted") }>
                                    { format_date(result.date) }: { result.message }
                                </div>

                                <div className="d-flex flex-wrap gap-2">
                                    { result.slots.map(function (slot) {
                                        return <span className="da-slot" key={ slot.start }>{ slot.start }</span>;
                                    }) }
                                </div>
                            </>
                        ) }
                    </div>
                </div>
            );
        }

        // ---------------------------------------------------------------- page

        function ScheduleApp() {
            const [data, set_data] = React.useState(null);

            React.useEffect(function () {
                ajax("/api/doctor-appointment/admin/schedule/fetch", null, function (response) {
                    set_data(response);
                });
            }, []);

            if (!data) {
                return <p className="text-muted">Loading...</p>;
            }

            // the clinic's date today ("2026-12-21 10:10" -> "2026-12-21")
            const today = data.now.substring(0, 10);

            return (
                <>
                    <div className="da-page-header">
                        <h3>Schedule</h3>
                    </div>

                    <WeeklyHours hours={ data.hours } />

                    <Settings settings={ data.settings } slot_options={ data.slot_options } timezones={ data.timezones } now={ data.now }
                        on_saved={ function (response) { set_data({ ...data, settings: response.settings, now: response.now }); } } />

                    <DaysOff days_off={ data.days_off } today={ today } />

                    <Preview today={ today } />
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("schedule-app")).render(<ScheduleApp />);
    </script>
@endpush
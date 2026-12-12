@extends ("theme::layouts/admin")
@section ("title", "Landing page")

@section ("main")
    <div id="landing-app"></div>
@endsection

{{-- The landing page editor. @push runs after script.js and the theme's app.js are loaded --}}
@push ("scripts")
    <script type="text/babel">
        // all styles of this component live here (no inline style objects in the JSX)
        const style = {
            image: { maxHeight: "120px", maxWidth: "100%" },
            tabs: { overflowX: "auto", flexWrap: "nowrap" },
            tab: { whiteSpace: "nowrap" },
            iconSelect: { maxWidth: "260px" }
        };

        const icon_options = [
            "fa-stethoscope", "fa-user-doctor", "fa-heart-pulse", "fa-notes-medical", "fa-pills", "fa-syringe",
            "fa-tooth", "fa-baby", "fa-eye", "fa-ear-listen", "fa-brain", "fa-bone", "fa-lungs",
            "fa-microscope", "fa-hospital"
        ];

        // What each section of the page has, in the order the editor shows it.
        // type: text, textarea, image, list (a list of short texts), items (a list of small forms), select
        const schema = {
            general: {
                label: "General",
                help: "The name and tagline shown on every page, and your logo.",
                fields: [
                    { name: "clinic_name", label: "Clinic name", type: "text" },
                    { name: "tagline", label: "Tagline", type: "text" },
                    { name: "logo", label: "Logo (optional)", type: "image" }
                ]
            },
            hero: {
                label: "Top banner",
                help: "The first thing a visitor sees.",
                fields: [
                    { name: "heading", label: "Heading", type: "text" },
                    { name: "subheading", label: "Text below the heading", type: "textarea", rows: 2 },
                    { name: "button_text", label: "Booking button text", type: "text" },
                    { name: "image", label: "Picture (optional)", type: "image" }
                ]
            },
            about: {
                label: "About the doctor",
                help: "Who you are.",
                fields: [
                    { name: "title", label: "Section title", type: "text" },
                    { name: "doctor_name", label: "Doctor's name", type: "text" },
                    { name: "specialty", label: "Specialty", type: "text" },
                    { name: "experience", label: "Experience (short)", type: "text" },
                    { name: "bio", label: "About you", type: "textarea", rows: 6 },
                    { name: "photo", label: "Photo (optional)", type: "image" },
                    { name: "qualifications", label: "Qualifications", type: "list", placeholder: "MBBS", max: 10 }
                ]
            },
            services: {
                label: "Services",
                help: "What you offer. The section is hidden when there are no services.",
                fields: [
                    { name: "title", label: "Section title", type: "text" },
                    { name: "intro", label: "Short introduction", type: "text" },
                    {
                        name: "items", label: "Services", type: "items", max: 12, add_label: "Add a service",
                        fields: [
                            { name: "title", label: "Name", type: "text" },
                            { name: "description", label: "Description", type: "textarea", rows: 2 },
                            { name: "icon", label: "Icon", type: "select", options: icon_options }
                        ]
                    }
                ]
            },
            testimonials: {
                label: "Testimonials",
                help: "What patients say. The section is hidden when there are none.",
                fields: [
                    { name: "title", label: "Section title", type: "text" },
                    {
                        name: "items", label: "Testimonials", type: "items", max: 12, add_label: "Add a testimonial",
                        fields: [
                            { name: "name", label: "Patient name", type: "text" },
                            { name: "text", label: "What they said", type: "textarea", rows: 3 }
                        ]
                    }
                ]
            },
            faq: {
                label: "Questions",
                help: "Frequently asked questions. The section is hidden when there are none.",
                fields: [
                    { name: "title", label: "Section title", type: "text" },
                    {
                        name: "items", label: "Questions", type: "items", max: 20, add_label: "Add a question",
                        fields: [
                            { name: "question", label: "Question", type: "text" },
                            { name: "answer", label: "Answer", type: "textarea", rows: 3 }
                        ]
                    }
                ]
            },
            contact: {
                label: "Contact",
                help: "How patients reach you. Leave a field empty to hide it.",
                fields: [
                    { name: "title", label: "Section title", type: "text" },
                    { name: "address", label: "Address", type: "textarea", rows: 2 },
                    { name: "phone", label: "Phone", type: "text" },
                    { name: "whatsapp", label: "WhatsApp number (with country code)", type: "text" },
                    { name: "email", label: "Email", type: "text" },
                    { name: "hours_note", label: "Opening hours (text)", type: "textarea", rows: 3 },
                    { name: "map_embed_url", label: "Map address", type: "text", help: "In Google Maps: Share, Embed a map, and copy only the address that follows src=. It must start with https://" }
                ]
            },
            seo: {
                label: "Search engines",
                help: "How the page appears in Google.",
                fields: [
                    { name: "title", label: "Page title", type: "text", help: "Up to 70 characters. Empty: the clinic name is used." },
                    { name: "description", label: "Description", type: "textarea", rows: 2, help: "Up to 160 characters." }
                ]
            }
        };

        // a picture: choose a file, it is uploaded at once, it belongs to the page when the section is saved
        function ImageField(props) {
            const [uploading, set_uploading] = React.useState(false);

            async function choose(event) {
                const file = event.target.files[0];

                // lets the same file be chosen again later
                event.target.value = "";

                if (!file) {
                    return;
                }

                set_uploading(true);

                await ajax("/api/doctor-appointment/admin/landing/image", to_form_data({
                    image: file
                }), function (response) {
                    props.on_change(response.path);
                });

                set_uploading(false);
            }

            return (
                <div>
                    { props.value && (
                        <div className="mb-2">
                            <img src={ baseUrl + props.value } alt="" className="rounded border" style={ style.image } />
                        </div>
                    ) }

                    <label className="btn btn-sm btn-outline-primary me-2">
                        { uploading ? "Uploading..." : (props.value ? "Change picture" : "Choose picture") }
                        <input type="file" hidden accept=".jpg,.jpeg,.png,.webp" disabled={ uploading } onChange={ choose } />
                    </label>

                    { props.value && (
                        <button type="button" className="btn btn-sm btn-outline-danger" onClick={ function () { props.on_change(""); } }>
                            Remove
                        </button>
                    ) }

                    <div className="form-text">JPG, PNG or WebP, up to 3 MB.</div>
                </div>
            );
        }

        // a list of short texts (for example the qualifications)
        function ListField(props) {
            const items = props.value || [];

            function change(index, text) {
                props.on_change(items.map(function (item, position) {
                    return position === index ? text : item;
                }));
            }

            return (
                <div>
                    { items.map(function (item, index) {
                        return (
                            <div className="input-group mb-2" key={ index }>
                                <input type="text" className="form-control" value={ item } placeholder={ props.field.placeholder }
                                    onChange={ function (event) { change(index, event.target.value); } } />

                                <button type="button" className="btn btn-outline-danger"
                                    onClick={ function () { props.on_change(items.filter(function (x, position) { return position !== index; })); } }>
                                    &times;
                                </button>
                            </div>
                        );
                    }) }

                    <button type="button" className="btn btn-sm btn-outline-secondary" disabled={ items.length >= props.field.max }
                        onClick={ function () { props.on_change([...items, ""]); } }>
                        Add
                    </button>
                </div>
            );
        }

        // a list of small forms (for example the services)
        function ItemsField(props) {
            const items = props.value || [];

            function change(index, name, value) {
                props.on_change(items.map(function (item, position) {
                    return position === index ? { ...item, [name]: value } : item;
                }));
            }

            function add() {
                const blank = {};

                props.field.fields.forEach(function (sub) {
                    blank[sub.name] = sub.type === "select" ? sub.options[0] : "";
                });

                props.on_change([...items, blank]);
            }

            return (
                <div>
                    { items.map(function (item, index) {
                        return (
                            <div className="border rounded p-3 mb-3 bg-light" key={ index }>
                                <div className="d-flex justify-content-between mb-2">
                                    <strong className="small text-muted">#{ index + 1 }</strong>

                                    <button type="button" className="btn btn-sm btn-link text-danger p-0"
                                        onClick={ function () { props.on_change(items.filter(function (x, position) { return position !== index; })); } }>
                                        Remove
                                    </button>
                                </div>

                                { props.field.fields.map(function (sub) {
                                    return (
                                        <div className="mb-2" key={ sub.name }>
                                            <label className="form-label small mb-1">{ sub.label }</label>
                                            <Field field={ sub } value={ item[sub.name] } on_change={ function (value) { change(index, sub.name, value); } } />
                                        </div>
                                    );
                                }) }
                            </div>
                        );
                    }) }

                    <button type="button" className="btn btn-sm btn-outline-secondary" disabled={ items.length >= props.field.max } onClick={ add }>
                        { props.field.add_label }
                    </button>
                </div>
            );
        }

        // one field, whatever its type
        function Field(props) {
            const field = props.field;
            const value = props.value ?? "";

            if (field.type === "image") {
                return <ImageField value={ value } on_change={ props.on_change } />;
            }

            if (field.type === "list") {
                return <ListField field={ field } value={ props.value } on_change={ props.on_change } />;
            }

            if (field.type === "items") {
                return <ItemsField field={ field } value={ props.value } on_change={ props.on_change } />;
            }

            if (field.type === "textarea") {
                return (
                    <textarea className="form-control" rows={ field.rows || 3 } value={ value }
                        onChange={ function (event) { props.on_change(event.target.value); } }></textarea>
                );
            }

            if (field.type === "select") {
                return (
                    <select className="form-select" style={ style.iconSelect } value={ value || field.options[0] }
                        onChange={ function (event) { props.on_change(event.target.value); } }>
                        { field.options.map(function (option) {
                            return <option key={ option } value={ option }>{ option.replace("fa-", "").replace(/-/g, " ") }</option>;
                        }) }
                    </select>
                );
            }

            return (
                <input type="text" className="form-control" value={ value }
                    onChange={ function (event) { props.on_change(event.target.value); } } />
            );
        }

        function LandingEditor() {
            const [content, set_content] = React.useState(null);
            const [tab, set_tab] = React.useState("general");
            const [saving, set_saving] = React.useState(false);

            React.useEffect(function () {
                ajax("/api/doctor-appointment/admin/landing/fetch", null, function (response) {
                    set_content(response.content);
                });
            }, []);

            function change_field(name, value) {
                set_content({
                    ...content,
                    [tab]: { ...content[tab], [name]: value }
                });
            }

            // every section is saved on its own
            async function save() {
                set_saving(true);

                await ajax("/api/doctor-appointment/admin/landing/save", to_form_data({
                    section: tab,
                    // lists travel as JSON text
                    data: JSON.stringify(content[tab])
                }), function (response) {
                    set_content({ ...content, [tab]: response.data });
                    swal.fire("Saved", schema[tab].label + " has been saved.", "success");
                });

                set_saving(false);
            }

            if (!content) {
                return <p className="text-muted">Loading...</p>;
            }

            const section = schema[tab];

            return (
                <>
                    <div className="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
                        <h3 className="mb-0">Landing page</h3>

                        <a href={ baseUrl } target="_blank" className="btn btn-outline-primary">View website</a>
                    </div>

                    <ul className="nav nav-tabs mb-4" style={ style.tabs }>
                        { Object.keys(schema).map(function (key) {
                            return (
                                <li className="nav-item" key={ key }>
                                    <button type="button" style={ style.tab } className={ "nav-link " + (tab === key ? "active" : "") }
                                        onClick={ function () { set_tab(key); } }>
                                        { schema[key].label }
                                    </button>
                                </li>
                            );
                        }) }
                    </ul>

                    <div className="card">
                        <div className="card-body">
                            <p className="text-muted">{ section.help }</p>

                            { section.fields.map(function (field) {
                                return (
                                    <div className="mb-3" key={ field.name }>
                                        <label className="form-label fw-semibold">{ field.label }</label>

                                        <Field field={ field } value={ content[tab][field.name] }
                                            on_change={ function (value) { change_field(field.name, value); } } />

                                        { field.help && <div className="form-text">{ field.help }</div> }
                                    </div>
                                );
                            }) }

                            <button type="button" className="btn btn-primary" disabled={ saving } onClick={ save }>
                                { saving ? "Saving..." : "Save " + section.label.toLowerCase() }
                            </button>
                        </div>
                    </div>
                </>
            );
        }

        ReactDOM.createRoot(document.getElementById("landing-app")).render(<LandingEditor />);
    </script>
@endpush
{{--
    Attachment pieces shared by the private chat and the task chat.
    Include it at the top of a page's @push("scripts") block, before the page's own script:
        @include ("ProjectManager::partials/attachments-ui")
--}}
<script type="text/babel">
    // limits come from config("project_manager.attachments"), so the server and the browser agree
    const ATTACHMENT_LIMITS = {
        max_files: {{ (int) config("project_manager.attachments.max_files") }},
        max_size_kb: {{ (int) config("project_manager.attachments.max_size_kb") }},
        accept: {!! json_encode("." . implode(",.", config("project_manager.attachments.mimes"))) !!}
    };

    // The "Attach files" button and the list of files chosen so far.
    // props: files (array of File), on_change(files), disabled
    function AttachmentPicker(props) {
        function choose(event) {
            const chosen = [...props.files, ...Array.from(event.target.files)];

            // lets the same file be chosen again later
            event.target.value = "";

            if (chosen.length > ATTACHMENT_LIMITS.max_files) {
                swal.fire("Too many files", "You can attach up to " + ATTACHMENT_LIMITS.max_files + " files.", "warning");
                return;
            }

            const too_big = chosen.find(function (file) {
                return file.size > ATTACHMENT_LIMITS.max_size_kb * 1024;
            });

            if (too_big) {
                swal.fire("File too large", too_big.name + " is bigger than " + Math.round(ATTACHMENT_LIMITS.max_size_kb / 1024) + " MB.", "warning");
                return;
            }

            props.on_change(chosen);
        }

        function remove(index) {
            props.on_change(props.files.filter(function (file, position) {
                return position !== index;
            }));
        }

        return (
            <div>
                <label className={ "btn btn-sm btn-outline-secondary mb-2 " + (props.disabled ? "disabled" : "") }>
                    <i className="fa-solid fa-paperclip"></i> Attach files
                    <input type="file" multiple hidden accept={ ATTACHMENT_LIMITS.accept }
                        disabled={ props.disabled } onChange={ choose } />
                </label>

                { props.files.map(function (file, index) {
                    return (
                        <span key={ index } className="badge bg-light text-dark border ms-1 mb-2">
                            { file.name } ({ pm_format_size(file.size) })

                            <button type="button" className="btn btn-sm btn-link text-danger p-0 ms-1"
                                onClick={ function () { remove(index); } }>
                                &times;
                            </button>
                        </span>
                    );
                }) }
            </div>
        );
    }

    // The files of a received or sent message, each one a download link.
    // props: attachments (array), mine (true inside the blue bubble)
    function AttachmentList(props) {
        if (!props.attachments || props.attachments.length === 0) {
            return null;
        }

        return (
            <div className="mt-1">
                { props.attachments.map(function (attachment) {
                    return (
                        <div key={ attachment.id }>
                            <button type="button"
                                className={ "btn btn-sm btn-link p-0 text-start " + (props.mine ? "text-white" : "") }
                                onClick={ function () { pm_download_attachment(attachment); } }>
                                <i className="fa-solid fa-paperclip"></i> { attachment.name } ({ pm_format_size(attachment.size) })
                            </button>
                        </div>
                    );
                }) }
            </div>
        );
    }
</script>
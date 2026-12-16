// Runs on every page of the Project Manager theme (loaded after /js/script.js).

// Log the user out: delete the token on the server, then on this browser
async function pm_logout(event) {
    event.preventDefault();

    await ajax("/api/logout", null);

    localStorage.removeItem(accessTokenKey);
    window.location.href = baseUrl;
}

// Load the logged-in user (same contract as the default theme's header)
async function pm_load_user() {
    function on_guest() {
        document.querySelectorAll(".pm-user-only").forEach(function (el) { el.style.display = "none"; });
        document.querySelectorAll(".pm-guest-only").forEach(function (el) { el.style.display = ""; });

        // the app pages need a login
        if (pm_is_shell) {
            window.location.href = route_login + "?redirect=" + encodeURIComponent(window.location.href);
        }
    }

    if (!localStorage.getItem(accessTokenKey)) {
        on_guest();
        return;
    }

    await ajax("/api/me", null, function (response) {
        window.user = response.user;

        document.querySelectorAll(".pm-guest-only").forEach(function (el) { el.style.display = "none"; });
        document.querySelectorAll(".pm-user-only").forEach(function (el) { el.style.display = ""; });

        const name = document.getElementById("pm-user-name");
        if (name) {
            name.innerText = response.user.name || "";
        }

        // the round avatar of the top bar: the first letter of the name
        const avatar = document.getElementById("pm-user-avatar");
        if (avatar) {
            avatar.innerText = (response.user.name || "?").trim().charAt(0).toUpperCase();
            avatar.title = response.user.name || "";
        }

        // for non-React pages
        if (typeof on_user_fetch !== "undefined") {
            on_user_fetch();
        }

        // for React pages (e.g. the profile page)
        globalState.setState({ user: response.user });
    }, on_guest);
}

pm_load_user();

// ---- helpers shared by the pages of this theme ----

// Turns { name: "x", ids: [1, 2] } into FormData (arrays are sent as ids[]=1&ids[]=2)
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

// "2027-01-05" -> "Jan 5, 2027" (in the visitor's language)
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

// true when a "YYYY-MM-DD" date is before today and the work is not finished
function is_past_due(value, finished) {
    if (!value || finished) {
        return false;
    }

    return value < new Date().toISOString().slice(0, 10);
}


// ---- background requests (chat polling) ----

// Same as ajax() but never shows an error popup, so a failed background
// request does not interrupt the user every few seconds.
async function ajax_silent(url, values, onSuccess) {
    try {
        const response = await axios.post(
            baseUrl + url,
            to_form_data(values || {}),
            { headers: { Authorization: "Bearer " + localStorage.getItem(accessTokenKey) } }
        );

        if (response.data.status == "success") {
            onSuccess?.(response.data);
        }
    } catch (exp) {
        // ignored on purpose, the next poll tries again
    }
}

// ---- unread chat messages badge in the sidebar ----

function pm_update_chat_badge(count) {
    const badge = document.getElementById("pm-chat-badge");

    if (!badge) {
        return;
    }

    badge.innerText = count;
    badge.classList.toggle("d-none", !count);
}

async function pm_refresh_unread() {
    await ajax_silent("/api/project-manager/chat/unread", null, function (response) {
        pm_update_chat_badge(response.unread);
    });
}

if (pm_is_shell) {
    pm_refresh_unread();
    setInterval(pm_refresh_unread, 15000);
}


// ---- chat attachments ----

// 1536 -> "1.5 KB"
function pm_format_size(bytes) {
    if (bytes < 1024) {
        return bytes + " B";
    }

    if (bytes < 1024 * 1024) {
        return (bytes / 1024).toFixed(1) + " KB";
    }

    return (bytes / (1024 * 1024)).toFixed(1) + " MB";
}

// Files are in private storage, so a plain link would not work: the login token
// has to travel with the request. We fetch the file ourselves and save it.
async function pm_download_attachment(attachment) {
    try {
        const response = await axios.get(
            baseUrl + "/api/project-manager/attachments/" + attachment.id,
            {
                responseType: "blob",
                headers: { Authorization: "Bearer " + localStorage.getItem(accessTokenKey) }
            }
        );

        const url = URL.createObjectURL(response.data);

        const link = document.createElement("a");
        link.href = url;
        link.download = attachment.name;
        document.body.appendChild(link);
        link.click();
        link.remove();

        setTimeout(function () { URL.revokeObjectURL(url); }, 10000);
    } catch (exp) {
        swal.fire("Error", "The file could not be downloaded.", "error");
    }
}
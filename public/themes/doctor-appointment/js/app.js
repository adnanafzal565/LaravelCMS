// Runs on every page of the Doctor Appointment theme (loaded after /js/script.js).

// is this user an administrator? (the site's "admin" and "super_admin" users)
function da_is_admin(user) {
    return !!user && (user.type === "admin" || user.type === "super_admin");
}

// Log the user out: delete the token on the server, then on this browser
async function da_logout(event) {
    event.preventDefault();

    await ajax("/api/logout", null);

    localStorage.removeItem(accessTokenKey);
    window.location.href = baseUrl;
}

// Finds out who is logged in. The result is a class on <body>, and the CSS shows or hides
// everything marked .da-guest-only / .da-user-only / .da-admin-only.
async function da_load_user() {
    function on_guest() {
        document.body.classList.remove("da-is-user", "da-is-admin");
        document.body.classList.add("da-is-guest");

        // the admin panel needs a login
        if (da_page === "admin") {
            window.location.href = route_login + "?redirect=" + encodeURIComponent(window.location.href);
        }
    }

    if (!localStorage.getItem(accessTokenKey)) {
        on_guest();
        return;
    }

    await ajax("/api/me", null, function (response) {
        window.user = response.user;

        const admin = da_is_admin(response.user);

        // a logged-in patient who opens the admin panel is sent back to the website
        if (da_page === "admin" && !admin) {
            window.location.href = baseUrl;
            return;
        }

        document.body.classList.remove("da-is-guest");
        document.body.classList.add("da-is-user");
        document.body.classList.toggle("da-is-admin", admin);

        // the admin panel stays hidden until we know the visitor may see it
        document.body.classList.add("da-verified");

        document.querySelectorAll(".da-user-name").forEach(function (element) {
            element.innerText = response.user.name || "";
        });

        // the round avatar of the admin top bar: the first letter of the name
        document.querySelectorAll(".da-avatar").forEach(function (element) {
            element.innerText = (response.user.name || "?").trim().charAt(0).toUpperCase();
            element.title = response.user.name || "";
        });

        // for non-React pages
        if (typeof on_user_fetch !== "undefined") {
            on_user_fetch();
        }

        // for React pages (e.g. the profile page)
        globalState.setState({ user: response.user });
    }, on_guest);
}

da_load_user();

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

// Same as ajax() but never shows an error popup, so a failed background
// request does not interrupt the user.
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
        // ignored on purpose, the caller tries again
    }
}
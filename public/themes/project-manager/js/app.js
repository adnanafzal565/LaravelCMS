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

        // for non-React pages
        if (typeof on_user_fetch !== "undefined") {
            on_user_fetch();
        }

        // for React pages (e.g. the profile page)
        globalState.setState({ user: response.user });
    }, on_guest);
}

pm_load_user();

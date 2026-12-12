{{-- Same globals as the default theme, because the copied login/register/profile pages use them.
     $page_type: "public" (the website) or "admin" (the module's own admin panel) --}}
<input type="hidden" id="base_url" value="{{ env('APP_URL') }}" />
<input type="hidden" id="route_login" value="{{ route('login') }}" />
<input type="hidden" id="route_register" value="{{ route('register') }}" />
<input type="hidden" id="route_profile" value="{{ route('pages.show', ['slug' => 'profile']) }}" />
<input type="hidden" id="route_admin_dashboard" value="{{ route('admin.dashboard') }}" />
<input type="hidden" id="route_api_keys" value="{{ route('api_keys.index') }}" />
<input type="hidden" id="route_apps_detail" value="{{ route('apps.detail') }}" />
<input type="hidden" id="api_key_header_key" value="{{ api_key_header_key() }}" />

<script>
    const baseUrl = document.getElementById("base_url").value;
    const route_login = document.getElementById("route_login").value;
    const route_register = document.getElementById("route_register").value;
    const route_profile = document.getElementById("route_profile").value;
    const route_admin_dashboard = document.getElementById("route_admin_dashboard").value;
    const route_api_keys = document.getElementById("route_api_keys").value;
    const route_apps_detail = document.getElementById("route_apps_detail").value;
    const api_key_header_key = document.getElementById("api_key_header_key").value;

    // "admin" pages are only for administrators (app.js sends everybody else away)
    const da_page = "{{ $page_type }}";
</script>
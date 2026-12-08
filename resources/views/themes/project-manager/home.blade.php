@extends ("theme::layouts/app")
@section ("title", site_title())

@section ("main")
    <div class="container py-5 text-center">
        <h1 class="display-5 fw-bold">Manage clients, projects and tasks in one place</h1>

        <p class="lead text-muted mt-3">
            Add your team, organise projects, assign tasks and talk to everyone
            in private chats and on every task.
        </p>

        <div class="mt-4 pm-guest-only">
            <a href="{{ route('register') }}" class="btn btn-primary me-2">Get started</a>
            <a href="{{ route('login') }}" class="btn btn-outline-secondary">Login</a>
        </div>

        <div class="mt-4 pm-user-only" style="display: none;">
            <a href="{{ url('project-manager') }}" class="btn btn-primary">Open app</a>
        </div>
    </div>
@endsection

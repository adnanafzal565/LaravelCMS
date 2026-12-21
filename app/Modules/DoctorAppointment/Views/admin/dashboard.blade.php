@extends ("theme::layouts/admin")
@section ("title", "Dashboard")

@section ("main")
    <div class="da-page-header">
        <div>
            <h3>Welcome</h3>
            <p class="text-muted mb-0">This is the admin panel of your clinic's website. Only administrators can see it.</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fa-solid fa-pager da-accent-icon"></i> Landing page</h5>
                    <p class="text-muted">Change the text, pictures, services and contact details your patients see on the home page.</p>
                    <a href="{{ url('doctor-appointment/admin/landing') }}" class="btn btn-sm btn-primary">Edit landing page</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fa-solid fa-calendar-days da-accent-icon"></i> Schedule</h5>
                    <p class="text-muted">Set your weekly hours, how long an appointment is, and the days you are away.</p>
                    <a href="{{ url('doctor-appointment/admin/schedule') }}" class="btn btn-sm btn-primary">Manage schedule</a>
                </div>
            </div>
        </div>

        <div class="col-md-6 col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5><i class="fa-solid fa-arrow-up-right-from-square da-accent-icon"></i> Your website</h5>
                    <p class="text-muted">See the page as your patients see it. While you are logged in, an "Edit this page" button follows you around.</p>
                    <a href="{{ route('home') }}" target="_blank" class="btn btn-sm btn-outline-primary">Open website</a>
                </div>
            </div>
        </div>
    </div>
@endsection
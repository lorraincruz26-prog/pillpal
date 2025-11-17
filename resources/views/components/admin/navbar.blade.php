<nav class="navbar navbar-expand-lg fixed-top" style="background: linear-gradient(90deg, #0056b3, #00aaff) !important; box-shadow:0 4px 10px rgba(0,0,0,0.3); z-index:1001; padding:15px 40px;">
    <div class="container-fluid">
        <a class="navbar-brand" href="{{ route('admin.dashboard') }}" style="font-weight:bold; color:#fff !important; font-size:1.4rem;">
            <i class="fa-solid fa-pills"></i> {{ config('app.name', 'PillPal') }}
        </a>

        <button class="navbar-toggler bg-light" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
            <ul class="navbar-nav">
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}" style="font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;">
                        <i class="fa-solid fa-home"></i> Home
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}" style="font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;">
                        <i class="fa-solid fa-users"></i> Users
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.medicine-list.*') ? 'active' : '' }}" href="{{ route('admin.medicine-list.index') }}" style="font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;">
                        <i class="fa-solid fa-pills"></i> Medicine List
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.patients.*') ? 'active' : '' }}" href="{{ route('admin.patients.index') }}" style="font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;">
                        <i class="fa-solid fa-users"></i> Patient Medicines
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ route('admin.reports.index') }}" style="font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;">
                        <i class="fa-solid fa-chart-line"></i> Reports
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('admin.logs.*') ? 'active' : '' }}" href="{{ route('admin.logs.index') }}" style="font-weight:600; font-size:1.1rem; margin-left:15px; transition:0.3s;">
                        <i class="fa-solid fa-bell"></i> Logs/Reminders
                    </a>
                </li>
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userDropdown" data-bs-toggle="dropdown" style="color:#fff !important; font-weight:600; font-size:1.1rem; margin-left:15px;">
                        <i class="fa-solid fa-user-circle" style="font-size:1.8rem;"></i>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li class="px-3 py-2 text-center">
                            <strong>{{ auth()->user()->name }}</strong>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item" href="{{ route('admin.profile.edit') }}">
                                <i class="fa-solid fa-gear me-2"></i> Settings
                            </a>
                        </li>
                        <li>
                            <button type="button" class="dropdown-item text-danger" data-bs-toggle="modal" data-bs-target="#logoutModal">
                                <i class="fa-solid fa-right-from-bracket me-2"></i> Logout
                            </button>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>

<!-- Logout Confirmation Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-labelledby="logoutModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title text-dark" id="logoutModalLabel">
                    <i class="fa-solid fa-triangle-exclamation me-2"></i>Confirm Logout
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center">
                    <i class="fa-solid fa-right-from-bracket fa-3x text-warning mb-3"></i>
                    <h5>Are you sure you want to logout?</h5>
                    <p class="text-muted mb-0">You will be redirected to the login page.</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa-solid fa-xmark me-1"></i> Cancel
                </button>
                <form method="POST" action="{{ route('logout') }}" class="d-inline">
                    @csrf
                    <button type="submit" class="btn btn-danger">
                        <i class="fa-solid fa-right-from-bracket me-1"></i> Yes, Logout
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
.navbar-nav .nav-link {
    color: #fff !important;
}

.navbar-nav .nav-link:hover {
    color: #ffd700 !important;
}

.navbar-nav .nav-link.active {
    color: #ffd700 !important;
    font-weight: 700 !important;
}

.navbar-nav .nav-link.active:hover {
    color: #fff !important;
}
</style>

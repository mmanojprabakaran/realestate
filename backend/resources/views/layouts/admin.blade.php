<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — {{ setting('site_name', config('app.name')) }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.8/css/dataTables.bootstrap5.min.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="{{ asset('css/sanveen.css') }}?v=2" rel="stylesheet">
    @stack('styles')
</head>
<body class="admin-body">
<div class="d-flex">
    <aside id="adminSidebar" class="admin-sidebar p-3 d-flex flex-column">
        <a href="{{ route('admin.dashboard') }}" class="text-white text-decoration-none mb-3 d-flex align-items-center gap-2 px-1">
            @if(setting('site_logo'))
                <img src="{{ asset('storage/'.setting('site_logo')) }}" alt="Logo" class="rounded-3 bg-white p-1" style="height:42px;width:auto;object-fit:contain">
            @else
                <i class="bi bi-houses-fill text-accent fs-4"></i>
            @endif
            <span class="lh-sm"><span class="fw-bold d-block">SANVEEN</span><small class="text-accent" style="font-size:.66rem;letter-spacing:.1em">ADMIN &amp; CRM</small></span>
        </a>
        @can('properties.create')
            <a href="{{ route('admin.properties.create') }}" class="btn btn-accent btn-sm w-100 mb-2"><i class="bi bi-plus-lg me-1"></i>Add Property</a>
        @endcan
        <nav class="nav flex-column gap-1 flex-grow-1">
            <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}">
                <i class="bi bi-speedometer2"></i>Dashboard
            </a>

            @can('properties.view')
                <div class="sidebar-heading">Properties</div>
                <a class="nav-link {{ request()->routeIs('admin.properties.*') && ! request()->routeIs('admin.properties.create') && ! request()->has('status') ? 'active' : '' }}" href="{{ route('admin.properties.index') }}">
                    <i class="bi bi-building"></i>Property Management
                </a>
                @can('properties.approve')
                    <a class="nav-link {{ request()->fullUrlIs('*status=PENDING_APPROVAL*') ? 'active' : '' }}" href="{{ Route::has('admin.properties.index') ? route('admin.properties.index', ['status' => 'PENDING_APPROVAL']) : '#' }}">
                        <i class="bi bi-check2-circle"></i>Pending Approvals
                    </a>
                @endcan
            @endcan

            @if(auth()->user()->hasAnyPermission('enquiries.view_all', 'enquiries.view_team', 'enquiries.view_assigned'))
                <div class="sidebar-heading">CRM & Sales</div>
                <a class="nav-link {{ request()->routeIs('admin.enquiries.*') ? 'active' : '' }}" href="{{ Route::has('admin.enquiries.index') ? route('admin.enquiries.index') : '#' }}">
                    <i class="bi bi-headset"></i>Enquiries & CRM
                </a>
                <a class="nav-link {{ request()->routeIs('admin.followups.*') ? 'active' : '' }}" href="{{ Route::has('admin.followups.index') ? route('admin.followups.index') : '#' }}">
                    <i class="bi bi-calendar-check"></i>Follow-ups
                </a>
                <a class="nav-link {{ request()->routeIs('admin.site-visits.*') ? 'active' : '' }}" href="{{ Route::has('admin.site-visits.index') ? route('admin.site-visits.index') : '#' }}">
                    <i class="bi bi-geo-alt"></i>Site Visits
                </a>
                @can('deals.view')
                    <a class="nav-link {{ request()->routeIs('admin.deals.*') ? 'active' : '' }}" href="{{ Route::has('admin.deals.index') ? route('admin.deals.index') : '#' }}">
                        <i class="bi bi-trophy"></i>Deals
                    </a>
                @endcan
            @endif

            @if(auth()->user()->hasAnyPermission('buyers.view', 'sellers.view', 'employees.view'))
                <div class="sidebar-heading">Users</div>
                @can('buyers.view')
                    <a class="nav-link {{ request()->routeIs('admin.buyers.*') ? 'active' : '' }}" href="{{ Route::has('admin.buyers.index') ? route('admin.buyers.index') : '#' }}">
                        <i class="bi bi-people"></i>Buyers
                    </a>
                @endcan
                @can('sellers.view')
                    <a class="nav-link {{ request()->routeIs('admin.sellers.*') ? 'active' : '' }}" href="{{ Route::has('admin.sellers.index') ? route('admin.sellers.index') : '#' }}">
                        <i class="bi bi-person-badge"></i>Sellers
                    </a>
                @endcan
                @can('employees.view')
                    <a class="nav-link {{ request()->routeIs('admin.employees.*') ? 'active' : '' }}" href="{{ Route::has('admin.employees.index') ? route('admin.employees.index') : '#' }}">
                        <i class="bi bi-person-workspace"></i>Employees
                    </a>
                @endcan
            @endif

            @if(auth()->user()->hasAnyPermission('reports.view', 'contact_messages.view'))
                <div class="sidebar-heading">Insights</div>
                @can('reports.view')
                    <a class="nav-link {{ request()->routeIs('admin.reports.*') ? 'active' : '' }}" href="{{ Route::has('admin.reports.index') ? route('admin.reports.index') : '#' }}">
                        <i class="bi bi-bar-chart-line"></i>Reports
                    </a>
                @endcan
                @can('contact_messages.view')
                    <a class="nav-link {{ request()->routeIs('admin.contacts.*') ? 'active' : '' }}" href="{{ Route::has('admin.contacts.index') ? route('admin.contacts.index') : '#' }}">
                        <i class="bi bi-envelope"></i>Contact Messages
                    </a>
                @endcan
            @endif

            <div class="sidebar-heading">Configuration</div>
            @can('masters.manage')
                <a class="nav-link {{ request()->routeIs('admin.masters.*') ? 'active' : '' }}" href="{{ route('admin.masters.index') }}">
                    <i class="bi bi-sliders"></i>Master Settings
                </a>
            @endcan
            @can('roles.manage')
                <a class="nav-link {{ request()->routeIs('admin.roles.*') ? 'active' : '' }}" href="{{ route('admin.roles.index') }}">
                    <i class="bi bi-shield-lock"></i>Roles & Permissions
                </a>
            @endcan
            @can('settings.manage')
                <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}">
                    <i class="bi bi-gear"></i>System Settings
                </a>
            @endcan
            @can('audit_logs.view')
                <a class="nav-link {{ request()->routeIs('admin.logs.audit') ? 'active' : '' }}" href="{{ route('admin.logs.audit') }}">
                    <i class="bi bi-journal-text"></i>Audit Logs
                </a>
                <a class="nav-link {{ request()->routeIs('admin.logs.logins') ? 'active' : '' }}" href="{{ route('admin.logs.logins') }}">
                    <i class="bi bi-clock-history"></i>Login History
                </a>
            @endcan
        </nav>
        <div class="pt-3 border-top border-secondary mt-3 small">
            <a href="{{ route('home') }}" target="_blank" class="text-decoration-none text-light"><i class="bi bi-box-arrow-up-right me-1"></i>View Public Website</a>
        </div>
    </aside>

    <div class="flex-grow-1 d-flex flex-column min-vh-100" style="min-width:0">
        <header class="admin-header px-3 px-lg-4 py-2 d-flex align-items-center justify-content-between sticky-top">
            <div class="d-flex align-items-center gap-2">
                <button class="btn btn-outline-secondary btn-sm d-lg-none" type="button" onclick="document.getElementById('adminSidebar').classList.toggle('show')">
                    <i class="bi bi-list"></i>
                </button>
                <h6 class="mb-0 fw-bold">@yield('heading', 'Dashboard')</h6>
            </div>
            <div class="d-flex align-items-center gap-3">
                @php($unread = auth()->user()->appNotifications()->unread()->count())
                <a href="{{ Route::has('admin.notifications.index') ? route('admin.notifications.index') : '#' }}" class="btn btn-light btn-sm position-relative">
                    <i class="bi bi-bell"></i>
                    @if($unread > 0)
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger">{{ $unread }}</span>
                    @endif
                </a>
                <div class="dropdown">
                    <button class="btn btn-light btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                        <i class="bi bi-person-circle me-1"></i>{{ auth()->user()->name }}
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('admin.profile') }}">My Profile</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button class="dropdown-item text-danger">Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-3 p-lg-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show">{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show">{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show">
                    <ul class="mb-0 ps-3">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.8/js/dataTables.bootstrap5.min.js"></script>
@stack('scripts')
</body>
</html>

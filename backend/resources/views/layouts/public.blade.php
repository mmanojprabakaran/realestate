<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @php($siteName = setting('site_name', config('app.name')))
    <title>@yield('title', 'Home') — {{ $siteName }}</title>
    <meta name="description" content="@yield('meta_description', setting('site_tagline', 'Buying, selling, lease and rental of land and buildings in Coimbatore.'))">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="{{ asset('css/sanveen.css') }}?v=5" rel="stylesheet">
    @if(setting('site_logo'))<link rel="icon" href="{{ asset('storage/'.setting('site_logo')) }}">@endif
    @stack('styles')
</head>
<body class="d-flex flex-column min-vh-100">
@php($socials = \App\Models\SocialMediaLink::active()->ordered()->get())

<div class="topbar d-none d-md-block">
    <div class="container d-flex justify-content-between align-items-center py-2">
        <div class="d-flex gap-4">
            @if(setting('contact_phone'))<a href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}"><i class="bi bi-telephone me-1"></i>{{ setting('contact_phone') }}</a>@endif
            @if(setting('contact_email'))<a href="mailto:{{ setting('contact_email') }}"><i class="bi bi-envelope me-1"></i>{{ setting('contact_email') }}</a>@endif
            @if(setting('office_hours'))<span class="d-none d-lg-inline"><i class="bi bi-clock me-1"></i>{{ setting('office_hours') }}</span>@endif
        </div>
        <div class="d-flex gap-3 align-items-center">
            <a href="{{ route('faq') }}">FAQ</a>
            <a href="{{ route('about') }}">About us</a>
            <a href="{{ route('contact.show') }}">Contact us</a>
            @foreach($socials as $s)
                <a href="{{ $s->url }}" target="_blank" rel="noopener" aria-label="{{ $s->platform }}"><i class="bi {{ $s->icon ?: 'bi-link-45deg' }}"></i></a>
            @endforeach
        </div>
    </div>
</div>

<header class="site-header sticky-top">
    <nav class="navbar navbar-expand-lg">
        <div class="container">
            <a class="navbar-brand d-flex align-items-center gap-2 me-lg-4" href="{{ route('home') }}">
                @if(setting('site_logo'))
                    <img src="{{ asset('storage/'.setting('site_logo')) }}" alt="{{ $siteName }}" class="brand-logo">
                @else
                    <i class="bi bi-houses-fill fs-3 text-accent"></i>
                @endif
                <span class="brand-name d-none d-sm-block">SANVEEN<small>Real-Estate &amp; Promoters</small></span>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Menu">
                <i class="bi bi-list fs-2"></i>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav mx-auto gap-lg-1">
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('home') ? 'active' : '' }}" href="{{ route('home') }}">Home</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('properties.*') && request('listing_type') === 'SALE' ? 'active' : '' }}" href="{{ route('properties.index', ['listing_type' => 'SALE']) }}">Buy</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('properties.*') && request('listing_type') === 'RENT' ? 'active' : '' }}" href="{{ route('properties.index', ['listing_type' => 'RENT']) }}">Rent</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('properties.*') && request('listing_type') === 'LEASE' ? 'active' : '' }}" href="{{ route('properties.index', ['listing_type' => 'LEASE']) }}">Lease</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('properties.*') && ! request('listing_type') ? 'active' : '' }}" href="{{ route('properties.index') }}">All Properties</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('about') ? 'active' : '' }}" href="{{ route('about') }}">About</a></li>
                    <li class="nav-item"><a class="nav-link {{ request()->routeIs('contact.*') ? 'active' : '' }}" href="{{ route('contact.show') }}">Contact</a></li>
                </ul>
                <div class="d-flex flex-wrap align-items-center gap-2 py-2 py-lg-0">
                    @auth
                        @if(auth()->user()->isStaff())
                            <a href="{{ route('admin.dashboard') }}" class="btn btn-brand btn-sm"><i class="bi bi-speedometer2 me-1"></i>Admin Panel</a>
                        @else
                            @if(auth()->user()->isSeller())
                                <a href="{{ route('seller.properties.create') }}" class="btn btn-ghost btn-sm"><i class="bi bi-plus-lg me-1"></i>Post a listing</a>
                            @endif
                            <div class="dropdown">
                                <button class="btn btn-brand btn-sm dropdown-toggle" data-bs-toggle="dropdown">
                                    <i class="bi bi-person-circle me-1"></i>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 14) }}
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow border-0 rounded-3">
                                    <li><a class="dropdown-item" href="{{ route('account.dashboard') }}"><i class="bi bi-grid me-2"></i>Dashboard</a></li>
                                    @if(auth()->user()->isSeller())
                                        <li><a class="dropdown-item" href="{{ route('seller.properties.index') }}"><i class="bi bi-buildings me-2"></i>My Properties</a></li>
                                    @else
                                        <li><a class="dropdown-item" href="{{ route('buyer.enquiries.index') }}"><i class="bi bi-chat-dots me-2"></i>My Enquiries</a></li>
                                        <li><a class="dropdown-item" href="{{ route('buyer.favorites.index') }}"><i class="bi bi-heart me-2"></i>Saved Properties</a></li>
                                    @endif
                                    <li><a class="dropdown-item" href="{{ route('account.profile') }}"><i class="bi bi-person me-2"></i>Profile</a></li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form method="POST" action="{{ route('logout') }}">@csrf<button class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i>Logout</button></form>
                                    </li>
                                </ul>
                            </div>
                        @endif
                        @if(auth()->user()->isStaff())
                            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-ghost btn-sm">Logout</button></form>
                        @endif
                    @else
                        <a href="{{ route('register.seller') }}" class="btn btn-ghost btn-sm"><i class="bi bi-plus-lg me-1"></i>Post a listing</a>
                        <a href="{{ route('login') }}" class="btn btn-brand btn-sm px-3">Sign in</a>
                    @endauth
                </div>
            </div>
        </div>
    </nav>
</header>

<main class="flex-grow-1">
    @if(session('success') || session('error') || $errors->any())
        <div class="container mt-3">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-check-circle me-2"></i>{{ session('success') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm"><i class="bi bi-exclamation-triangle me-2"></i>{{ session('error') }}<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
            @endif
            @if($errors->any())
                <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-2"></i>Please fix the following:</div>
                    <ul class="mb-0 ps-4 small">@foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        </div>
    @endif
    @yield('content')
</main>

<section class="footer-features py-5 mt-5">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-piggy-bank"></i></div>
                    <div><h6>Affordable</h6><p>Low budget sites and fair pricing — our team helps you find the right property for your budget.</p></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-headset"></i></div>
                    <div><h6>Personal Support</h6><p>From site visits to registration, we guide you through every step of buying, selling or renting.</p></div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-item">
                    <div class="feature-icon"><i class="bi bi-shield-check"></i></div>
                    <div><h6>Verified Listings</h6><p>Every property is reviewed by our team before it is published. Seller details stay private.</p></div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="site-footer pt-5">
    <div class="container">
        <div class="row g-4 pb-4">
            <div class="col-lg-4">
                <div class="d-flex align-items-center gap-2 mb-3">
                    @if(setting('site_logo'))
                        <img src="{{ asset('storage/'.setting('site_logo')) }}" alt="{{ $siteName }}" style="height:48px" class="bg-white rounded-3 p-1">
                    @endif
                    <div class="text-white fw-bold lh-sm">SANVEEN<br><small class="text-accent fw-semibold" style="font-size:.7rem;letter-spacing:.1em">REAL-ESTATE &amp; PROMOTERS</small></div>
                </div>
                <p class="mb-3">{{ setting('site_tagline') }}</p>
                @if($socials->isNotEmpty())
                    <div class="social d-flex gap-2">
                        @foreach($socials as $s)
                            <a href="{{ $s->url }}" target="_blank" rel="noopener" aria-label="{{ $s->platform }}"><i class="bi {{ $s->icon ?: 'bi-link-45deg' }}"></i></a>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <h6>Company</h6>
                <ul class="list-unstyled f-links mb-0">
                    <li><a href="{{ route('home') }}">Home</a></li>
                    <li><a href="{{ route('about') }}">About Us</a></li>
                    <li><a href="{{ route('contact.show') }}">Contact</a></li>
                    <li><a href="{{ route('faq') }}">FAQ</a></li>
                </ul>
            </div>
            <div class="col-6 col-md-4 col-lg-2">
                <h6>Services</h6>
                <ul class="list-unstyled f-links mb-0">
                    <li><a href="{{ route('properties.index', ['listing_type' => 'SALE']) }}">Want to Buy</a></li>
                    <li><a href="{{ route('properties.index', ['listing_type' => 'RENT']) }}">Want to Rent</a></li>
                    <li><a href="{{ route('properties.index', ['listing_type' => 'LEASE']) }}">Lease</a></li>
                    <li><a href="{{ route('register.seller') }}">Sell Your Property</a></li>
                </ul>
            </div>
            <div class="col-md-4 col-lg-4">
                <h6>Get in touch</h6>
                <ul class="list-unstyled f-links mb-0">
                    @if(setting('contact_address'))<li class="d-flex gap-2"><i class="bi bi-geo-alt text-accent"></i><span>{{ setting('contact_address') }}</span></li>@endif
                    @if(setting('contact_phone'))<li class="d-flex gap-2"><i class="bi bi-telephone text-accent"></i><a href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></li>@endif
                    @if(setting('contact_email'))<li class="d-flex gap-2"><i class="bi bi-envelope text-accent"></i><a href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></li>@endif
                </ul>
            </div>
        </div>
        <div class="f-bottom d-flex flex-wrap justify-content-between gap-2 py-3">
            <span>&copy; {{ date('Y') }} {{ $siteName }}. All rights reserved.</span>
            <span class="d-flex gap-3">
                <a href="{{ route('page.show', 'privacy-policy') }}">Privacy Policy</a>
                <a href="{{ route('page.show', 'terms-and-conditions') }}">Terms &amp; Conditions</a>
                <a href="{{ route('admin.login') }}">Staff Login</a>
            </span>
        </div>
    </div>
</footer>

@php($wa = preg_replace('/\D+/', '', (string) setting('contact_whatsapp', setting('contact_phone'))))
@if($wa)
    <a href="https://wa.me/{{ strlen($wa) === 10 ? '91'.$wa : $wa }}" class="whatsapp-fab" target="_blank" rel="noopener" aria-label="WhatsApp"><i class="bi bi-whatsapp"></i></a>
@endif

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>

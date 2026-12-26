@extends('layouts.public')
@section('title', 'About Us')
@section('meta_description', setting('company_description', setting('site_tagline')))
@section('content')
@php
    $logo = setting('site_logo') ? asset('storage/'.setting('site_logo')) : asset('images/demo/house-4.jpg');
    $founderPhoto = setting('founder_photo') ? asset('storage/'.setting('founder_photo')) : asset('images/founder.jpg');
    $founderName = setting('founder_name', 'K. Sivaprakash');
    $founderTitle = setting('founder_title', 'Founder, SANVEEN Real-Estate & Promoters');
@endphp

<section class="page-hero about-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / About us</div>
        <div class="row align-items-end g-3">
            <div class="col-lg-8">
                <h1>About {{ setting('site_name', config('app.name')) }}</h1>
                <p class="about-hero-lead mb-0">{{ setting('site_tagline', '15+ years of trusted land and building service in Coimbatore.') }}</p>
            </div>
            <div class="col-lg-4 text-lg-end">
                <span class="about-hero-badge"><i class="bi bi-award"></i> 15+ years in Coimbatore</span>
            </div>
        </div>
    </div>
</section>

<section class="section about-identity-section">
    <div class="container">
        <div class="row g-4 align-items-stretch">
            <div class="col-md-6">
                <div class="about-brand">
                    <img src="{{ $logo }}" alt="{{ setting('site_name', 'SANVEEN Real-Estate & Promoters') }} logo">
                    <div class="about-brand-name">SANVEEN</div>
                    <div class="about-brand-sub">Real-Estate &amp; Promoters</div>
                    <p class="about-brand-copy mb-0">Buying, selling, lease and rental of land, plots, houses and commercial buildings in Coimbatore.</p>
                    <div class="about-brand-meta">
                        <span><i class="bi bi-geo-alt"></i> Coimbatore</span>
                        <span><i class="bi bi-clock-history"></i> 15+ years</span>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <figure class="about-founder mb-0">
                    <img src="{{ $founderPhoto }}" alt="{{ $founderName }}, Founder">
                    <figcaption>
                        <div class="about-founder-kicker">Founder</div>
                        <div class="about-founder-name">{{ $founderName }}</div>
                        <div class="about-founder-title">{{ $founderTitle }}</div>
                    </figcaption>
                </figure>
            </div>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="row g-4 g-lg-5 align-items-start">
            <div class="col-lg-6">
                <div class="section-kicker">Who we are</div>
                <h2 class="section-title mb-3">A local team for land and buildings</h2>
                <p class="text-secondary about-story">{{ setting('company_description') }}</p>
                <div class="d-flex flex-wrap gap-2 mt-4">
                    <a href="{{ route('properties.index') }}" class="btn btn-brand">View properties</a>
                    <a href="{{ route('contact.show') }}" class="btn btn-ghost">Talk to our team</a>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="row g-3">
                    @foreach([
                        ['bi-house-check', 'Buying', 'Shortlisted land, plots, houses and commercial buildings that match your budget and location.'],
                        ['bi-cash-coin', 'Selling', 'We present your property to genuine buyers. Seller contact details stay private.'],
                        ['bi-file-earmark-text', 'Lease', 'Long-term lease of land, shops, offices and other buildings with clear terms.'],
                        ['bi-key', 'Rental', 'Houses, apartments, shops and offices for rent, with support through the visit and agreement.'],
                    ] as [$icon, $title, $text])
                        <div class="col-sm-6">
                            <div class="about-service h-100">
                                <div class="feature-icon mb-3"><i class="bi {{ $icon }}"></i></div>
                                <h3>{{ $title }}</h3>
                                <p class="mb-0">{{ $text }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

<section class="about-trust">
    <div class="container">
        <div class="row g-4 text-center text-md-start">
            <div class="col-md-3">
                <div class="about-trust-num">15+</div>
                <div class="about-trust-lbl">Years of local experience</div>
            </div>
            <div class="col-md-3">
                <div class="about-trust-num">4</div>
                <div class="about-trust-lbl">Services: buy, sell, lease, rent</div>
            </div>
            <div class="col-md-3">
                <div class="about-trust-num">All</div>
                <div class="about-trust-lbl">Kinds of land and buildings</div>
            </div>
            <div class="col-md-3">
                <div class="about-trust-num">Private</div>
                <div class="about-trust-lbl">Seller details stay confidential</div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="section-kicker">What we handle</div>
                <h2 class="section-title">Land, homes and commercial property</h2>
            </div>
        </div>
        <div class="row g-3">
            @foreach([
                ['images/demo/land-1.jpg', 'Land & plots', 'Residential sites, farm land and approved plots.'],
                ['images/demo/house-1.jpg', 'Houses & villas', 'Independent houses for sale, rent and lease.'],
                ['images/demo/apartment-1.jpg', 'Apartments', 'Flats for families, buyers and tenants.'],
                ['images/demo/office-1.jpg', 'Commercial', 'Shops, offices, showrooms and warehouses.'],
            ] as [$img, $title, $text])
                <div class="col-6 col-lg-3">
                    <div class="about-type">
                        <img src="{{ asset($img) }}" alt="{{ $title }}" loading="lazy">
                        <div class="about-type-body">
                            <h3>{{ $title }}</h3>
                            <p class="mb-0">{{ $text }}</p>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>

<section class="section bg-white border-top border-bottom">
    <div class="container">
        <div class="row g-4">
            <div class="col-md-6">
                <div class="about-purpose h-100">
                    <div class="feature-icon mb-3"><i class="bi bi-bullseye"></i></div>
                    <h2>Our mission</h2>
                    <p class="mb-0">{{ setting('company_mission') }}</p>
                </div>
            </div>
            <div class="col-md-6">
                <div class="about-purpose h-100">
                    <div class="feature-icon mb-3"><i class="bi bi-eye"></i></div>
                    <h2>Our vision</h2>
                    <p class="mb-0">{{ setting('company_vision') }}</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="about-visit">
            <div class="row g-4 align-items-center">
                <div class="col-lg-7">
                    <div class="section-kicker">Visit us</div>
                    <h2 class="section-title mb-3">Meet {{ $founderName }} and the team</h2>
                    <p class="text-secondary mb-4">Write to us for a site visit, a valuation conversation, or help listing your property.</p>
                    <ul class="list-unstyled d-grid gap-3 mb-4">
                        @if(setting('contact_address'))
                            <li class="d-flex gap-3">
                                <div class="feature-icon about-visit-icon"><i class="bi bi-geo-alt"></i></div>
                                <div><div class="small text-muted">Office</div><div class="fw-semibold">{{ setting('contact_address') }}</div></div>
                            </li>
                        @endif
                        @if(setting('contact_phone'))
                            <li class="d-flex gap-3">
                                <div class="feature-icon about-visit-icon"><i class="bi bi-telephone"></i></div>
                                <div><div class="small text-muted">Phone</div><a class="fw-semibold text-decoration-none" href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}">{{ setting('contact_phone') }}</a></div>
                            </li>
                        @endif
                        @if(setting('contact_email'))
                            <li class="d-flex gap-3">
                                <div class="feature-icon about-visit-icon"><i class="bi bi-envelope"></i></div>
                                <div><div class="small text-muted">Email</div><a class="fw-semibold text-decoration-none" href="mailto:{{ setting('contact_email') }}">{{ setting('contact_email') }}</a></div>
                            </li>
                        @endif
                        @if(setting('office_hours'))
                            <li class="d-flex gap-3">
                                <div class="feature-icon about-visit-icon"><i class="bi bi-clock"></i></div>
                                <div><div class="small text-muted">Office hours</div><div class="fw-semibold">{{ setting('office_hours') }}</div></div>
                            </li>
                        @endif
                    </ul>
                    <a href="{{ route('contact.show') }}" class="btn btn-brand btn-lg">Send us a message</a>
                </div>
                <div class="col-lg-5">
                    <div class="about-visit-photo">
                        <img src="{{ $founderPhoto }}" alt="{{ $founderName }}">
                        <div>
                            <div class="fw-bold">{{ $founderName }}</div>
                            <div class="small">{{ $founderTitle }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

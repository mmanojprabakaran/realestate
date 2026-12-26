@extends('layouts.public')
@section('title', 'Home')
@php
    $heroImage = setting('hero_image') ? asset('storage/'.setting('hero_image')) : asset('images/demo/hero.jpg');
    $categoryImages = [
        'residential' => 'house-1.jpg', 'commercial' => 'office-1.jpg',
        'agricultural' => 'land-1.jpg', 'industrial' => 'warehouse-1.jpg',
    ];
@endphp
@section('content')
<section class="hero" style="background-image:url('{{ $heroImage }}')">
    <div class="container py-5">
        <div class="row py-lg-5">
            <div class="col-lg-8 col-xl-7">
                <span class="eyebrow mb-3"><i class="bi bi-award"></i>15+ years of trusted real estate service</span>
                <h1 class="display-4 mt-3 mb-3">{{ setting('hero_title', 'Find land & homes you can trust in Coimbatore') }}</h1>
                <p class="lead mb-4" style="color:#dbe3ee;max-width:600px">{{ setting('hero_subtitle', 'Buying, selling, lease and rental — all kinds of land and buildings.') }}</p>
            </div>
        </div>

        <form method="GET" action="{{ route('properties.index') }}" class="search-panel p-3 p-lg-4 mb-lg-2">
            <div class="search-tabs mb-3">
                <input type="radio" name="listing_type" id="lt_sale" value="SALE" checked><label for="lt_sale">Buy</label>
                <input type="radio" name="listing_type" id="lt_rent" value="RENT"><label for="lt_rent">Rent</label>
                <input type="radio" name="listing_type" id="lt_lease" value="LEASE"><label for="lt_lease">Lease</label>
            </div>
            <div class="row g-2 g-lg-3 align-items-end">
                <div class="col-md-4">
                    <label class="form-label">Location or keyword</label>
                    <div class="input-icon"><i class="bi bi-geo-alt"></i><input type="text" name="q" class="form-control" placeholder="e.g. Periyanaickenpalayam, RE-1001"></div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Property category</label>
                    <div class="input-icon"><i class="bi bi-buildings"></i>
                        <select name="category_id" class="form-select">
                            <option value="">All categories</option>
                            @foreach($categories as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Max budget</label>
                    <div class="input-icon"><i class="bi bi-currency-rupee"></i>
                        <select name="max_price" class="form-select">
                            <option value="">Any budget</option>
                            @foreach([1000000 => '₹10 Lakh', 2500000 => '₹25 Lakh', 5000000 => '₹50 Lakh', 10000000 => '₹1 Crore', 25000000 => '₹2.5 Crore'] as $v => $l)
                                <option value="{{ $v }}">Up to {{ $l }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-2 d-grid">
                    <button class="btn btn-brand btn-lg"><i class="bi bi-search me-1"></i>Search</button>
                </div>
            </div>
        </form>

        <div class="hero-stats d-flex flex-wrap gap-4 gap-lg-5 mt-4 pt-2">
            <div><div class="num">15+</div><div class="lbl">Years of experience</div></div>
            <div><div class="num">{{ number_format($stats['listings']) }}</div><div class="lbl">Verified listings</div></div>
            <div><div class="num">{{ number_format($stats['cities']) }}</div><div class="lbl">Localities covered</div></div>
            @if($stats['deals'] > 0)<div><div class="num">{{ number_format($stats['deals']) }}</div><div class="lbl">Deals closed</div></div>@endif
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="section-kicker">Explore</div>
                <h2 class="section-title">Browse by property category</h2>
            </div>
            <a href="{{ route('properties.index') }}" class="btn btn-ghost">View all properties <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-3 g-lg-4">
            @foreach($categories as $c)
                <div class="col-6 col-lg-3">
                    <a href="{{ route('properties.index', ['category_id' => $c->id]) }}" class="cat-tile">
                        <img src="{{ asset('images/demo/'.($categoryImages[$c->slug] ?? 'house-2.jpg')) }}" alt="{{ $c->name }}" loading="lazy">
                        <div class="cat-info">
                            <h5><i class="bi {{ $c->icon ?: 'bi-building' }} me-1"></i>{{ $c->name }}</h5>
                            <span>{{ $c->listed_count }} {{ \Illuminate\Support\Str::plural('property', $c->listed_count) }}</span>
                        </div>
                    </a>
                </div>
            @endforeach
        </div>
    </div>
</section>

@if($featured->isNotEmpty())
<section class="section bg-white border-top border-bottom">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="section-kicker">Handpicked</div>
                <h2 class="section-title">Featured properties</h2>
                <p class="section-lead">Selected by our team for location, value and clear documentation.</p>
            </div>
        </div>
        <div class="row g-4">
            @foreach($featured as $p)
                <div class="col-md-6 col-lg-4">@include('public.properties._card', ['property' => $p])</div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section">
    <div class="container">
        <div class="highlight-band">
            <div class="row g-0 align-items-stretch">
                <div class="col-lg-6">
                    <img src="{{ asset('images/demo/land-2.jpg') }}" alt="Low budget sites near GKD School">
                </div>
                <div class="col-lg-6 p-4 p-lg-5 d-flex flex-column justify-content-center">
                    <div class="section-kicker">Now available</div>
                    <h2 class="fw-800 ls-tight mb-3">Low budget sites near GKD School, Periyanaickenpalayam</h2>
                    <p class="mb-4" style="color:#cbd5e1">Affordable residential plots in a fast-growing neighbourhood of Coimbatore — close to schools, transport and daily needs. Talk to us for site visits and the latest prices.</p>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="{{ route('properties.index', ['q' => 'Periyanaickenpalayam']) }}" class="btn btn-accent btn-lg">View sites</a>
                        @if(setting('contact_phone'))
                            <a href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}" class="btn btn-lg btn-outline-light"><i class="bi bi-telephone me-1"></i>Call {{ setting('contact_phone') }}</a>
                        @else
                            <a href="{{ route('contact.show') }}" class="btn btn-lg btn-outline-light">Contact us</a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section pt-0">
    <div class="container">
        <div class="section-head">
            <div>
                <div class="section-kicker">Fresh on the market</div>
                <h2 class="section-title">Latest verified properties</h2>
            </div>
            <a href="{{ route('properties.index') }}" class="btn btn-ghost">Explore all <i class="bi bi-arrow-right ms-1"></i></a>
        </div>
        <div class="row g-4">
            @forelse($latest as $p)
                <div class="col-md-6 col-lg-3">@include('public.properties._card', ['property' => $p])</div>
            @empty
                <div class="col-12">
                    <div class="s-card s-card-body text-center py-5">
                        <i class="bi bi-house-add fs-1 text-accent"></i>
                        <h5 class="fw-bold mt-2">New verified properties are coming soon</h5>
                        <p class="text-muted">Own land or a building? List it with us today.</p>
                        <a href="{{ route('register.seller') }}" class="btn btn-brand">Post a listing</a>
                    </div>
                </div>
            @endforelse
        </div>
    </div>
</section>

<section class="section bg-white border-top border-bottom">
    <div class="container">
        <div class="row g-4 align-items-stretch mb-4">
            <div class="col-md-6">
                <div class="brand-panel h-100">
                    <img src="{{ setting('site_logo') ? asset('storage/'.setting('site_logo')) : asset('images/demo/house-4.jpg') }}" alt="{{ setting('site_name', 'SANVEEN') }} logo">
                </div>
            </div>
            <div class="col-md-6">
                <div class="position-relative">
                    <img src="{{ setting('founder_photo') ? asset('storage/'.setting('founder_photo')) : asset('images/founder.jpg') }}" alt="{{ setting('founder_name', 'K. Sivaprakash') }}, Founder" class="w-100 rounded-4 founder-photo">
                    <div class="position-absolute bottom-0 start-0 m-3 bg-white rounded-4 shadow px-3 py-2">
                        <div class="fw-bold">{{ setting('founder_name', 'K. Sivaprakash') }}</div>
                        <div class="small text-muted">{{ setting('founder_title', 'Founder') }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="row g-5 align-items-center">
            <div class="col-lg-5">
                <div class="section-kicker">Why SANVEEN</div>
                <h2 class="section-title mb-3">All kinds of land &amp; buildings — one trusted partner</h2>
                <p class="text-muted mb-4">For over 15 years, {{ setting('founder_name', 'K. Sivaprakash') }} and the SANVEEN team have helped families and investors across Coimbatore buy, sell, lease and rent property with confidence.</p>
                <a href="{{ route('about') }}" class="btn btn-brand">More about us</a>
            </div>
            <div class="col-lg-7">
                <div class="row g-3">
                    @foreach([
                        ['bi-house-check', 'Buying', 'Shortlisted, verified properties that match your budget and location.'],
                        ['bi-cash-coin', 'Selling', 'Reach genuine buyers while your contact details stay private.'],
                        ['bi-key', 'Rental', 'Houses, shops and offices for rent with clear terms.'],
                        ['bi-file-earmark-text', 'Lease', 'Long-term lease of land and commercial buildings.'],
                    ] as [$icon, $title, $text])
                        <div class="col-sm-6">
                            <div class="s-card s-card-body h-100">
                                <div class="feature-icon mb-3"><i class="bi {{ $icon }}"></i></div>
                                <h6 class="fw-bold mb-1">{{ $title }}</h6>
                                <p class="text-muted small mb-0">{{ $text }}</p>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>

@if($popularLocations->isNotEmpty())
<section class="section-sm">
    <div class="container">
        <div class="section-kicker">Popular locations</div>
        <h2 class="section-title mb-4">Search around Coimbatore</h2>
        <div class="d-flex flex-wrap gap-2">
            @foreach($popularLocations as $loc)
                <a href="{{ route('properties.index', ['city' => $loc->name]) }}" class="chip"><i class="bi bi-geo-alt text-accent"></i>{{ $loc->name }}</a>
            @endforeach
        </div>
    </div>
</section>
@endif

@if($testimonials->isNotEmpty())
<section class="section">
    <div class="container">
        <div class="text-center mb-5">
            <div class="section-kicker">Testimonials</div>
            <h2 class="section-title">What our customers say</h2>
        </div>
        <div class="row g-4">
            @foreach($testimonials as $t)
                <div class="col-md-4">
                    <div class="t-card">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <span class="quote">&ldquo;</span>
                            <span class="text-accent small">@for($i = 0; $i < $t->rating; $i++)<i class="bi bi-star-fill"></i>@endfor</span>
                        </div>
                        <p class="mb-4">{{ $t->message }}</p>
                        <div class="d-flex align-items-center gap-2">
                            <div class="avatar">{{ mb_substr($t->customer_name, 0, 1) }}</div>
                            <div>
                                <div class="fw-bold small">{{ $t->customer_name }}</div>
                                <div class="text-muted small-xs">{{ trim($t->designation.' '.$t->location) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</section>
@endif

<section class="section pt-0">
    <div class="container">
        <div class="cta p-4 p-lg-5">
            <div class="row align-items-center g-3">
                <div class="col-lg-8">
                    <h3 class="fw-800 ls-tight mb-1">Have land or a building to sell, rent or lease?</h3>
                    <p class="mb-0">Post your property for free. Our team verifies it and connects you with genuine buyers.</p>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <a href="{{ auth()->check() && auth()->user()->isSeller() ? route('seller.properties.create') : route('register.seller') }}" class="btn btn-brand btn-lg">Post a listing <i class="bi bi-arrow-right ms-1"></i></a>
                </div>
            </div>
        </div>
    </div>
</section>
@endsection

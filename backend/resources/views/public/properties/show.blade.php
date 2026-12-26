@extends('layouts.public')
@section('title', $property->title)
@section('meta_description', \Illuminate\Support\Str::limit(strip_tags((string) $property->description), 150))
@php
    $images = $property->orderedImages();
    $opt = fn (string $group, $code) => $code ? (\App\Models\MasterOption::optionsFor($group)[$code] ?? $code) : null;
    $isRental = in_array($property->listing_type, ['RENT', 'LEASE'], true) && $property->monthly_rent;
    $num = fn ($v) => rtrim(rtrim(number_format((float) $v, 2), '0'), '.');
    $facts = array_filter([
        ['bi-tag', 'Listing', ['SALE' => 'For Sale', 'RENT' => 'For Rent', 'LEASE' => 'For Lease'][$property->listing_type] ?? $property->listing_type],
        ['bi-house-door', 'Property type', $property->type?->name],
        ['bi-bounding-box', 'Land area', $property->land_area ? $num($property->land_area).' '.$opt('area_unit', $property->land_area_unit) : null],
        ['bi-aspect-ratio', 'Built-up area', $property->built_up_area ? $num($property->built_up_area).' sq.ft' : null],
        ['bi-door-closed', 'Bedrooms', $property->bedrooms ?: null],
        ['bi-droplet', 'Bathrooms', $property->bathrooms ?: null],
        ['bi-car-front', 'Parking', $property->parking ?: null],
        ['bi-compass', 'Facing', $opt('facing', $property->facing)],
        ['bi-signpost-split', 'Road width', $property->road_width ? $num($property->road_width).' '.strtolower($opt('road_width_unit', $property->road_width_unit) ?? 'ft') : null],
        ['bi-lamp', 'Furnishing', $opt('furnishing', $property->furnishing_status)],
        ['bi-cone-striped', 'Construction', $opt('construction_status', $property->construction_status)],
        ['bi-hourglass-split', 'Property age', $property->built_up_area && $property->property_age !== null ? ($property->property_age ? $property->property_age.' yrs' : 'New') : null],
        ['bi-arrows-angle-expand', 'Plot size', $property->plot_length && $property->plot_width ? $num($property->plot_length).' × '.$num($property->plot_width).' ft' : null],
    ], fn ($f) => filled($f[2]));
    $approvals = array_filter(['DTCP' => $property->dtcp_approval, 'CMDA' => $property->cmda_approval, 'RERA' => $property->rera_approval], fn ($v) => $v === 'YES');
    $utilities = array_filter([
        'Corner plot' => $property->is_corner_plot, 'Patta available' => $property->patta_available,
        'Water' => $property->water_available, 'Electricity' => $property->electricity_available,
        'Drainage' => $property->drainage_available, 'Lift' => $property->has_lift,
    ]);
@endphp
@section('content')
<div class="container py-4 py-lg-5">
    <div class="small text-muted mb-3">
        <a href="{{ route('home') }}" class="text-decoration-none">Home</a> /
        <a href="{{ route('properties.index') }}" class="text-decoration-none">Properties</a> /
        <span>{{ $property->property_code }}</span>
    </div>

    <div class="d-flex flex-wrap justify-content-between align-items-end gap-3 mb-4">
        <div>
            <div class="d-flex flex-wrap gap-2 mb-2">
                <span class="badge rounded-pill bg-brand px-3 py-2">{{ ['SALE' => 'For Sale', 'RENT' => 'For Rent', 'LEASE' => 'For Lease'][$property->listing_type] ?? $property->listing_type }}</span>
                <span class="badge rounded-pill bg-accent-soft text-dark px-3 py-2">{{ $property->category?->name }}</span>
                @if($property->is_featured)<span class="badge rounded-pill text-bg-warning px-3 py-2"><i class="bi bi-star-fill me-1"></i>Featured</span>@endif
                <span class="badge rounded-pill bg-light text-muted border px-3 py-2">{{ $property->property_code }}</span>
            </div>
            <h1 class="fw-800 ls-tight mb-1" style="font-size:clamp(1.5rem,3vw,2.2rem)">{{ $property->title }}</h1>
            <div class="text-muted"><i class="bi bi-geo-alt text-accent me-1"></i>{{ $property->displayLocation() }}</div>
        </div>
        <div class="text-lg-end">
            <div class="text-muted small">{{ $isRental ? 'Monthly rent' : 'Expected price' }}</div>
            <div class="fw-800 text-brand" style="font-size:2rem;line-height:1.1">{{ money($property->displayPrice()) }}</div>
            <div class="small text-muted">
                @if($property->is_negotiable)<i class="bi bi-check2-circle text-success me-1"></i>Negotiable @endif
                @if($isRental && $property->advance_amount) · Advance {{ short_money($property->advance_amount) }} @endif
            </div>
        </div>
    </div>

    @if($images->isNotEmpty())
        <div class="gallery count-{{ min($images->count(), 5) }} mb-4">
            @foreach($images->take(5) as $i => $img)
                <a href="#" data-bs-toggle="modal" data-bs-target="#galleryModal" data-slide="{{ $i }}">
                    <img src="{{ $img->url() }}" alt="{{ $property->title }} photo {{ $i + 1 }}" loading="{{ $i === 0 ? 'eager' : 'lazy' }}">
                    @if($i === 4 && $images->count() > 5)<span class="more">+{{ $images->count() - 5 }} photos</span>@endif
                </a>
            @endforeach
        </div>
    @else
        <img src="{{ $property->mainImageUrl() }}" class="w-100 rounded-4 mb-4" style="max-height:440px;object-fit:cover" alt="{{ $property->title }}">
    @endif

    @php
        $sectionGroups = $images->filter(fn ($img) => $img->kind !== 'MAIN' && $img->section)->groupBy('section');
        $slideIndex = $images->values()->mapWithKeys(fn ($img, $i) => [$img->id => $i]);
    @endphp
    @if($sectionGroups->isNotEmpty())
        <div class="s-card s-card-body mb-4">
            <h5 class="fw-bold mb-3">Photos by section</h5>
            @foreach(\App\Models\PropertyImage::SECTIONS as $code => $label)
                @continue(! $sectionGroups->has($code))
                <div class="mb-3">
                    <div class="fw-semibold mb-2">{{ $label }} <span class="text-muted fw-normal">({{ $sectionGroups[$code]->count() }})</span></div>
                    <div class="section-photos">
                        @foreach($sectionGroups[$code] as $img)
                            <a href="#" data-bs-toggle="modal" data-bs-target="#galleryModal" data-slide="{{ $slideIndex[$img->id] }}">
                                <img src="{{ $img->url() }}" alt="{{ $property->title }} — {{ $label }}" loading="lazy">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="s-card s-card-body mb-4">
                <h5 class="fw-bold mb-3">Key details</h5>
                <div class="row g-3">
                    @foreach($facts as [$icon, $label, $value])
                        <div class="col-6 col-md-4">
                            <div class="fact"><div class="lbl"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</div><div class="val">{{ $value }}</div></div>
                        </div>
                    @endforeach
                </div>
                @if($approvals || $utilities)
                    <div class="d-flex flex-wrap gap-2 mt-4">
                        @foreach($approvals as $k => $v)<span class="amenity"><i class="bi bi-patch-check-fill"></i>{{ $k }} approved</span>@endforeach
                        @foreach($utilities as $k => $v)<span class="amenity"><i class="bi bi-check2"></i>{{ $k }}</span>@endforeach
                    </div>
                @endif
            </div>

            @if($property->description)
                <div class="s-card s-card-body mb-4">
                    <h5 class="fw-bold mb-3">About this property</h5>
                    <p class="mb-0 text-secondary" style="white-space:pre-line;line-height:1.75">{{ $property->description }}</p>
                </div>
            @endif

            @if($property->amenities->isNotEmpty())
                <div class="s-card s-card-body mb-4">
                    <h5 class="fw-bold mb-3">Amenities &amp; nearby</h5>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($property->amenities as $a)
                            <span class="amenity"><i class="bi {{ $a->icon ?: 'bi-check2' }}"></i>{{ $a->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($property->location?->latitude && $property->location?->longitude)
                <div class="s-card s-card-body mb-4">
                    <h5 class="fw-bold mb-3">Location</h5>
                    <iframe width="100%" height="320" class="rounded-3 border-0" loading="lazy"
                            src="https://maps.google.com/maps?q={{ $property->location->latitude }},{{ $property->location->longitude }}&z=15&output=embed"></iframe>
                </div>
            @endif
        </div>

        <div class="col-lg-4">
            <div class="enquiry-card">
                <div class="s-card s-card-body">
                    <h5 class="fw-bold mb-1">Interested in this property?</h5>
                    <p class="text-muted small mb-3">Send an enquiry and our sales team will call you to arrange details and a site visit.</p>
                    @auth
                        @if(auth()->user()->isBuyer())
                            <form method="POST" action="{{ route('buyer.enquiries.store', $property) }}">
                                @csrf
                                <div class="mb-2">
                                    <label class="form-label">I want to</label>
                                    <select name="enquiry_type" class="form-select" required>
                                        <option value="PURCHASE" @selected($property->listing_type === 'SALE')>Buy</option>
                                        <option value="RENT" @selected($property->listing_type === 'RENT')>Rent</option>
                                        <option value="LEASE" @selected($property->listing_type === 'LEASE')>Lease</option>
                                    </select>
                                </div>
                                <div class="mb-2"><label class="form-label">Your budget (₹)</label><input type="number" name="budget" class="form-control" value="{{ (int) $property->displayPrice() }}"></div>
                                <div class="row g-2 mb-2">
                                    <div class="col-6">
                                        <label class="form-label">Best time</label>
                                        <select name="preferred_contact_time" class="form-select">
                                            @foreach($contactTimes as $k => $v)<option value="{{ $k }}">{{ \Illuminate\Support\Str::before($v, ' (') }}</option>@endforeach
                                        </select>
                                    </div>
                                    <div class="col-6"><label class="form-label">Preferred date</label><input type="date" name="preferred_contact_date" class="form-control" min="{{ now()->toDateString() }}"></div>
                                </div>
                                <div class="mb-3"><label class="form-label">Message</label><textarea name="message" rows="3" class="form-control" placeholder="Hi, I'm interested in this property…"></textarea></div>
                                <button class="btn btn-brand w-100 btn-lg">Send enquiry</button>
                            </form>
                            <form method="POST" action="{{ route('buyer.favorites.toggle', $property) }}" class="mt-2">
                                @csrf
                                <button class="btn btn-ghost w-100"><i class="bi bi-heart{{ $isFavorite ? '-fill text-danger' : '' }} me-1"></i>{{ $isFavorite ? 'Saved to favourites' : 'Save property' }}</button>
                            </form>
                        @else
                            <div class="alert alert-info small mb-0">Please sign in with a <strong>buyer</strong> account to send an enquiry.</div>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="btn btn-brand w-100 btn-lg mb-2">Sign in to enquire</a>
                        <a href="{{ route('register.buyer') }}" class="btn btn-ghost w-100">New here? Create a free buyer account</a>
                    @endauth
                    <hr class="my-4">
                    <div class="d-flex align-items-center gap-3">
                        @if(setting('site_logo'))<img src="{{ asset('storage/'.setting('site_logo')) }}" alt="" style="width:52px;height:52px;object-fit:contain" class="rounded-3 border p-1">@endif
                        <div class="small">
                            <div class="fw-bold">{{ setting('site_name') }}</div>
                            <div class="text-muted">Listing ID {{ $property->property_code }}</div>
                            @if(setting('contact_phone'))<a href="tel:{{ preg_replace('/\s+/', '', setting('contact_phone')) }}" class="text-decoration-none fw-semibold"><i class="bi bi-telephone me-1"></i>{{ setting('contact_phone') }}</a>@endif
                        </div>
                    </div>
                </div>
                <div class="small text-muted mt-3 px-1"><i class="bi bi-shield-lock me-1"></i>Verified by SANVEEN. Owner details are shared only through our team.</div>
            </div>
        </div>
    </div>

    @if($similar->isNotEmpty())
        <div class="mt-5">
            <h4 class="fw-800 ls-tight mb-4">Similar properties</h4>
            <div class="row g-4">
                @foreach($similar as $s)<div class="col-md-6 col-lg-3">@include('public.properties._card', ['property' => $s])</div>@endforeach
            </div>
        </div>
    @endif
</div>

@if($images->isNotEmpty())
<div class="modal fade" id="galleryModal" tabindex="-1">
    <div class="modal-dialog modal-xl modal-dialog-centered">
        <div class="modal-content bg-dark border-0 rounded-4 overflow-hidden">
            <div id="galleryCarousel" class="carousel slide">
                <div class="carousel-inner">
                    @foreach($images as $i => $img)
                        <div class="carousel-item {{ $i === 0 ? 'active' : '' }}">
                            <img src="{{ $img->url() }}" class="d-block w-100" style="max-height:80vh;object-fit:contain" alt="Photo {{ $i + 1 }}">
                            <div class="text-white text-center small py-2">{{ $img->sectionLabel() }}</div>
                        </div>
                    @endforeach
                </div>
                <button class="carousel-control-prev" type="button" data-bs-target="#galleryCarousel" data-bs-slide="prev"><span class="carousel-control-prev-icon"></span></button>
                <button class="carousel-control-next" type="button" data-bs-target="#galleryCarousel" data-bs-slide="next"><span class="carousel-control-next-icon"></span></button>
            </div>
            <button type="button" class="btn-close btn-close-white position-absolute top-0 end-0 m-3" data-bs-dismiss="modal"></button>
        </div>
    </div>
</div>
@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('[data-slide]').forEach(el => el.addEventListener('click', e => {
    e.preventDefault();
    bootstrap.Carousel.getOrCreateInstance(document.getElementById('galleryCarousel')).to(Number(el.dataset.slide));
}));
</script>
@endpush

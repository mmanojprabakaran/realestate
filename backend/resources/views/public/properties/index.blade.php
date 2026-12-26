@extends('layouts.public')
@php
    $heading = ['SALE' => 'Properties for sale', 'RENT' => 'Properties for rent', 'LEASE' => 'Properties for lease'][request('listing_type')] ?? 'All verified properties';
@endphp
@section('title', $heading)
@section('content')
<section class="page-hero">
    <div class="container">
        <div class="crumbs"><a href="{{ route('home') }}">Home</a> / Properties</div>
        <h1>{{ $heading }}</h1>
        <p class="mb-0 mt-2" style="color:#cbd5e1">Every listing is reviewed and approved by our team before it appears here.</p>
    </div>
</section>

<div class="container py-4 py-lg-5">
    <div class="row g-4">
        <aside class="col-lg-3">
            <button class="btn btn-ghost w-100 d-lg-none mb-2" type="button" data-bs-toggle="collapse" data-bs-target="#filters"><i class="bi bi-sliders me-1"></i>Filters</button>
            <div class="collapse d-lg-block" id="filters">
                <form method="GET" class="s-card s-card-body filter-card">
                    <input type="hidden" name="sort" value="{{ request('sort') }}">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold mb-0">Filters</h6>
                        <a href="{{ route('properties.index') }}" class="small text-decoration-none">Clear all</a>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Keyword</label>
                        <div class="input-icon"><i class="bi bi-search"></i><input type="text" name="q" value="{{ request('q') }}" class="form-control form-control-sm" placeholder="Title, code, locality"></div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Looking to</label>
                        <div class="choice-group" style="grid-template-columns:repeat(4,1fr)">
                            @foreach(['' => 'Any'] + $listingTypes->all() as $k => $v)
                                <input type="radio" name="listing_type" id="flt_{{ $k ?: 'any' }}" value="{{ $k }}" @checked(request('listing_type', '') === $k)>
                                <label for="flt_{{ $k ?: 'any' }}" class="py-2 small">{{ ['SALE' => 'Buy'][$k] ?? $v }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Category</label>
                        <select name="category_id" class="form-select form-select-sm">
                            <option value="">All categories</option>
                            @foreach($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Property type</label>
                        <select name="type_id" class="form-select form-select-sm">
                            <option value="">All types</option>
                            @foreach($types as $t)<option value="{{ $t->id }}" @selected(request('type_id') == $t->id)>{{ $t->name }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">City / locality</label>
                        <input type="text" name="city" value="{{ request('city') }}" class="form-control form-control-sm" placeholder="e.g. Coimbatore">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Price range (₹)</label>
                        <div class="d-flex gap-2">
                            <input type="number" name="min_price" value="{{ request('min_price') }}" class="form-control form-control-sm" placeholder="Min">
                            <input type="number" name="max_price" value="{{ request('max_price') }}" class="form-control form-control-sm" placeholder="Max">
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Bedrooms (min)</label>
                        <div class="choice-group" style="grid-template-columns:repeat(5,1fr)">
                            @foreach(['' => 'Any', 1 => '1+', 2 => '2+', 3 => '3+', 4 => '4+'] as $k => $v)
                                <input type="radio" name="bedrooms" id="bed_{{ $k ?: 'any' }}" value="{{ $k }}" @checked((string) request('bedrooms', '') === (string) $k)>
                                <label for="bed_{{ $k ?: 'any' }}" class="py-2 small">{{ $v }}</label>
                            @endforeach
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Facing</label>
                        <select name="facing" class="form-select form-select-sm">
                            <option value="">Any facing</option>
                            @foreach($facings as $k => $v)<option value="{{ $k }}" @selected(request('facing') === $k)>{{ $v }}</option>@endforeach
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Approvals</label>
                        <div class="d-flex flex-wrap gap-2">
                            @foreach(['dtcp' => 'DTCP', 'cmda' => 'CMDA', 'rera' => 'RERA'] as $k => $v)
                                <div class="toggle-chip"><input type="checkbox" name="{{ $k }}" value="1" id="f_{{ $k }}" @checked(request()->boolean($k))><label for="f_{{ $k }}">{{ $v }}</label></div>
                            @endforeach
                        </div>
                    </div>
                    <button class="btn btn-brand w-100">Apply filters</button>
                </form>
            </div>
        </aside>

        <div class="col-lg-9">
            <div class="results-bar">
                <div class="text-muted"><strong class="text-dark">{{ $properties->total() }}</strong> {{ \Illuminate\Support\Str::plural('property', $properties->total()) }} found</div>
                <form method="GET" class="d-flex align-items-center gap-2">
                    @foreach(request()->except(['sort', 'page']) as $k => $v)
                        @if(! is_array($v))<input type="hidden" name="{{ $k }}" value="{{ $v }}">@endif
                    @endforeach
                    <label class="small text-muted text-nowrap mb-0">Sort by</label>
                    <select name="sort" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">Newest first</option>
                        <option value="price_asc" @selected(request('sort') === 'price_asc')>Price: low to high</option>
                        <option value="price_desc" @selected(request('sort') === 'price_desc')>Price: high to low</option>
                    </select>
                </form>
            </div>

            <div class="row g-4">
                @forelse($properties as $p)
                    <div class="col-md-6 col-xl-4">@include('public.properties._card', ['property' => $p, 'favoriteIds' => $favoriteIds])</div>
                @empty
                    <div class="col-12">
                        <div class="s-card s-card-body text-center py-5">
                            <i class="bi bi-search fs-1 text-accent"></i>
                            <h5 class="fw-bold mt-2">No matching properties</h5>
                            <p class="text-muted mb-3">Try removing a few filters, or tell us what you need and we'll find it for you.</p>
                            <a href="{{ route('properties.index') }}" class="btn btn-ghost me-1">Clear filters</a>
                            <a href="{{ route('contact.show') }}" class="btn btn-brand">Request a property</a>
                        </div>
                    </div>
                @endforelse
            </div>
            <div class="mt-4 d-flex justify-content-center">{{ $properties->links() }}</div>
        </div>
    </div>
</div>
@endsection

@php
    $isRental = in_array($property->listing_type, ['RENT', 'LEASE'], true) && $property->monthly_rent;
    $facings = \App\Models\MasterOption::optionsFor('facing');
@endphp
<div class="p-card">
    <a href="{{ route('properties.show', $property->slug) }}" class="p-media">
        <img src="{{ $property->mainImageUrl() }}" alt="{{ $property->title }}" loading="lazy">
        <div class="p-badge">
            <span>{{ ['SALE' => 'For Sale', 'RENT' => 'For Rent', 'LEASE' => 'For Lease'][$property->listing_type] ?? $property->listing_type }}</span>
            @if($property->is_featured)<span class="is-featured"><i class="bi bi-star-fill me-1"></i>Featured</span>@endif
        </div>
    </a>
    @auth
        @if(auth()->user()->isBuyer())
            <form method="POST" action="{{ route('buyer.favorites.toggle', $property) }}" class="p-fav">
                @csrf
                <button title="Save property"><i class="bi bi-heart{{ in_array($property->id, $favoriteIds ?? []) ? '-fill' : '' }}"></i></button>
            </form>
        @endif
    @endauth
    <div class="p-body">
        <div class="d-flex justify-content-between align-items-center">
            <div class="p-price">
                {{ short_money($isRental ? $property->monthly_rent : $property->expected_price) }}
                @if($isRental)<small>/ month</small>@elseif($property->is_negotiable)<small>Negotiable</small>@endif
            </div>
            <span class="p-code">{{ $property->property_code }}</span>
        </div>
        <a href="{{ route('properties.show', $property->slug) }}" class="p-title" title="{{ $property->title }}">{{ $property->title }}</a>
        <div class="p-loc mb-3"><i class="bi bi-geo-alt me-1"></i>{{ $property->displayLocation() }}</div>
        <div class="p-meta">
            <span><i class="bi bi-house-door"></i>{{ $property->type?->name }}</span>
            @if($property->bedrooms)<span><i class="bi bi-door-closed"></i>{{ $property->bedrooms }} Beds</span>@endif
            @if($property->bathrooms)<span><i class="bi bi-droplet"></i>{{ $property->bathrooms }} Baths</span>@endif
            @if($property->built_up_area)
                <span><i class="bi bi-aspect-ratio"></i>{{ rtrim(rtrim(number_format($property->built_up_area, 2), '0'), '.') }} sq.ft</span>
            @elseif($property->land_area)
                <span><i class="bi bi-bounding-box"></i>{{ rtrim(rtrim(number_format($property->land_area, 2), '0'), '.') }} {{ \App\Models\MasterOption::optionsFor('area_unit')[$property->land_area_unit] ?? $property->land_area_unit }}</span>
            @endif
            @if(! $property->bedrooms && $property->facing)<span><i class="bi bi-compass"></i>{{ $facings[$property->facing] ?? $property->facing }}</span>@endif
        </div>
    </div>
</div>

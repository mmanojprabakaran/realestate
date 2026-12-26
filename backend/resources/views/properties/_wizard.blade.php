{{--
    Shared "Add / Edit property" wizard for the seller portal and the admin panel.
    Expects: $property, $categories, $types, $amenities, $states, $districts, $options, $mode ('seller'|'admin'),
             $action (form URL), $cancelUrl; admin also passes $sellers and $canPublish.
--}}
@php
    $isAdmin = $mode === 'admin';
    $loc = $property->location;
    $contact = $property->contact;
    $defaultState = $states->firstWhere('name', 'Tamil Nadu')?->id;
    $defaultDistrict = $districts->firstWhere('name', 'Coimbatore')?->id;
    $stateId = old('state_id', $loc?->state_id ?? $defaultState);
    $districtId = old('district_id', $loc?->district_id ?? ($property->exists ? null : $defaultDistrict));
    $selectedAmenities = array_map('intval', old('amenities', $property->exists ? $property->amenities->pluck('id')->all() : []));
    $currentType = $types->firstWhere('id', (int) old('type_id', $property->type_id));
    $listingKind = old('listing_kind', $currentType ? ($currentType->has_building_details ? 'house' : 'land') : '');
    $sellerMode = old('seller_mode', ($property->exists || $property->seller_id || ($sellers ?? collect())->isNotEmpty()) ? 'existing' : 'new');
    $user = auth()->user();
    $steps = [
        'owner' => $isAdmin ? 'Seller info' : 'Owner info',
        'details' => 'Property info',
        'location' => 'Location',
        'features' => 'Features',
        'pricing' => 'Price & photos',
    ];
    $yesNo = ['NA' => 'Not applicable', 'YES' => 'Yes', 'NO' => 'No'];
@endphp

<div class="wizard-top mb-4">
    <div class="container{{ $isAdmin ? '-fluid px-0' : '' }} d-flex flex-wrap align-items-center justify-content-between gap-3 py-3">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ $cancelUrl }}" class="btn btn-ghost btn-sm rounded-circle" style="width:36px;height:36px;padding:0;display:grid;place-items:center" aria-label="Back"><i class="bi bi-chevron-left"></i></a>
            <div>
                <div class="fw-bold">{{ $property->exists ? 'Edit property '.$property->property_code : 'Add property' }}</div>
                @if($property->exists)<div class="small text-muted">Status: {{ $property->status->label() }} · {{ $property->publication_status->label() }}</div>@endif
            </div>
        </div>
        <div class="stepper" role="tablist">
            @foreach($steps as $key => $label)
                <button type="button" class="step {{ $loop->first ? 'active' : '' }}" data-step="{{ $loop->index }}">
                    <span class="dot"><span>{{ $loop->iteration }}</span></span>{{ $label }}
                </button>
            @endforeach
        </div>
    </div>
</div>

<form method="POST" action="{{ $action }}" enctype="multipart/form-data" id="propertyWizard" novalidate>
    @csrf
    @if($property->exists) @method('PUT') @endif

    <div class="row g-4">
        <div class="col-xl-8">

            {{-- STEP 1: Owner / seller --}}
            <section class="wizard-step active" data-key="owner">
                @if($isAdmin)
                    <div class="s-card s-card-body mb-3">
                        <div class="s-card-title">Who is selling this property?</div>
                        <div class="s-card-sub">Pick a registered seller, or create a seller account for an owner who came to the office.</div>
                        <div class="choice-group mb-4" style="grid-template-columns:1fr 1fr">
                            <input type="radio" name="seller_mode" id="sm_existing" value="existing" @checked($sellerMode === 'existing')>
                            <label for="sm_existing"><i class="bi bi-person-check"></i>Existing seller</label>
                            <input type="radio" name="seller_mode" id="sm_new" value="new" @checked($sellerMode === 'new')>
                            <label for="sm_new"><i class="bi bi-person-plus"></i>New seller</label>
                        </div>

                        <div data-seller-group="existing">
                            <label class="form-label">Search seller</label>
                            <div class="input-icon mb-2"><i class="bi bi-search"></i><input type="text" class="form-control" id="sellerFilter" placeholder="Type name or mobile to filter"></div>
                            <select name="seller_id" id="seller_id" class="form-select" size="6" required>
                                @foreach($sellers as $s)
                                    <option value="{{ $s->id }}" data-name="{{ $s->name }}" data-mobile="{{ $s->mobile }}" data-email="{{ str_ends_with($s->email, '.sanveen.local') ? '' : $s->email }}" @selected((int) old('seller_id', $property->seller_id) === $s->id)>{{ $s->name }} — {{ $s->mobile }}</option>
                                @endforeach
                            </select>
                            @if($sellers->isEmpty())<div class="form-text">No sellers registered yet — choose “New seller”.</div>@endif
                        </div>

                        <div data-seller-group="new" class="row g-3">
                            <div class="col-md-6"><label class="form-label">Seller full name <span class="req">*</span></label><div class="input-icon"><i class="bi bi-person"></i><input type="text" name="seller_name" value="{{ old('seller_name') }}" class="form-control" placeholder="Type full name" required></div></div>
                            <div class="col-md-6"><label class="form-label">Mobile number <span class="req">*</span></label><div class="input-icon"><i class="bi bi-telephone"></i><input type="tel" name="seller_mobile" value="{{ old('seller_mobile') }}" class="form-control" placeholder="10-digit mobile" pattern="[6-9][0-9]{9}" maxlength="10" required></div></div>
                            <div class="col-md-6"><label class="form-label">Email address</label><div class="input-icon"><i class="bi bi-envelope"></i><input type="email" name="seller_email" value="{{ old('seller_email') }}" class="form-control" placeholder="Optional"></div></div>
                            <div class="col-md-3"><label class="form-label">City <span class="req">*</span></label><input type="text" name="seller_city" value="{{ old('seller_city', 'Coimbatore') }}" class="form-control" required></div>
                            <div class="col-md-3"><label class="form-label">Pincode</label><input type="text" name="seller_pincode" value="{{ old('seller_pincode') }}" class="form-control" maxlength="6" pattern="[0-9]{6}"></div>
                            <div class="col-12"><label class="form-label">Address</label><input type="text" name="seller_address" value="{{ old('seller_address') }}" class="form-control" placeholder="Door no, street, area"></div>
                            <div class="col-12"><div class="form-text"><i class="bi bi-info-circle me-1"></i>The seller can sign in later using “Forgot password” with this mobile number or email.</div></div>
                        </div>
                    </div>
                @endif

                <div class="s-card s-card-body">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <div class="s-card-title">{{ $isAdmin ? 'Seller contact for this property' : 'First, tell us about yourself' }}</div>
                            <div class="s-card-sub">Who should our team call about this property?</div>
                        </div>
                        @if($isAdmin)<button type="button" class="btn btn-soft btn-sm" id="copySeller"><i class="bi bi-clipboard me-1"></i>Same as seller</button>@endif
                    </div>
                    <div class="private-note mb-3"><i class="bi bi-shield-lock me-1"></i>These details are private. They are never shown on the website — only our team can see them.</div>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Contact person <span class="req">*</span></label><div class="input-icon"><i class="bi bi-person"></i><input type="text" name="contact_person" value="{{ old('contact_person', $contact?->contact_person ?? ($isAdmin ? '' : $user->name)) }}" class="form-control" placeholder="Type full name" required></div></div>
                        <div class="col-md-6"><label class="form-label">Relationship to property <span class="req">*</span></label>
                            <select name="relationship" class="form-select" required>
                                @foreach($options['contact_relationship'] as $k => $v)<option value="{{ $k }}" @selected(old('relationship', $contact?->relationship ?? 'OWNER') === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6"><label class="form-label">Mobile number <span class="req">*</span></label><div class="input-icon"><i class="bi bi-telephone"></i><input type="tel" name="contact_mobile" value="{{ old('contact_mobile', $contact?->contact_mobile ?? ($isAdmin ? '' : $user->mobile)) }}" class="form-control" placeholder="Enter phone number" required></div></div>
                        <div class="col-md-6"><label class="form-label">Alternate mobile</label><div class="input-icon"><i class="bi bi-phone"></i><input type="tel" name="alternate_mobile" value="{{ old('alternate_mobile', $contact?->alternate_mobile) }}" class="form-control" placeholder="Optional"></div></div>
                        <div class="col-md-6"><label class="form-label">Email address</label><div class="input-icon"><i class="bi bi-envelope"></i><input type="email" name="contact_email" value="{{ old('contact_email', $contact?->contact_email ?? ($isAdmin ? '' : $user->email)) }}" class="form-control" placeholder="Enter email address"></div></div>
                        <div class="col-md-6"><label class="form-label">Best time to call</label>
                            <select name="preferred_contact_time" class="form-select">
                                @foreach($options['contact_time'] as $k => $v)<option value="{{ $k }}" @selected(old('preferred_contact_time', $contact?->preferred_contact_time ?? 'ANYTIME') === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </div>
                    </div>
                </div>
            </section>

            {{-- STEP 2: Property info --}}
            <section class="wizard-step" data-key="details">
                <div class="s-card s-card-body">
                    <div class="s-card-title">Property information</div>
                    <div class="s-card-sub">Give brief details about the property.</div>
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Looking to <span class="req">*</span></label>
                            <div class="choice-group">
                                @foreach($options['listing_type'] as $k => $v)
                                    <input type="radio" name="listing_type" id="lt_{{ $k }}" value="{{ $k }}" @checked(old('listing_type', $property->listing_type ?? 'SALE') === $k) required>
                                    <label for="lt_{{ $k }}"><i class="bi {{ ['SALE' => 'bi-tag', 'RENT' => 'bi-key', 'LEASE' => 'bi-file-earmark-text'][$k] ?? 'bi-circle' }}"></i>{{ ['SALE' => 'Sell', 'RENT' => 'Rent out', 'LEASE' => 'Lease'][$k] ?? $v }}</label>
                                @endforeach
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">What are you listing? <span class="req">*</span></label>
                            <div class="choice-group kind-choice">
                                <input type="radio" name="listing_kind" id="kind_land" value="land" @checked($listingKind === 'land') required>
                                <label for="kind_land"><i class="bi bi-bounding-box"></i><span>Land / Plot<small>Site, agricultural or commercial land</small></span></label>
                                <input type="radio" name="listing_kind" id="kind_house" value="house" @checked($listingKind === 'house') required>
                                <label for="kind_house"><i class="bi bi-house-door"></i><span>House / Building<small>House, villa, flat, shop or office</small></span></label>
                            </div>
                        </div>
                        <div class="col-12"><label class="form-label">Property title <span class="req">*</span></label><input type="text" name="title" id="f_title" value="{{ old('title', $property->title) }}" class="form-control" placeholder="e.g. DTCP approved plot near GKD School, Periyanaickenpalayam" maxlength="200" required></div>
                        <input type="hidden" name="category_id" id="category_id" value="{{ old('category_id', $property->category_id) }}">
                        <div class="col-md-6">
                            <label class="form-label">Property type <span class="req">*</span></label>
                            <select name="type_id" id="type_id" class="form-select" required>
                                <option value="">Select land or house first</option>
                                @foreach($types as $t)<option value="{{ $t->id }}" data-category="{{ $t->category_id }}" data-land="{{ $t->has_land_details ? 1 : 0 }}" data-building="{{ $t->has_building_details ? 1 : 0 }}" @selected(old('type_id', $property->type_id) == $t->id)>{{ $t->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Ownership</label>
                            <select name="ownership_type" class="form-select">
                                <option value="">Select</option>
                                @foreach($options['ownership_type'] as $k => $v)<option value="{{ $k }}" @selected(old('ownership_type', $property->ownership_type) === $k)>{{ $v }}</option>@endforeach
                            </select>
                        </div>
                        @if($isAdmin && $canPublish)
                            <div class="col-md-6 d-flex align-items-end">
                                <div class="toggle-chip"><input type="checkbox" name="is_featured" value="1" id="is_featured" @checked(old('is_featured', $property->is_featured))><label for="is_featured"><i class="bi bi-star"></i>Show as featured on homepage</label></div>
                            </div>
                        @endif
                        <div class="col-12"><label class="form-label">Description</label><textarea name="description" rows="5" class="form-control" placeholder="Describe the property — surroundings, access, nearby schools, why it's a good buy…">{{ old('description', $property->description) }}</textarea></div>
                    </div>
                </div>
            </section>

            {{-- STEP 3: Location --}}
            <section class="wizard-step" data-key="location">
                <div class="s-card s-card-body">
                    <div class="s-card-title">Property address</div>
                    <div class="s-card-sub">Provide the exact location of the property.</div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">State <span class="req">*</span></label>
                            <select name="state_id" id="state_id" class="form-select" required>
                                <option value="">Select state</option>
                                @foreach($states as $s)<option value="{{ $s->id }}" @selected($stateId == $s->id)>{{ $s->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">District</label>
                            <select name="district_id" id="district_id" class="form-select">
                                <option value="">Select district</option>
                                @foreach($districts as $d)<option value="{{ $d->id }}" data-parent="{{ $d->parent_id }}" @selected($districtId == $d->id)>{{ $d->name }}</option>@endforeach
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">City / town <span class="req">*</span></label><input type="text" name="city_name" id="f_city" value="{{ old('city_name', $loc?->city_name ?? ($property->exists ? '' : 'Coimbatore')) }}" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label">Locality / area</label><input type="text" name="locality_name" id="f_locality" value="{{ old('locality_name', $loc?->locality_name) }}" class="form-control" placeholder="e.g. Periyanaickenpalayam"></div>
                        <div class="col-md-4"><label class="form-label">Landmark</label><input type="text" name="landmark" value="{{ old('landmark', $loc?->landmark) }}" class="form-control" placeholder="e.g. Near GKD School"></div>
                        <div class="col-md-4"><label class="form-label">Pincode</label><input type="text" name="pincode" value="{{ old('pincode', $loc?->pincode) }}" class="form-control" maxlength="6" pattern="[0-9]{6}" placeholder="641xxx"></div>
                        <div class="col-12"><label class="form-label">Street address</label><input type="text" name="street_address" value="{{ old('street_address', $loc?->street_address) }}" class="form-control" placeholder="Survey / door no, street name"></div>
                        <div class="col-md-4"><label class="form-label">Latitude</label><input type="number" step="any" name="latitude" value="{{ old('latitude', $loc?->latitude) }}" class="form-control" placeholder="11.0xxx"></div>
                        <div class="col-md-4"><label class="form-label">Longitude</label><input type="number" step="any" name="longitude" value="{{ old('longitude', $loc?->longitude) }}" class="form-control" placeholder="76.9xxx"></div>
                        <div class="col-md-4 d-flex align-items-end"><button type="button" class="btn btn-ghost w-100" id="useMyLocation"><i class="bi bi-crosshair me-1"></i>Use my location</button></div>
                        <div class="col-12"><label class="form-label">Google Maps link</label><input type="url" name="map_link" value="{{ old('map_link', $loc?->map_link) }}" class="form-control" placeholder="https://maps.app.goo.gl/…"></div>
                    </div>
                </div>
            </section>

            {{-- STEP 4: Features --}}
            <section class="wizard-step" data-key="features">
                <div class="s-card s-card-body mb-3" id="landSection">
                    <div class="s-card-title">Land &amp; plot details</div>
                    <div class="s-card-sub">For land, enter the area, unit and facing. Sq.ft, cent and acre are all accepted.</div>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Total land area <span class="req land-req">*</span></label><input type="number" step="any" min="0" name="land_area" id="f_area" value="{{ old('land_area', $property->land_area) }}" class="form-control" placeholder="e.g. 2400"></div>
                        <div class="col-md-4"><label class="form-label">Area unit <span class="req land-req">*</span></label>
                            <select name="land_area_unit" id="f_area_unit" class="form-select">@foreach($options['area_unit'] as $k => $v)<option value="{{ $k }}" @selected(old('land_area_unit', $property->land_area_unit ?? 'SQFT') === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Facing <span class="req">*</span></label>
                            <select name="facing" id="f_facing" class="form-select" required><option value="">Select facing</option>@foreach($options['facing'] as $k => $v)<option value="{{ $k }}" @selected(old('facing', $property->facing) === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-3"><label class="form-label">Plot length (ft)</label><input type="number" step="any" min="0" name="plot_length" value="{{ old('plot_length', $property->plot_length) }}" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Plot width (ft)</label><input type="number" step="any" min="0" name="plot_width" value="{{ old('plot_width', $property->plot_width) }}" class="form-control"></div>
                        <div class="col-md-3"><label class="form-label">Road width</label>
                            <div class="input-group"><input type="number" step="any" min="0" name="road_width" value="{{ old('road_width', $property->road_width) }}" class="form-control">
                                <select name="road_width_unit" class="form-select" style="max-width:110px">@foreach($options['road_width_unit'] as $k => $v)<option value="{{ $k }}" @selected(old('road_width_unit', $property->road_width_unit ?? 'FEET') === $k)>{{ $v }}</option>@endforeach</select></div>
                        </div>
                        <div class="col-md-3"><label class="form-label">Road type</label>
                            <select name="road_type" class="form-select"><option value="">Select</option>@foreach($options['road_type'] as $k => $v)<option value="{{ $k }}" @selected(old('road_type', $property->road_type) === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        @foreach(['dtcp_approval' => 'DTCP approval', 'cmda_approval' => 'CMDA approval', 'rera_approval' => 'RERA approval'] as $field => $label)
                            <div class="col-md-4"><label class="form-label">{{ $label }}</label>
                                <select name="{{ $field }}" class="form-select">@foreach($yesNo as $k => $v)<option value="{{ $k }}" @selected(old($field, $property->$field ?? 'NA') === $k)>{{ $v }}</option>@endforeach</select>
                            </div>
                        @endforeach
                        <div class="col-md-4"><label class="form-label">RERA number</label><input type="text" name="rera_number" value="{{ old('rera_number', $property->rera_number) }}" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Survey number</label><input type="text" name="survey_number" value="{{ old('survey_number', $property->survey_number) }}" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Subdivision number</label><input type="text" name="subdivision_number" value="{{ old('subdivision_number', $property->subdivision_number) }}" class="form-control"></div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            @foreach(['is_corner_plot' => ['bi-signpost', 'Corner plot'], 'patta_available' => ['bi-file-earmark-check', 'Patta available'], 'water_available' => ['bi-droplet', 'Water'], 'electricity_available' => ['bi-lightning-charge', 'Electricity'], 'drainage_available' => ['bi-water', 'Drainage']] as $k => [$icon, $label])
                                <div class="toggle-chip"><input type="checkbox" name="{{ $k }}" value="1" id="c_{{ $k }}" @checked(old($k, $property->$k))><label for="c_{{ $k }}"><i class="bi {{ $icon }}"></i>{{ $label }}</label></div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="s-card s-card-body mb-3" id="buildingSection">
                    <div class="s-card-title">Building details</div>
                    <div class="s-card-sub">For houses, villas, flats, shops and other buildings.</div>
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Built-up area (sq.ft) <span class="req">*</span></label><input type="number" step="any" min="0" name="built_up_area" id="f_built" value="{{ old('built_up_area', $property->built_up_area) }}" class="form-control" placeholder="e.g. 1450"><input type="hidden" name="built_up_area_unit" value="SQFT"></div>
                        <div class="col-md-4"><label class="form-label">Carpet area (sq.ft)</label><input type="number" step="any" min="0" name="carpet_area" value="{{ old('carpet_area', $property->carpet_area) }}" class="form-control"></div>
                        <div class="col-md-4"><label class="form-label">Total floors</label><input type="number" min="0" name="total_floors" value="{{ old('total_floors', $property->total_floors) }}" class="form-control"></div>
                        @foreach(['bedrooms' => 'Bedrooms', 'bathrooms' => 'Bathrooms', 'balconies' => 'Balconies', 'parking' => 'Parking'] as $field => $label)
                            <div class="col-6 col-md-3"><label class="form-label">{{ $label }}</label><input type="number" min="0" name="{{ $field }}" id="f_{{ $field }}" value="{{ old($field, $property->$field) }}" class="form-control"></div>
                        @endforeach
                        <div class="col-md-4"><label class="form-label">Furnishing</label>
                            <select name="furnishing_status" class="form-select"><option value="">Select</option>@foreach($options['furnishing'] as $k => $v)<option value="{{ $k }}" @selected(old('furnishing_status', $property->furnishing_status) === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Construction status</label>
                            <select name="construction_status" class="form-select"><option value="">Select</option>@foreach($options['construction_status'] as $k => $v)<option value="{{ $k }}" @selected(old('construction_status', $property->construction_status) === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Property age (years)</label><input type="number" min="0" name="property_age" value="{{ old('property_age', $property->property_age) }}" class="form-control"></div>
                        <div class="col-12"><div class="toggle-chip"><input type="checkbox" name="has_lift" value="1" id="c_has_lift" @checked(old('has_lift', $property->has_lift))><label for="c_has_lift"><i class="bi bi-arrow-down-up"></i>Lift available</label></div></div>
                    </div>
                </div>

                <div class="s-card s-card-body">
                    <div class="s-card-title">Amenities &amp; nearby</div>
                    <div class="s-card-sub">Select everything that applies.</div>
                    <div class="d-flex flex-wrap gap-2">
                        @foreach($amenities as $a)
                            <div class="toggle-chip"><input type="checkbox" name="amenities[]" value="{{ $a->id }}" id="am{{ $a->id }}" @checked(in_array($a->id, $selectedAmenities, true))><label for="am{{ $a->id }}"><i class="bi {{ $a->icon ?: 'bi-check2' }}"></i>{{ $a->name }}</label></div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- STEP 5: Price, photos & documents --}}
            <section class="wizard-step" data-key="pricing">
                <div class="s-card s-card-body mb-3">
                    <div class="s-card-title">Property price</div>
                    <div class="s-card-sub">All amounts in Indian Rupees (₹).</div>
                    <div class="row g-3">
                        <div class="col-md-5"><label class="form-label">Expected price <span class="req">*</span></label><div class="input-icon"><i class="bi bi-currency-rupee"></i><input type="number" step="any" min="0" name="expected_price" id="f_price" value="{{ old('expected_price', $property->expected_price) }}" class="form-control" required></div><div class="form-text" id="priceWords"></div></div>
                        <div class="col-md-4"><label class="form-label">Price basis</label>
                            <select name="price_type" class="form-select">@foreach($options['price_type'] as $k => $v)<option value="{{ $k }}" @selected(old('price_type', $property->price_type ?? 'TOTAL') === $k)>{{ $v }}</option>@endforeach</select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end"><div class="toggle-chip w-100"><input type="checkbox" name="is_negotiable" value="1" id="neg" @checked(old('is_negotiable', $property->exists ? $property->is_negotiable : true))><label for="neg" class="w-100 justify-content-center py-2"><i class="bi bi-chat-square-dots"></i>Negotiable</label></div></div>
                        <div class="col-md-4 rent-only"><label class="form-label">Monthly rent</label><div class="input-icon"><i class="bi bi-currency-rupee"></i><input type="number" step="any" min="0" name="monthly_rent" id="f_rent" value="{{ old('monthly_rent', $property->monthly_rent) }}" class="form-control"></div></div>
                        <div class="col-md-4 rent-only"><label class="form-label">Advance / deposit</label><div class="input-icon"><i class="bi bi-currency-rupee"></i><input type="number" step="any" min="0" name="advance_amount" value="{{ old('advance_amount', $property->advance_amount) }}" class="form-control"></div></div>
                        <div class="col-md-4 rent-only"><label class="form-label">Maintenance / month</label><div class="input-icon"><i class="bi bi-currency-rupee"></i><input type="number" step="any" min="0" name="maintenance_charges" value="{{ old('maintenance_charges', $property->maintenance_charges) }}" class="form-control"></div></div>
                        <div class="col-12"><label class="form-label">Price notes</label><input type="text" name="price_description" value="{{ old('price_description', $property->price_description) }}" class="form-control" placeholder="e.g. Registration charges extra, EMI options available"></div>
                    </div>
                </div>

                <div class="s-card s-card-body mb-3">
                    <div class="s-card-title">Property photos</div>
                    <div class="s-card-sub">Good photos get up to 5× more enquiries. JPG, PNG or WebP, up to 5 MB each.</div>
                    @if($property->exists && $property->images->isNotEmpty())
                        <div class="mb-3">
                            <div class="small fw-semibold text-muted mb-2">Current photos</div>
                            @foreach($property->images->groupBy(fn ($img) => $img->kind === 'MAIN' ? 'COVER' : ($img->section ?: 'OTHER')) as $group => $groupImages)
                                <div class="small fw-semibold mt-2 mb-1">{{ $group === 'COVER' ? 'Cover' : ($photoSections[$group] ?? 'Other photos') }}</div>
                                <div class="thumbs mt-0">
                                    @foreach($groupImages as $img)
                                        <div class="position-relative">
                                            <img src="{{ $img->url() }}" alt="">
                                            @if($img->kind === 'MAIN')<span class="badge bg-brand position-absolute bottom-0 start-0 m-1" style="font-size:.6rem">Cover</span>@endif
                                            @if($isAdmin)
                                                <button type="submit" form="delImg{{ $img->id }}" class="btn btn-sm btn-light position-absolute top-0 end-0 m-1 py-0 px-1" title="Remove" onclick="return confirm('Remove this photo?')"><i class="bi bi-x"></i></button>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif
                    <div class="mb-3">
                        <label class="form-label">Cover photo</label>
                        <label class="dropzone" data-dropzone>
                            <input type="file" name="main_image" id="main_image" accept="image/jpeg,image/png,image/webp" hidden>
                            <i class="bi bi-image"></i>
                            <div class="fw-semibold mt-1">Upload cover photo</div>
                            <div class="small text-muted">This is the main photo shown on search results. Drag &amp; drop or <span class="text-brand fw-semibold">choose file</span></div>
                        </label>
                        <div class="thumbs" id="mainPreview"></div>
                    </div>
                    <div class="photo-sections">
                        @foreach($photoSections as $code => $label)
                            <div class="photo-section" data-photo="{{ in_array($code, ['LIVING','BEDROOM','KITCHEN','BATHROOM','BALCONY'], true) ? 'house' : (in_array($code, ['PLOT'], true) ? 'land' : 'both') }}">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label mb-0">{{ $label }}</label>
                                    <span class="small text-muted">up to 12</span>
                                </div>
                                <label class="dropzone dropzone-sm" data-dropzone data-section="{{ $code }}">
                                    <input type="file" name="section_images[{{ $code }}][]" accept="image/jpeg,image/png,image/webp" multiple hidden>
                                    <i class="bi bi-images"></i>
                                    <div class="fw-semibold mt-1">Add photos</div>
                                    <div class="small text-muted">Select several at once, or add more later</div>
                                </label>
                                <div class="thumbs" data-preview="{{ $code }}"></div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="s-card s-card-body mb-3">
                    <div class="s-card-title">Property documents <span class="badge bg-accent-soft text-dark fw-semibold ms-1">Private</span></div>
                    <div class="s-card-sub">Used only by our team to verify the property. PDF or image, up to 10 MB each.</div>
                    @if($property->exists && $property->documents->isNotEmpty())
                        <ul class="list-unstyled small mb-3">
                            @foreach($property->documents as $doc)
                                <li class="mb-1"><i class="bi bi-file-earmark-lock me-1 text-accent"></i>{{ $doc->document_type }} — {{ $doc->original_name }} <span class="badge bg-light text-dark border">{{ $doc->verification_status ?? 'PENDING' }}</span></li>
                            @endforeach
                        </ul>
                    @endif
                    <div class="row g-3">
                        @foreach(['doc_patta' => 'Patta', 'doc_ec' => 'Encumbrance certificate (EC)', 'doc_approval' => 'Approval document', 'doc_ownership' => 'Ownership proof / sale deed'] as $field => $label)
                            <div class="col-md-6"><label class="form-label">{{ $label }}</label><input type="file" name="{{ $field }}" class="form-control" accept=".pdf,image/*"></div>
                        @endforeach
                    </div>
                </div>

                <div class="s-card s-card-body">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="authorization_confirmed" value="1" id="authConf" required @checked(old('authorization_confirmed', $property->exists))>
                        <label class="form-check-label small" for="authConf">
                            @if($isAdmin)
                                I confirm the seller is the owner or is authorised to list this property, and the details are accurate.
                            @else
                                By adding my property, I confirm I am the owner or authorised to list it, the information is accurate, and I agree to the
                                <a href="{{ route('page.show', 'terms-and-conditions') }}" target="_blank">Terms &amp; Conditions</a> and <a href="{{ route('page.show', 'privacy-policy') }}" target="_blank">Privacy Policy</a>.
                            @endif
                        </label>
                    </div>
                </div>
            </section>

            <div class="wizard-actions">
                <div class="d-flex gap-2">
                    <a href="{{ $cancelUrl }}" class="btn btn-ghost">Cancel</a>
                    <button type="button" class="btn btn-ghost" id="prevStep" hidden><i class="bi bi-arrow-left me-1"></i>Back</button>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="submit" name="submit_action" value="draft" class="btn btn-ghost" formnovalidate>Save as draft</button>
                    <button type="button" class="btn btn-brand" id="nextStep">Continue<i class="bi bi-arrow-right ms-1"></i></button>
                    <span id="finalActions" class="d-flex flex-wrap gap-2" hidden>
                        @if($isAdmin)
                            @if($canPublish)
                                <button type="submit" name="submit_action" value="publish" class="btn btn-accent"><i class="bi bi-globe me-1"></i>{{ $property->exists && $property->isPubliclyVisible() ? 'Save changes' : 'Save & publish now' }}</button>
                            @endif
                            @unless($property->exists && $property->isPubliclyVisible())
                                <button type="submit" name="submit_action" value="submit" class="btn btn-brand">Save &amp; send for approval</button>
                            @endunless
                        @else
                            <button type="submit" name="submit_action" value="submit" class="btn btn-brand"><i class="bi bi-send me-1"></i>{{ $property->exists ? 'Save & resubmit' : 'Add my property' }}</button>
                        @endif
                    </span>
                </div>
            </div>
        </div>

        <div class="col-xl-4">
            <div class="enquiry-card">
                <div class="p-card preview-card mb-3">
                    <div class="p-media">
                        <img id="pvImage" src="{{ $property->exists ? $property->mainImageUrl() : asset('images/demo/house-2.jpg') }}" alt="">
                        <div class="p-badge"><span id="pvListing">For Sale</span></div>
                    </div>
                    <div class="p-body">
                        <div class="p-price" id="pvPrice">₹ —</div>
                        <div class="p-title" id="pvTitle">Your property title</div>
                        <div class="p-loc"><i class="bi bi-geo-alt me-1"></i><span id="pvLoc">Location</span></div>
                        <div class="p-meta mt-3"><span id="pvMeta"><i class="bi bi-house-door"></i>Property type</span></div>
                    </div>
                </div>
                <div class="s-card s-card-body small">
                    <div class="fw-bold mb-2"><i class="bi bi-lightbulb text-accent me-1"></i>Tips for a great listing</div>
                    <ul class="ps-3 mb-0 text-muted d-grid gap-1">
                        <li>Use a clear title with the area name and a key feature.</li>
                        <li>Upload at least 5 bright, landscape photos.</li>
                        <li>Mention nearby schools, bus stops and main roads.</li>
                        <li>Add DTCP / RERA and patta details to build trust.</li>
                    </ul>
                    <hr>
                    <div class="text-muted"><i class="bi bi-shield-check text-success me-1"></i>{{ $isAdmin ? 'Staff listings can be published immediately or sent for review.' : 'Our team reviews every property before it goes live.' }}</div>
                </div>
            </div>
        </div>
    </div>
</form>

@if($isAdmin && $property->exists)
    @foreach($property->images as $img)
        <form id="delImg{{ $img->id }}" method="POST" action="{{ route('admin.properties.images.destroy', $img) }}" class="d-none">@csrf @method('DELETE')</form>
    @endforeach
@endif

@push('scripts')
<script>
(() => {
    const form = document.getElementById('propertyWizard');
    const steps = [...form.querySelectorAll('.wizard-step')];
    const stepBtns = [...document.querySelectorAll('.stepper .step')];
    const prevBtn = document.getElementById('prevStep');
    const nextBtn = document.getElementById('nextStep');
    const finalActions = document.getElementById('finalActions');
    let current = 0;

    const fieldsOf = (step) => [...step.querySelectorAll('input, select, textarea')].filter(f => !f.disabled && f.type !== 'hidden');

    function show(i, scroll = true) {
        current = i;
        steps.forEach((s, k) => s.classList.toggle('active', k === i));
        stepBtns.forEach((b, k) => { b.classList.toggle('active', k === i); b.classList.toggle('done', k < i); });
        prevBtn.hidden = i === 0;
        nextBtn.hidden = i === steps.length - 1;
        finalActions.hidden = i !== steps.length - 1;
        if (scroll) window.scrollTo({ top: Math.max(0, form.getBoundingClientRect().top + window.scrollY - 140), behavior: 'smooth' });
    }

    function validateStep(i) {
        for (const f of fieldsOf(steps[i])) {
            if (!f.checkValidity()) {
                show(i);
                setTimeout(() => f.reportValidity(), 250);
                return false;
            }
        }
        return true;
    }

    nextBtn.addEventListener('click', () => { if (validateStep(current)) show(current + 1); });
    prevBtn.addEventListener('click', () => show(current - 1));
    stepBtns.forEach((b, k) => b.addEventListener('click', () => {
        for (let i = current; i < k; i++) { if (!validateStep(i)) return; }
        show(k);
    }));

    form.addEventListener('submit', (e) => {
        if (e.submitter && e.submitter.value === 'draft') return;
        for (let i = 0; i < steps.length; i++) {
            if (!validateStep(i)) { e.preventDefault(); return; }
        }
    });

    // Server-side validation errors: open the first step containing an invalid field.
    const errorKeys = @json($errors->keys());
    if (errorKeys.length) {
        let first = steps.length;
        errorKeys.forEach(key => {
            const base = key.split('.')[0];
            const el = form.querySelector(`[name="${base}"], [name="${base}[]"]`);
            if (!el) return;
            el.classList.add('is-invalid');
            const idx = steps.indexOf(el.closest('.wizard-step'));
            if (idx >= 0) first = Math.min(first, idx);
        });
        if (first < steps.length) show(first, false);
    }

    // Seller mode (admin)
    const modeInputs = form.querySelectorAll('input[name="seller_mode"]');
    const applySellerMode = () => {
        const mode = form.querySelector('input[name="seller_mode"]:checked')?.value;
        form.querySelectorAll('[data-seller-group]').forEach(g => {
            const on = g.dataset.sellerGroup === mode;
            g.hidden = !on;
            g.querySelectorAll('input, select, textarea').forEach(f => { if (f.id !== 'sellerFilter') f.disabled = !on; });
        });
    };
    modeInputs.forEach(i => i.addEventListener('change', applySellerMode));
    if (modeInputs.length) applySellerMode();

    const sellerFilter = document.getElementById('sellerFilter');
    sellerFilter?.addEventListener('input', () => {
        const q = sellerFilter.value.toLowerCase();
        [...document.getElementById('seller_id').options].forEach(o => { o.hidden = q && !o.textContent.toLowerCase().includes(q); });
    });

    document.getElementById('copySeller')?.addEventListener('click', () => {
        const mode = form.querySelector('input[name="seller_mode"]:checked')?.value;
        let name = '', mobile = '', email = '';
        if (mode === 'new') {
            name = form.seller_name.value; mobile = form.seller_mobile.value; email = form.seller_email.value;
        } else {
            const o = document.getElementById('seller_id').selectedOptions[0];
            if (o) { name = o.dataset.name; mobile = o.dataset.mobile; email = o.dataset.email; }
        }
        form.contact_person.value = name; form.contact_mobile.value = mobile; form.contact_email.value = email;
        form.relationship.value = 'OWNER';
    });

    // Land or house → matching types, fields and photo sections
    const cat = document.getElementById('category_id');
    const type = document.getElementById('type_id');
    const building = document.getElementById('buildingSection');
    const landSection = document.getElementById('landSection');
    const kindInputs = form.querySelectorAll('input[name="listing_kind"]');
    const currentKind = () => form.querySelector('input[name="listing_kind"]:checked')?.value || '';
    const filterTypes = () => {
        const kind = currentKind();
        [...type.options].forEach(o => {
            if (!o.value) { o.hidden = false; o.textContent = kind ? 'Select type' : 'Select land or house first'; return; }
            o.hidden = !kind || (kind === 'house' ? o.dataset.building !== '1' : o.dataset.building === '1');
        });
        if (type.selectedOptions[0]?.hidden) type.value = '';
        const chosen = type.selectedOptions[0];
        cat.value = chosen && chosen.value ? chosen.dataset.category : '';
    };
    const toggleBuilding = () => {
        const opt = type.selectedOptions[0];
        const kind = currentKind();
        const isHouse = kind === 'house' || (opt && opt.dataset.building === '1');
        const isLandOnly = kind === 'land' || (opt && opt.value && opt.dataset.building !== '1');
        building.hidden = !isHouse;
        landSection.hidden = false;
        landSection.querySelector('.s-card-title').textContent = isLandOnly ? 'Land & plot details' : 'Plot, facing & approvals';
        const area = document.getElementById('f_area');
        const unit = document.getElementById('f_area_unit');
        const built = document.getElementById('f_built');
        area.required = !!isLandOnly;
        unit.required = !!isLandOnly;
        built.required = !!isHouse;
        document.querySelectorAll('.land-req').forEach(el => el.hidden = !isLandOnly);
        document.querySelectorAll('.photo-section').forEach(card => {
            const show = card.dataset.photo;
            card.hidden = (show === 'house' && !isHouse) || (show === 'land' && kind === 'house' && opt && opt.dataset.land !== '1');
        });
        updatePreview();
    };
    kindInputs.forEach(input => input.addEventListener('change', () => { filterTypes(); toggleBuilding(); }));
    type.addEventListener('change', () => { filterTypes(); toggleBuilding(); });

    // State → district
    const state = document.getElementById('state_id');
    const district = document.getElementById('district_id');
    const filterDistricts = () => {
        [...district.options].forEach(o => { if (o.value) o.hidden = state.value && o.dataset.parent !== state.value; });
        if (district.selectedOptions[0]?.hidden) district.value = '';
    };
    state.addEventListener('change', filterDistricts);

    // Rent fields
    const rentOnly = form.querySelectorAll('.rent-only');
    const toggleRent = () => {
        const lt = form.querySelector('input[name="listing_type"]:checked')?.value;
        rentOnly.forEach(el => el.hidden = lt === 'SALE');
        updatePreview();
    };
    form.querySelectorAll('input[name="listing_type"]').forEach(r => r.addEventListener('change', toggleRent));

    document.getElementById('useMyLocation').addEventListener('click', () => {
        if (!navigator.geolocation) return alert('Location is not supported on this device.');
        navigator.geolocation.getCurrentPosition(p => {
            form.latitude.value = p.coords.latitude.toFixed(6);
            form.longitude.value = p.coords.longitude.toFixed(6);
        }, () => alert('Could not read your location.'));
    });

    // Photos: each section keeps the files already chosen and adds newly selected ones.
    const sectionFiles = {};
    function renderThumbs(box, files, onRemove) {
        box.innerHTML = '';
        files.forEach((f, i) => {
            const wrap = document.createElement('div');
            wrap.className = 'position-relative';
            const img = document.createElement('img');
            img.src = URL.createObjectURL(f);
            const btn = document.createElement('button');
            btn.type = 'button';
            btn.className = 'btn btn-sm btn-light position-absolute top-0 end-0 m-1 py-0 px-1';
            btn.innerHTML = '<i class="bi bi-x"></i>';
            btn.addEventListener('click', () => onRemove(i));
            wrap.append(img, btn);
            box.appendChild(wrap);
        });
    }
    function syncInput(input, files) {
        const dt = new DataTransfer();
        files.forEach(f => dt.items.add(f));
        input.files = dt.files;
    }
    const mainImage = document.getElementById('main_image');
    mainImage.addEventListener('change', () => {
        const files = [...mainImage.files].slice(0, 1);
        renderThumbs(document.getElementById('mainPreview'), files, () => {
            syncInput(mainImage, []);
            document.getElementById('mainPreview').innerHTML = '';
        });
        if (files[0]) document.getElementById('pvImage').src = URL.createObjectURL(files[0]);
    });
    document.querySelectorAll('[data-dropzone][data-section]').forEach(zone => {
        const code = zone.dataset.section;
        const input = zone.querySelector('input[type=file]');
        sectionFiles[code] = [];
        const refresh = () => {
            syncInput(input, sectionFiles[code]);
            renderThumbs(document.querySelector(`[data-preview="${code}"]`), sectionFiles[code], (i) => {
                sectionFiles[code].splice(i, 1);
                refresh();
            });
        };
        input.addEventListener('change', () => {
            const incoming = [...input.files].filter(f => f.type.startsWith('image/'));
            const seen = new Set(sectionFiles[code].map(f => f.name + f.size + f.lastModified));
            incoming.forEach(f => {
                const key = f.name + f.size + f.lastModified;
                if (!seen.has(key) && sectionFiles[code].length < 12) {
                    sectionFiles[code].push(f);
                    seen.add(key);
                }
            });
            refresh();
        });
    });
    document.querySelectorAll('[data-dropzone]').forEach(zone => {
        const input = zone.querySelector('input[type=file]');
        ['dragenter', 'dragover'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.add('drag'); }));
        ['dragleave', 'drop'].forEach(ev => zone.addEventListener(ev, e => { e.preventDefault(); zone.classList.remove('drag'); }));
        zone.addEventListener('drop', e => {
            const dt = new DataTransfer();
            const current = zone.dataset.section ? sectionFiles[zone.dataset.section] : [];
            current.forEach(f => dt.items.add(f));
            [...e.dataTransfer.files].filter(f => f.type.startsWith('image/')).slice(0, input.multiple ? 12 : 1).forEach(f => dt.items.add(f));
            input.files = dt.files;
            input.dispatchEvent(new Event('change'));
        });
    });

    // Live preview
    const inr = (n) => {
        n = Number(n);
        if (!n) return '₹ —';
        if (n >= 1e7) return '₹' + (n / 1e7).toFixed(2).replace(/\.?0+$/, '') + ' Cr';
        if (n >= 1e5) return '₹' + (n / 1e5).toFixed(2).replace(/\.?0+$/, '') + ' L';
        return '₹' + n.toLocaleString('en-IN');
    };
    function updatePreview() {
        const lt = form.querySelector('input[name="listing_type"]:checked')?.value || 'SALE';
        const rent = document.getElementById('f_rent').value;
        document.getElementById('pvListing').textContent = { SALE: 'For Sale', RENT: 'For Rent', LEASE: 'For Lease' }[lt] || lt;
        const amount = lt !== 'SALE' && rent ? rent : document.getElementById('f_price').value;
        document.getElementById('pvPrice').innerHTML = inr(amount) + (lt !== 'SALE' && rent ? ' <small>/ month</small>' : '');
        document.getElementById('priceWords').textContent = Number(document.getElementById('f_price').value) ? inr(document.getElementById('f_price').value) : '';
        document.getElementById('pvTitle').textContent = document.getElementById('f_title').value || 'Your property title';
        document.getElementById('pvLoc').textContent = [document.getElementById('f_locality').value, document.getElementById('f_city').value].filter(Boolean).join(', ') || 'Location';
        const t = type.selectedOptions[0];
        const beds = document.getElementById('f_bedrooms').value;
        const area = document.getElementById('f_area').value;
        const unit = document.getElementById('f_area_unit').selectedOptions[0]?.textContent || '';
        document.getElementById('pvMeta').innerHTML = '<i class="bi bi-house-door"></i>' + (t && t.value ? t.textContent : 'Property type')
            + (beds ? ' &nbsp;·&nbsp; ' + beds + ' Beds' : '') + (area ? ' &nbsp;·&nbsp; ' + area + ' ' + unit : '');
    }
    form.addEventListener('input', updatePreview);

    filterTypes();
    filterDistricts();
    toggleBuilding();
    toggleRent();
    updatePreview();
})();
</script>
@endpush

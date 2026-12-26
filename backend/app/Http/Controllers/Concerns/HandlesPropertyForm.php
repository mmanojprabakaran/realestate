<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Location;
use App\Models\MasterOption;
use App\Models\Property;
use App\Models\PropertyAmenity;
use App\Models\PropertyCategory;
use App\Models\PropertyImage;
use App\Models\PropertyType;
use App\Services\PropertyService;
use Illuminate\Http\Request;

/** Shared by the seller portal and the admin panel so both use the same property wizard and rules. */
trait HandlesPropertyForm
{
    protected function propertyFormData(Property $property): array
    {
        return [
            'property' => $property,
            'categories' => PropertyCategory::active()->ordered()->get(),
            'types' => PropertyType::active()->ordered()->get(),
            'amenities' => PropertyAmenity::active()->ordered()->get(),
            'photoSections' => PropertyImage::SECTIONS,
            'states' => Location::ofType(Location::STATE)->active()->orderBy('name')->get(),
            'districts' => Location::ofType(Location::DISTRICT)->active()->orderBy('name')->get(),
            'options' => collect([
                'listing_type', 'ownership_type', 'area_unit', 'facing', 'road_width_unit', 'road_type', 'built_up_unit',
                'furnishing', 'construction_status', 'price_type', 'contact_relationship', 'contact_time',
            ])->mapWithKeys(fn (string $group) => [$group => MasterOption::optionsFor($group)])->all(),
        ];
    }

    protected function propertyRules(?Request $request = null): array
    {
        $rules = [
            'title' => ['required', 'string', 'max:200'],
            'category_id' => ['required', 'exists:property_categories,id'],
            'type_id' => ['required', 'exists:property_types,id'],
            'listing_type' => ['required', 'string', 'max:20'],
            'ownership_type' => ['nullable', 'string', 'max:30'],
            'description' => ['nullable', 'string', 'max:10000'],
            'state_id' => ['required', 'exists:locations,id'],
            'district_id' => ['nullable', 'exists:locations,id'],
            'city_name' => ['required', 'string', 'max:120'],
            'locality_name' => ['nullable', 'string', 'max:150'],
            'street_address' => ['nullable', 'string', 'max:300'],
            'landmark' => ['nullable', 'string', 'max:200'],
            'pincode' => ['nullable', 'digits:6'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'map_link' => ['nullable', 'url', 'max:500'],
            'land_area' => ['nullable', 'numeric', 'min:0'],
            'land_area_unit' => ['nullable', 'string', 'max:20'],
            'plot_length' => ['nullable', 'numeric', 'min:0'],
            'plot_width' => ['nullable', 'numeric', 'min:0'],
            'facing' => ['nullable', 'string', 'max:20'],
            'road_width' => ['nullable', 'numeric', 'min:0'],
            'road_width_unit' => ['nullable', 'string', 'max:10'],
            'road_type' => ['nullable', 'string', 'max:30'],
            'is_corner_plot' => ['nullable', 'boolean'],
            'dtcp_approval' => ['nullable', 'in:YES,NO,NA'],
            'cmda_approval' => ['nullable', 'in:YES,NO,NA'],
            'rera_approval' => ['nullable', 'in:YES,NO,NA'],
            'rera_number' => ['nullable', 'string', 'max:60'],
            'patta_available' => ['nullable', 'boolean'],
            'survey_number' => ['nullable', 'string', 'max:60'],
            'subdivision_number' => ['nullable', 'string', 'max:60'],
            'boundary_details' => ['nullable', 'string', 'max:2000'],
            'water_available' => ['nullable', 'boolean'],
            'electricity_available' => ['nullable', 'boolean'],
            'drainage_available' => ['nullable', 'boolean'],
            'built_up_area' => ['nullable', 'numeric', 'min:0'],
            'built_up_area_unit' => ['nullable', 'string', 'max:10'],
            'carpet_area' => ['nullable', 'numeric', 'min:0'],
            'total_floors' => ['nullable', 'integer', 'min:0'],
            'bedrooms' => ['nullable', 'integer', 'min:0'],
            'bathrooms' => ['nullable', 'integer', 'min:0'],
            'balconies' => ['nullable', 'integer', 'min:0'],
            'parking' => ['nullable', 'integer', 'min:0'],
            'furnishing_status' => ['nullable', 'string', 'max:30'],
            'property_age' => ['nullable', 'integer', 'min:0'],
            'construction_status' => ['nullable', 'string', 'max:30'],
            'has_lift' => ['nullable', 'boolean'],
            'amenities' => ['nullable', 'array'],
            'amenities.*' => ['integer', 'exists:property_amenities,id'],
            'expected_price' => ['required', 'numeric', 'min:0'],
            'price_type' => ['nullable', 'string', 'max:20'],
            'is_negotiable' => ['nullable', 'boolean'],
            'monthly_rent' => ['nullable', 'numeric', 'min:0'],
            'advance_amount' => ['nullable', 'numeric', 'min:0'],
            'maintenance_charges' => ['nullable', 'numeric', 'min:0'],
            'brokerage' => ['nullable', 'numeric', 'min:0'],
            'other_charges' => ['nullable', 'numeric', 'min:0'],
            'price_description' => ['nullable', 'string', 'max:2000'],
            'contact_person' => ['required', 'string', 'max:150'],
            'relationship' => ['required', 'string', 'max:30'],
            'contact_mobile' => ['required', 'string', 'max:20'],
            'alternate_mobile' => ['nullable', 'string', 'max:20'],
            'contact_email' => ['nullable', 'email', 'max:191'],
            'preferred_contact_time' => ['nullable', 'string', 'max:100'],
            'authorization_confirmed' => ['accepted'],
            'main_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'gallery_images' => ['nullable', 'array', 'max:20'],
            'gallery_images.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'section_images' => ['nullable', 'array:'.implode(',', array_keys(PropertyImage::SECTIONS))],
            'section_images.*' => ['nullable', 'array', 'max:12'],
            'section_images.*.*' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'doc_patta' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'doc_ec' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'doc_approval' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
            'doc_ownership' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:10240'],
        ];

        // Land needs area and facing. A house or other building needs built-up sq.ft.
        // Drafts can be saved before these details are filled in.
        if ($request && $request->input('submit_action') !== 'draft') {
            $type = PropertyType::find($request->input('type_id'));
            if ($type?->has_land_details && ! $type->has_building_details) {
                $rules['land_area'] = ['required', 'numeric', 'min:0.01'];
                $rules['land_area_unit'] = ['required', 'string', 'max:20'];
                $rules['facing'] = ['required', 'string', 'max:20'];
            }
            if ($type?->has_building_details) {
                $rules['built_up_area'] = ['required', 'numeric', 'min:1'];
                $rules['facing'] = ['required', 'string', 'max:20'];
            }
        }

        return $rules;
    }

    /** Unchecked checkboxes are not posted, so default every boolean flag to false. */
    protected function withBooleanDefaults(array $data): array
    {
        foreach (['is_corner_plot', 'patta_available', 'water_available', 'electricity_available', 'drainage_available', 'has_lift', 'is_negotiable'] as $flag) {
            $data[$flag] = (bool) ($data[$flag] ?? false);
        }
        $data['amenities'] ??= [];

        return $data;
    }

    protected function storePropertyUploads(Request $request, Property $property, PropertyService $service): void
    {
        if ($request->hasFile('main_image')) {
            $service->storeImage($property, $request->file('main_image'), 'MAIN', $request->user());
        }
        foreach ($request->file('gallery_images', []) as $file) {
            if ($file) {
                $service->storeImage($property, $file, 'GALLERY', $request->user(), 'OTHER');
            }
        }
        foreach ($request->file('section_images', []) as $section => $files) {
            if (! array_key_exists($section, PropertyImage::SECTIONS)) {
                continue;
            }
            foreach ((array) $files as $file) {
                if ($file) {
                    $service->storeImage($property, $file, 'GALLERY', $request->user(), $section);
                }
            }
        }
        foreach (['doc_patta' => 'PATTA', 'doc_ec' => 'EC', 'doc_approval' => 'APPROVAL', 'doc_ownership' => 'OWNERSHIP'] as $input => $type) {
            if ($request->hasFile($input)) {
                $service->storeDocument($property, $request->file($input), $type, $request->user());
            }
        }
    }
}

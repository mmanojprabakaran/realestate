<?php

namespace Database\Seeders;

use App\Enums\EnquiryStatus;
use App\Models\EnquirySource;
use App\Models\EnquiryStatusMaster;
use App\Models\FollowupType;
use App\Models\LostReason;
use App\Models\MasterOption;
use App\Models\PropertyAmenity;
use App\Models\PropertyCategory;
use App\Models\PropertyType;
use App\Models\SocialMediaLink;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MasterDataSeeder extends Seeder
{
    public function run(): void
    {
        $this->categoriesAndTypes();
        $this->options();
        $this->amenities();
        $this->crmMasters();

        foreach ([
            ['facebook', 'https://facebook.com/', 'bi-facebook'],
            ['instagram', 'https://instagram.com/', 'bi-instagram'],
            ['youtube', 'https://youtube.com/', 'bi-youtube'],
            ['whatsapp', 'https://wa.me/', 'bi-whatsapp'],
            ['linkedin', 'https://linkedin.com/', 'bi-linkedin'],
        ] as $i => [$platform, $url, $icon]) {
            SocialMediaLink::firstOrCreate(['platform' => $platform], ['url' => $url, 'icon' => $icon, 'sort_order' => $i, 'is_active' => false]);
        }
    }

    private function categoriesAndTypes(): void
    {
        // category => [icon, [type => [has_land, has_building]]]
        $data = [
            'Residential' => ['bi-house-door', [
                'Residential Plot' => [true, false], 'Independent House' => [true, true], 'Villa' => [true, true],
                'Apartment / Flat' => [false, true], 'Row House' => [true, true],
            ]],
            'Commercial' => ['bi-building', [
                'Commercial Land' => [true, false], 'Shop / Showroom' => [false, true], 'Office Space' => [false, true],
                'Commercial Building' => [true, true], 'Warehouse / Godown' => [true, true],
            ]],
            'Agricultural' => ['bi-tree', [
                'Agricultural Land' => [true, false], 'Farm House' => [true, true], 'Coconut / Mango Grove' => [true, false],
            ]],
            'Industrial' => ['bi-gear-wide-connected', [
                'Industrial Land' => [true, false], 'Factory / Industrial Shed' => [true, true],
            ]],
        ];

        $sort = 0;
        foreach ($data as $categoryName => [$icon, $types]) {
            $category = PropertyCategory::firstOrCreate(['slug' => Str::slug($categoryName)], [
                'name' => $categoryName, 'icon' => $icon, 'sort_order' => $sort++,
            ]);
            $typeSort = 0;
            foreach ($types as $typeName => [$land, $building]) {
                PropertyType::firstOrCreate(['slug' => Str::slug($typeName)], [
                    'category_id' => $category->id, 'name' => $typeName,
                    'has_land_details' => $land, 'has_building_details' => $building, 'sort_order' => $typeSort++,
                ]);
            }
        }
    }

    private function options(): void
    {
        // group => [code => label | [label, factor|color]]
        $groups = [
            'listing_type' => ['SALE' => 'Sale', 'RENT' => 'Rent', 'LEASE' => 'Lease'],
            'area_unit' => [
                'SQFT' => ['Sq.ft', 1], 'CENT' => ['Cent', 435.6], 'ACRE' => ['Acre', 43560],
                'SQM' => ['Sq.m', 10.7639], 'GROUND' => ['Ground', 2400], 'HECTARE' => ['Hectare', 107639.104],
            ],
            'facing' => [
                'NORTH' => 'North', 'SOUTH' => 'South', 'EAST' => 'East', 'WEST' => 'West',
                'NORTH_EAST' => 'North-East', 'NORTH_WEST' => 'North-West', 'SOUTH_EAST' => 'South-East', 'SOUTH_WEST' => 'South-West',
            ],
            'approval_type' => ['DTCP' => 'DTCP', 'CMDA' => 'CMDA', 'RERA' => 'RERA', 'PANCHAYAT' => 'Panchayat', 'CORPORATION' => 'Corporation'],
            'priority' => [
                'LOW' => ['Low', 'secondary'], 'MEDIUM' => ['Medium', 'info'], 'HIGH' => ['High', 'warning'], 'URGENT' => ['Urgent', 'danger'],
            ],
            'ownership_type' => ['INDIVIDUAL' => 'Individual', 'JOINT' => 'Joint', 'COMPANY' => 'Company', 'TRUST' => 'Trust / Society'],
            'road_type' => ['TAR' => 'Tar Road', 'CONCRETE' => 'Concrete Road', 'MUD' => 'Mud Road', 'OTHER' => 'Other'],
            'road_width_unit' => ['FEET' => 'Feet', 'METRE' => 'Metres'],
            'built_up_unit' => ['SQFT' => 'Sq.ft', 'SQM' => 'Sq.m'],
            'furnishing' => ['FURNISHED' => 'Furnished', 'SEMI_FURNISHED' => 'Semi-furnished', 'UNFURNISHED' => 'Unfurnished'],
            'construction_status' => ['READY' => 'Ready to Move', 'UNDER_CONSTRUCTION' => 'Under Construction'],
            'price_type' => ['TOTAL' => 'Total', 'PER_SQFT' => 'Per Sq.ft', 'PER_CENT' => 'Per Cent', 'PER_ACRE' => 'Per Acre', 'PER_MONTH' => 'Per Month'],
            'contact_relationship' => ['OWNER' => 'Owner', 'AGENT' => 'Agent', 'BROKER' => 'Broker', 'AUTHORIZED' => 'Authorized Person'],
            'payment_status' => ['PENDING' => ['Pending', 'warning'], 'PARTIAL' => ['Partially Paid', 'info'], 'PAID' => ['Fully Paid', 'success']],
            'contact_time' => [
                'MORNING' => 'Morning (9 AM – 12 PM)', 'AFTERNOON' => 'Afternoon (12 PM – 4 PM)',
                'EVENING' => 'Evening (4 PM – 8 PM)', 'ANYTIME' => 'Anytime',
            ],
        ];

        foreach ($groups as $group => $options) {
            $sort = 0;
            foreach ($options as $code => $value) {
                [$label, $extra] = is_array($value) ? $value : [$value, null];
                MasterOption::firstOrCreate(['group' => $group, 'code' => $code], [
                    'label' => $label,
                    'factor' => is_numeric($extra) ? $extra : null,
                    'color' => is_string($extra) ? $extra : null,
                    'sort_order' => $sort++,
                ]);
            }
        }
    }

    private function amenities(): void
    {
        $amenities = [
            'Gated Community' => 'bi-shield-lock', 'Compound Wall' => 'bi-bricks', '24x7 Security' => 'bi-shield-check',
            'CCTV' => 'bi-camera-video', 'Power Backup' => 'bi-lightning-charge', 'Lift' => 'bi-arrow-down-up',
            'Car Parking' => 'bi-car-front', 'Swimming Pool' => 'bi-water', 'Gym' => 'bi-heart-pulse',
            'Children Play Area' => 'bi-balloon', 'Park / Garden' => 'bi-tree', 'Club House' => 'bi-house-heart',
            'Borewell' => 'bi-droplet', 'Corporation Water' => 'bi-droplet-half', 'Rainwater Harvesting' => 'bi-cloud-rain',
            'Street Lights' => 'bi-lightbulb', 'Near School' => 'bi-mortarboard', 'Near Hospital' => 'bi-hospital',
            'Near Bus Stop' => 'bi-bus-front', 'Near Railway Station' => 'bi-train-front',
        ];
        $sort = 0;
        foreach ($amenities as $name => $icon) {
            PropertyAmenity::firstOrCreate(['name' => $name], ['icon' => $icon, 'sort_order' => $sort++]);
        }
    }

    private function crmMasters(): void
    {
        $sort = 0;
        foreach (['WEBSITE' => 'Website', 'PHONE' => 'Phone Call', 'WHATSAPP' => 'WhatsApp', 'WALK_IN' => 'Walk-in',
            'REFERRAL' => 'Referral', 'SOCIAL_MEDIA' => 'Social Media', 'OTHER' => 'Other'] as $code => $name) {
            EnquirySource::firstOrCreate(['code' => $code], ['name' => $name, 'sort_order' => $sort++]);
        }

        $colors = [
            'NEW' => 'primary', 'PENDING_REVIEW' => 'warning', 'ASSIGNED' => 'info', 'CONTACTED' => 'info',
            'INTERESTED' => 'success', 'FOLLOW_UP' => 'warning', 'SITE_VISIT_SCHEDULED' => 'primary',
            'SITE_VISIT_COMPLETED' => 'primary', 'NEGOTIATION' => 'dark', 'WON' => 'success', 'LOST' => 'danger',
        ];
        foreach (EnquiryStatus::cases() as $i => $status) {
            EnquiryStatusMaster::firstOrCreate(['code' => $status->value], [
                'label' => $status->label(), 'color' => $colors[$status->value],
                'is_terminal' => $status->isTerminal(), 'is_system' => true, 'sort_order' => $i,
            ]);
        }

        $sort = 0;
        foreach (['PHONE_CALL' => ['Phone Call', 'bi-telephone'], 'WHATSAPP' => ['WhatsApp', 'bi-whatsapp'],
            'MEETING' => ['Meeting', 'bi-people'], 'SITE_VISIT' => ['Site Visit', 'bi-geo-alt'],
            'PRICE_DISCUSSION' => ['Price Discussion', 'bi-currency-rupee'], 'DOCUMENTATION' => ['Documentation', 'bi-file-earmark-text'],
            'EMAIL' => ['Email', 'bi-envelope']] as $code => [$name, $icon]) {
            FollowupType::firstOrCreate(['code' => $code], ['name' => $name, 'icon' => $icon, 'sort_order' => $sort++]);
        }

        $sort = 0;
        foreach ([
            'PRICE_HIGH' => 'Price too high', 'LOCATION' => 'Location not suitable', 'PROPERTY' => 'Property not suitable',
            'PURCHASED_OTHER' => 'Customer purchased another property', 'BUDGET' => 'Budget mismatch',
            'NOT_RESPONDING' => 'Customer not responding', 'LOAN' => 'Loan not approved',
            'CANCELLED' => 'Customer cancelled requirement', 'DUPLICATE' => 'Duplicate enquiry', 'OTHER' => 'Other',
        ] as $code => $name) {
            LostReason::firstOrCreate(['code' => $code], [
                'name' => $name, 'requires_details' => in_array($code, ['PURCHASED_OTHER', 'OTHER'], true), 'sort_order' => $sort++,
            ]);
        }
    }
}

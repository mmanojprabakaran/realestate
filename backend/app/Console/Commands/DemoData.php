<?php

namespace App\Console\Commands;

use App\Enums\UserStatus;
use App\Enums\UserType;
use App\Models\Location;
use App\Models\Property;
use App\Models\PropertyAmenity;
use App\Models\PropertyType;
use App\Models\Role;
use App\Models\User;
use App\Services\PropertyService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Sample listings for previewing the website. All demo listings belong to one demo seller account,
 * so `--remove` can take them all down again before going live.
 */
class DemoData extends Command
{
    protected $signature = 'realestate:demo-data {--remove : Unpublish and delete all demo listings and the demo seller}';

    protected $description = 'Create (or remove) sample properties with photos for test viewing';

    private const DEMO_SELLER_EMAIL = 'demo.seller@sanveen.local';

    public function handle(PropertyService $service): int
    {
        if ($this->option('remove')) {
            return $this->remove();
        }

        $admin = User::staff()->whereHas('roles', fn ($q) => $q->where('slug', User::SUPER_ADMIN))->orderBy('id')->first();
        if (! $admin) {
            $this->error('No super admin found. Run the database seeder first.');

            return self::FAILURE;
        }

        $seller = $this->demoSeller();
        $state = Location::ofType(Location::STATE)->where('name', 'Tamil Nadu')->first();
        $district = Location::ofType(Location::DISTRICT)->where('name', 'Coimbatore')->first();
        $amenityIds = PropertyAmenity::pluck('id', 'name');

        $created = 0;
        foreach ($this->listings() as $row) {
            if (Property::withTrashed()->where('seller_id', $seller->id)->where('title', $row['title'])->exists()) {
                continue;
            }
            $type = PropertyType::where('slug', $row['type'])->first();
            if (! $type) {
                $this->warn("Skipping \"{$row['title']}\": property type {$row['type']} not found.");

                continue;
            }

            $data = array_merge([
                'category_id' => $type->category_id,
                'type_id' => $type->id,
                'state_id' => $state?->id,
                'district_id' => $district?->id,
                'city_name' => 'Coimbatore',
                'contact_person' => $seller->name,
                'relationship' => 'OWNER',
                'contact_mobile' => $seller->mobile,
                'contact_email' => $seller->email,
                'preferred_contact_time' => 'ANYTIME',
                'authorization_confirmed' => true,
                'dtcp_approval' => 'NA', 'cmda_approval' => 'NA', 'rera_approval' => 'NA',
                'price_type' => 'TOTAL',
                'is_negotiable' => true,
                'amenities' => collect($row['amenity_names'] ?? [])->map(fn ($n) => $amenityIds[$n] ?? null)->filter()->values()->all(),
            ], collect($row)->except(['type', 'images', 'amenity_names', 'featured'])->all());

            $data['seller_id'] = $seller->id;
            $data['is_featured'] = $row['featured'] ?? false;

            $property = $service->create($admin, $data);
            $this->attachImages($property, $row['images'], $admin);
            $service->applyAdminAction($property, $admin, 'APPROVE_PUBLISH', 'Demo listing');
            $created++;
            $this->line("  + {$property->property_code}  {$property->title}");
        }

        $this->info("Created {$created} demo properties. Remove them anytime with: php artisan realestate:demo-data --remove");

        return self::SUCCESS;
    }

    private function remove(): int
    {
        $seller = User::withTrashed()->where('email', self::DEMO_SELLER_EMAIL)->first();
        if (! $seller) {
            $this->info('No demo data found.');

            return self::SUCCESS;
        }

        $count = 0;
        Property::withTrashed()->where('seller_id', $seller->id)->with('images')->get()->each(function (Property $p) use (&$count) {
            foreach ($p->images as $img) {
                Storage::disk($img->disk)->delete($img->path);
            }
            $p->images()->delete();
            $p->update(['publication_status' => 'UNPUBLISHED', 'is_featured' => false]);
            $p->delete();
            $count++;
        });
        $seller->update(['status' => UserStatus::BLOCKED, 'blocked_reason' => 'Demo account removed']);
        $seller->delete();

        $this->info("Removed {$count} demo properties and the demo seller account.");

        return self::SUCCESS;
    }

    private function demoSeller(): User
    {
        $seller = User::withTrashed()->where('email', self::DEMO_SELLER_EMAIL)->first();
        if ($seller) {
            if ($seller->trashed()) {
                $seller->restore();
            }
            $seller->update(['status' => UserStatus::ACTIVE, 'blocked_reason' => null]);

            return $seller;
        }

        $seller = User::create([
            'name' => 'Demo Seller',
            'mobile' => '9000000101',
            'email' => self::DEMO_SELLER_EMAIL,
            'password' => Str::password(20),
            'user_type' => UserType::SELLER,
            'status' => UserStatus::ACTIVE,
        ]);
        $seller->roles()->attach(Role::where('slug', Role::SELLER)->value('id'));
        $seller->sellerProfile()->create(['city' => 'Coimbatore', 'pincode' => '641001', 'verification_status' => 'VERIFIED', 'verified_at' => now()]);

        return $seller;
    }

    private static function sectionFor(string $name): string
    {
        return match (true) {
            str_starts_with($name, 'kitchen') => 'KITCHEN',
            str_starts_with($name, 'bedroom') => 'BEDROOM',
            str_starts_with($name, 'interior') => 'LIVING',
            str_starts_with($name, 'land'), str_starts_with($name, 'farm') => 'PLOT',
            default => 'EXTERIOR',
        };
    }

    private function attachImages(Property $property, array $names, User $actor): void
    {
        foreach ($names as $i => $name) {
            $source = public_path("images/demo/{$name}.jpg");
            if (! File::exists($source)) {
                continue;
            }
            $path = "properties/{$property->id}/images/{$name}.jpg";
            Storage::disk('public')->put($path, File::get($source));
            $property->images()->create([
                'kind' => $i === 0 ? 'MAIN' : 'GALLERY',
                'section' => $i === 0 ? null : self::sectionFor($name),
                'disk' => 'public',
                'path' => $path,
                'original_name' => "{$name}.jpg",
                'mime_type' => 'image/jpeg',
                'size_kb' => (int) ceil(File::size($source) / 1024),
                'sort_order' => $i,
                'uploaded_by' => $actor->id,
            ]);
        }
    }

    private function listings(): array
    {
        return [
            [
                'title' => 'DTCP Approved Plots near GKD School, Periyanaickenpalayam',
                'type' => 'residential-plot', 'listing_type' => 'SALE', 'featured' => true,
                'description' => "Low budget, DTCP approved residential plots just minutes from GKD School in Periyanaickenpalayam.\n\nClear title with patta, 30 ft tar road access, EB and water connection available. Ideal for building your own home or as a long-term investment in a fast-growing part of Coimbatore. Easy bank loan options available.",
                'locality_name' => 'Periyanaickenpalayam', 'landmark' => 'Near GKD School', 'pincode' => '641020',
                'latitude' => 11.1530, 'longitude' => 76.9460,
                'land_area' => 5, 'land_area_unit' => 'CENT', 'plot_length' => 50, 'plot_width' => 43.5, 'facing' => 'EAST',
                'road_width' => 30, 'road_width_unit' => 'FEET', 'road_type' => 'TAR', 'dtcp_approval' => 'YES',
                'patta_available' => true, 'water_available' => true, 'electricity_available' => true,
                'expected_price' => 1250000,
                'images' => ['land-2', 'land-1'],
                'amenity_names' => ['Compound Wall', 'Street Lights', 'Near School', 'Near Bus Stop'],
            ],
            [
                'title' => '3 BHK Independent House in Thudiyalur',
                'type' => 'independent-house', 'listing_type' => 'SALE', 'featured' => true,
                'description' => "Spacious 3 bedroom independent house on a 4 cent plot in a quiet residential street in Thudiyalur.\n\nVastu-compliant, north facing, with modular kitchen, covered car parking and a terrace garden. Walking distance to schools, supermarkets and the Mettupalayam main road.",
                'locality_name' => 'Thudiyalur', 'landmark' => 'Off Mettupalayam Road', 'pincode' => '641034',
                'latitude' => 11.0800, 'longitude' => 76.9400,
                'land_area' => 4, 'land_area_unit' => 'CENT', 'facing' => 'NORTH', 'road_width' => 25, 'road_type' => 'TAR',
                'built_up_area' => 1450, 'bedrooms' => 3, 'bathrooms' => 3, 'parking' => 1, 'total_floors' => 2,
                'furnishing_status' => 'SEMI_FURNISHED', 'construction_status' => 'READY', 'property_age' => 3,
                'patta_available' => true, 'water_available' => true, 'electricity_available' => true, 'drainage_available' => true,
                'expected_price' => 7800000,
                'images' => ['house-2', 'interior-1', 'kitchen-1', 'bedroom-1'],
                'amenity_names' => ['Car Parking', 'Borewell', 'Corporation Water', 'Near School', 'Near Hospital'],
            ],
            [
                'title' => 'Luxury 4 BHK Villa with Garden, Saravanampatti',
                'type' => 'villa', 'listing_type' => 'SALE', 'featured' => true,
                'description' => "Premium 4 BHK villa in a gated community at Saravanampatti, close to the IT corridor.\n\nDouble-height living room, Italian marble flooring, landscaped garden, private terrace and two covered car parks. Clubhouse, swimming pool and 24×7 security.",
                'locality_name' => 'Saravanampatti', 'landmark' => 'Near KCT Tech Park', 'pincode' => '641035',
                'latitude' => 11.0780, 'longitude' => 77.0020,
                'land_area' => 6, 'land_area_unit' => 'CENT', 'facing' => 'EAST', 'road_width' => 40, 'road_type' => 'TAR',
                'built_up_area' => 3200, 'bedrooms' => 4, 'bathrooms' => 5, 'balconies' => 2, 'parking' => 2, 'total_floors' => 2,
                'furnishing_status' => 'FURNISHED', 'construction_status' => 'READY', 'property_age' => 1, 'rera_approval' => 'YES', 'rera_number' => 'TN/11/Building/0123/2025',
                'water_available' => true, 'electricity_available' => true, 'drainage_available' => true,
                'expected_price' => 16500000,
                'images' => ['villa-1', 'interior-4', 'bedroom-1', 'interior-3', 'kitchen-1'],
                'amenity_names' => ['Gated Community', '24x7 Security', 'CCTV', 'Swimming Pool', 'Gym', 'Club House', 'Power Backup', 'Car Parking'],
            ],
            [
                'title' => 'Budget 2 BHK House, Periyanaickenpalayam',
                'type' => 'independent-house', 'listing_type' => 'SALE', 'featured' => true,
                'description' => "Affordable 2 BHK ready-to-move house in Periyanaickenpalayam, ideal for first-time buyers.\n\nGood ventilation, borewell water, close to GKD School, bus stop and the main market.",
                'locality_name' => 'Periyanaickenpalayam', 'landmark' => 'Near Bus Stand', 'pincode' => '641020',
                'latitude' => 11.1560, 'longitude' => 76.9490,
                'land_area' => 3, 'land_area_unit' => 'CENT', 'facing' => 'WEST', 'road_width' => 20, 'road_type' => 'CONCRETE',
                'built_up_area' => 950, 'bedrooms' => 2, 'bathrooms' => 2, 'parking' => 1, 'total_floors' => 1,
                'furnishing_status' => 'UNFURNISHED', 'construction_status' => 'READY', 'property_age' => 6,
                'patta_available' => true, 'water_available' => true, 'electricity_available' => true,
                'expected_price' => 4200000,
                'images' => ['house-6', 'interior-2'],
                'amenity_names' => ['Borewell', 'Near School', 'Near Bus Stop'],
            ],
            [
                'title' => 'Modern 3 BHK Villa in Vadavalli',
                'type' => 'villa', 'listing_type' => 'SALE',
                'description' => "Contemporary villa with open-plan living and dining, large windows and a sit-out facing the Western Ghats.\n\nLocated in a peaceful layout in Vadavalli with easy access to Maruthamalai Road.",
                'locality_name' => 'Vadavalli', 'landmark' => 'Maruthamalai Road', 'pincode' => '641041',
                'latitude' => 11.0250, 'longitude' => 76.9030,
                'land_area' => 5, 'land_area_unit' => 'CENT', 'facing' => 'NORTH_EAST', 'road_width' => 30, 'road_type' => 'TAR',
                'built_up_area' => 2100, 'bedrooms' => 3, 'bathrooms' => 3, 'parking' => 2, 'total_floors' => 2,
                'furnishing_status' => 'SEMI_FURNISHED', 'construction_status' => 'READY', 'property_age' => 2,
                'water_available' => true, 'electricity_available' => true, 'drainage_available' => true,
                'expected_price' => 11000000,
                'images' => ['house-1', 'house-4', 'interior-1'],
                'amenity_names' => ['Compound Wall', 'Car Parking', 'Park / Garden', 'Rainwater Harvesting'],
            ],
            [
                'title' => 'Duplex House with Terrace, Ganapathy',
                'type' => 'independent-house', 'listing_type' => 'SALE',
                'description' => 'Well-maintained duplex house in the heart of Ganapathy, close to Gandhipuram and the railway station. Separate entrance for the first floor — suitable for rental income.',
                'locality_name' => 'Ganapathy', 'pincode' => '641006',
                'latitude' => 11.0370, 'longitude' => 76.9800,
                'land_area' => 3.5, 'land_area_unit' => 'CENT', 'facing' => 'SOUTH', 'road_width' => 25, 'road_type' => 'TAR',
                'built_up_area' => 1800, 'bedrooms' => 4, 'bathrooms' => 3, 'parking' => 1, 'total_floors' => 2,
                'furnishing_status' => 'UNFURNISHED', 'construction_status' => 'READY', 'property_age' => 8,
                'water_available' => true, 'electricity_available' => true, 'drainage_available' => true,
                'expected_price' => 8900000,
                'images' => ['house-3', 'house-5', 'interior-3'],
                'amenity_names' => ['Corporation Water', 'Near Railway Station', 'Near Hospital'],
            ],
            [
                'title' => '2 BHK Apartment for Rent, Peelamedu',
                'type' => 'apartment-flat', 'listing_type' => 'RENT',
                'description' => 'Semi-furnished 2 BHK apartment on the 3rd floor with lift, covered parking and power backup. Close to PSG Tech, hospitals and Avinashi Road. Family preferred.',
                'locality_name' => 'Peelamedu', 'landmark' => 'Near PSG Tech', 'pincode' => '641004',
                'latitude' => 11.0270, 'longitude' => 77.0080,
                'built_up_area' => 1100, 'bedrooms' => 2, 'bathrooms' => 2, 'balconies' => 1, 'parking' => 1, 'total_floors' => 5, 'has_lift' => true,
                'furnishing_status' => 'SEMI_FURNISHED', 'construction_status' => 'READY', 'property_age' => 4,
                'expected_price' => 18000, 'price_type' => 'PER_MONTH', 'monthly_rent' => 18000, 'advance_amount' => 100000, 'maintenance_charges' => 1500,
                'images' => ['apartment-1', 'interior-2', 'kitchen-1'],
                'amenity_names' => ['Lift', 'Power Backup', 'Car Parking', 'CCTV', '24x7 Security'],
            ],
            [
                'title' => 'Ground Floor Showroom for Lease, Gandhipuram',
                'type' => 'shop-showroom', 'listing_type' => 'LEASE',
                'description' => 'Prime 1,200 sq.ft ground-floor showroom on a busy commercial street in Gandhipuram, with glass frontage and wide road visibility. Suitable for retail, textiles or electronics.',
                'locality_name' => 'Gandhipuram', 'landmark' => 'Cross Cut Road', 'pincode' => '641012',
                'latitude' => 11.0170, 'longitude' => 76.9680,
                'built_up_area' => 1200, 'bathrooms' => 1, 'total_floors' => 1,
                'furnishing_status' => 'UNFURNISHED', 'construction_status' => 'READY', 'property_age' => 10,
                'expected_price' => 45000, 'price_type' => 'PER_MONTH', 'monthly_rent' => 45000, 'advance_amount' => 500000,
                'images' => ['shop-1'],
                'amenity_names' => ['Power Backup', 'CCTV', 'Near Bus Stop'],
            ],
            [
                'title' => 'Furnished Office Space for Rent, RS Puram',
                'type' => 'office-space', 'listing_type' => 'RENT',
                'description' => 'Ready-to-use 1,600 sq.ft office with 20 workstations, 2 cabins, a conference room and pantry. Lift, power backup and visitor parking available.',
                'locality_name' => 'RS Puram', 'landmark' => 'DB Road', 'pincode' => '641002',
                'latitude' => 11.0080, 'longitude' => 76.9500,
                'built_up_area' => 1600, 'bathrooms' => 2, 'parking' => 3, 'total_floors' => 4, 'has_lift' => true,
                'furnishing_status' => 'FURNISHED', 'construction_status' => 'READY', 'property_age' => 5,
                'expected_price' => 60000, 'price_type' => 'PER_MONTH', 'monthly_rent' => 60000, 'advance_amount' => 600000, 'maintenance_charges' => 4000,
                'images' => ['office-2', 'office-1'],
                'amenity_names' => ['Lift', 'Power Backup', 'Car Parking', 'CCTV'],
            ],
            [
                'title' => '2.5 Acre Agricultural Land near Karamadai',
                'type' => 'agricultural-land', 'listing_type' => 'SALE',
                'description' => "Fertile red-soil agricultural land with an open well and borewell, near Karamadai on the Mettupalayam side.\n\nGood road access, EB service connection and a scenic view of the hills. Suitable for farming or a weekend farm house.",
                'locality_name' => 'Karamadai', 'pincode' => '641104',
                'latitude' => 11.2410, 'longitude' => 76.9590,
                'land_area' => 2.5, 'land_area_unit' => 'ACRE', 'facing' => 'EAST', 'road_width' => 20, 'road_type' => 'TAR',
                'patta_available' => true, 'water_available' => true, 'electricity_available' => true,
                'expected_price' => 5500000, 'price_type' => 'TOTAL',
                'images' => ['farm-1', 'land-1'],
                'amenity_names' => ['Borewell'],
            ],
            [
                'title' => '5 Acre Coconut Grove, Pollachi',
                'type' => 'coconut-mango-grove', 'listing_type' => 'SALE',
                'description' => 'Well-maintained 5 acre coconut grove with around 350 yielding trees, drip irrigation, a farm store room and borewell. Regular income from coconut sales.',
                'locality_name' => 'Pollachi', 'pincode' => '642001', 'city_name' => 'Pollachi',
                'latitude' => 10.6590, 'longitude' => 77.0080,
                'land_area' => 5, 'land_area_unit' => 'ACRE', 'road_width' => 18, 'road_type' => 'MUD',
                'patta_available' => true, 'water_available' => true, 'electricity_available' => true,
                'expected_price' => 12000000,
                'images' => ['land-2', 'farm-1'],
                'amenity_names' => ['Borewell'],
            ],
            [
                'title' => 'Warehouse / Godown for Lease, Kaniyur',
                'type' => 'warehouse-godown', 'listing_type' => 'LEASE',
                'description' => '12,000 sq.ft warehouse with 30 ft height, loading dock and truck access, close to the Coimbatore–Tiruppur highway. Ideal for logistics and storage.',
                'locality_name' => 'Kaniyur', 'landmark' => 'Near L&T Bypass', 'pincode' => '641659',
                'latitude' => 11.0960, 'longitude' => 77.1530,
                'land_area' => 1, 'land_area_unit' => 'ACRE', 'built_up_area' => 12000, 'road_width' => 60, 'road_type' => 'TAR',
                'construction_status' => 'READY', 'property_age' => 7, 'electricity_available' => true, 'water_available' => true,
                'expected_price' => 240000, 'price_type' => 'PER_MONTH', 'monthly_rent' => 240000, 'advance_amount' => 1500000,
                'images' => ['warehouse-1'],
                'amenity_names' => ['Compound Wall', '24x7 Security', 'CCTV', 'Power Backup'],
            ],
            [
                'title' => 'Residential Plot in Gated Layout, Kovaipudur',
                'type' => 'residential-plot', 'listing_type' => 'SALE',
                'description' => 'Corner plot in a gated layout at Kovaipudur with tar roads, street lights, park and 24×7 security. Pleasant climate and hill views.',
                'locality_name' => 'Kovaipudur', 'pincode' => '641042',
                'latitude' => 10.9450, 'longitude' => 76.9330,
                'land_area' => 6, 'land_area_unit' => 'CENT', 'facing' => 'NORTH', 'road_width' => 30, 'road_type' => 'TAR', 'is_corner_plot' => true,
                'dtcp_approval' => 'YES', 'patta_available' => true, 'water_available' => true, 'electricity_available' => true, 'drainage_available' => true,
                'expected_price' => 2800000,
                'images' => ['land-1', 'land-2'],
                'amenity_names' => ['Gated Community', 'Street Lights', 'Park / Garden', '24x7 Security'],
            ],
        ];
    }
}

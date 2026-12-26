<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('properties', function (Blueprint $table) {
            $table->id();
            $table->string('property_code', 20)->nullable()->unique();
            $table->foreignId('seller_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('category_id')->constrained('property_categories')->restrictOnDelete();
            $table->foreignId('type_id')->constrained('property_types')->restrictOnDelete();

            // A. Basic details
            $table->string('title', 200);
            $table->string('slug', 230)->unique();
            $table->string('listing_type', 20)->index(); // SALE | RENT | LEASE
            $table->string('ownership_type', 30)->nullable();
            $table->longText('description')->nullable();

            // Three independent status dimensions. Public visibility requires
            // status=APPROVED, publication_status=PUBLISHED and availability AVAILABLE/UNDER_NEGOTIATION.
            $table->string('status', 30)->default('DRAFT')->index();
            $table->string('publication_status', 20)->default('UNPUBLISHED')->index();
            $table->string('availability_status', 30)->default('AVAILABLE')->index();

            // C. Land and plot
            $table->decimal('land_area', 14, 3)->nullable();
            $table->string('land_area_unit', 20)->nullable();
            // Normalised to sq.ft so searches across units are comparable.
            $table->decimal('land_area_sqft', 16, 3)->nullable()->index();
            $table->decimal('plot_length', 10, 2)->nullable();
            $table->decimal('plot_width', 10, 2)->nullable();
            $table->string('facing', 20)->nullable()->index();
            $table->decimal('road_width', 8, 2)->nullable();
            $table->string('road_width_unit', 10)->nullable();
            $table->string('road_type', 30)->nullable();
            $table->boolean('is_corner_plot')->default(false);
            $table->string('dtcp_approval', 5)->default('NA'); // YES | NO | NA
            $table->string('cmda_approval', 5)->default('NA');
            $table->string('rera_approval', 5)->default('NA');
            $table->string('rera_number', 60)->nullable();
            $table->boolean('patta_available')->default(false);
            $table->string('survey_number', 60)->nullable();
            $table->string('subdivision_number', 60)->nullable();
            $table->text('boundary_details')->nullable();
            $table->boolean('water_available')->default(false);
            $table->boolean('electricity_available')->default(false);
            $table->boolean('drainage_available')->default(false);

            // D. Building
            $table->decimal('built_up_area', 12, 2)->nullable();
            $table->string('built_up_area_unit', 10)->nullable();
            $table->decimal('carpet_area', 12, 2)->nullable();
            $table->unsignedSmallInteger('total_floors')->nullable();
            $table->unsignedTinyInteger('bedrooms')->nullable()->index();
            $table->unsignedTinyInteger('bathrooms')->nullable();
            $table->unsignedTinyInteger('balconies')->nullable();
            $table->unsignedTinyInteger('parking')->nullable();
            $table->string('furnishing_status', 30)->nullable();
            $table->unsignedSmallInteger('property_age')->nullable();
            $table->string('construction_status', 30)->nullable();
            $table->boolean('has_lift')->default(false);

            // E. Pricing
            $table->decimal('expected_price', 15, 2)->nullable()->index();
            $table->string('price_type', 20)->default('TOTAL');
            $table->boolean('is_negotiable')->default(false);
            $table->decimal('monthly_rent', 12, 2)->nullable();
            $table->decimal('advance_amount', 15, 2)->nullable();
            $table->decimal('maintenance_charges', 12, 2)->nullable();
            $table->decimal('brokerage', 12, 2)->nullable();
            $table->decimal('other_charges', 12, 2)->nullable();
            $table->text('price_description')->nullable();

            // Workflow / admin-only fields
            $table->boolean('is_featured')->default(false)->index();
            $table->string('verification_flag', 20)->default('PENDING'); // PENDING | VERIFIED | INCOMPLETE | QUESTIONABLE
            $table->text('verification_notes')->nullable();
            $table->text('admin_remarks')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->text('change_request_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('publish_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);

            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['status', 'publication_status', 'availability_status'], 'properties_visibility_idx');
            $table->index(['category_id', 'type_id']);
            $table->index(['seller_id', 'status']);
        });

        Schema::create('property_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('country_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('state_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('district_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('city_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->foreignId('locality_id')->nullable()->constrained('locations')->nullOnDelete();
            // Free-text values when the master does not yet contain the city/locality.
            $table->string('city_name', 120)->nullable()->index();
            $table->string('locality_name', 150)->nullable()->index();
            $table->string('street_address', 300)->nullable();
            $table->string('landmark', 200)->nullable();
            $table->string('pincode', 10)->nullable()->index();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('map_link', 500)->nullable();
            $table->timestamps();
            $table->index(['state_id', 'district_id', 'city_id']);
        });

        // Private seller contact information — never exposed publicly.
        Schema::create('property_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('contact_person', 150);
            $table->string('relationship', 30); // OWNER | AGENT | BROKER | AUTHORIZED
            $table->string('contact_mobile', 20);
            $table->string('alternate_mobile', 20)->nullable();
            $table->string('contact_email', 191)->nullable();
            $table->string('preferred_contact_time', 100)->nullable();
            $table->timestamp('authorization_confirmed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('property_amenity_mapping', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('amenity_id')->constrained('property_amenities')->restrictOnDelete();
            $table->unique(['property_id', 'amenity_id']);
        });

        // Public media on the "public" disk. kind: MAIN | GALLERY | FLOOR_PLAN | SITE_PLAN
        Schema::create('property_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 20)->default('GALLERY');
            $table->string('disk', 20)->default('public');
            $table->string('path', 500);
            $table->string('original_name', 255)->nullable();
            $table->string('mime_type', 100)->nullable();
            $table->unsignedInteger('size_kb')->nullable();
            $table->string('caption', 200)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['property_id', 'kind', 'sort_order']);
        });

        Schema::create('property_videos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('source', 20)->default('UPLOAD'); // UPLOAD | YOUTUBE | URL
            $table->string('disk', 20)->nullable();
            $table->string('path', 500)->nullable();
            $table->string('url', 500)->nullable();
            $table->string('title', 200)->nullable();
            $table->unsignedInteger('size_kb')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        // Private documents on the non-public "local" disk; served only through authorised controllers.
        Schema::create('property_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('document_type', 30); // PATTA | EC | APPROVAL | OWNERSHIP | OTHER
            $table->string('disk', 20)->default('local');
            $table->string('path', 500);
            $table->string('original_name', 255);
            $table->string('mime_type', 100);
            $table->unsignedInteger('size_kb');
            $table->string('checksum', 64)->nullable();
            $table->string('verification_status', 20)->default('PENDING'); // PENDING | VERIFIED | REJECTED | QUESTIONABLE
            $table->text('verification_remarks')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['property_id', 'document_type']);
        });

        Schema::create('property_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('action', 30); // APPROVE | APPROVE_PUBLISH | APPROVE_SCHEDULE | REJECT | REQUEST_CHANGES | SUSPEND | ARCHIVE | ...
            $table->text('remarks')->nullable();
            $table->string('previous_status', 30)->nullable();
            $table->string('new_status', 30)->nullable();
            $table->string('previous_publication_status', 20)->nullable();
            $table->string('new_publication_status', 20)->nullable();
            $table->foreignId('acted_by')->constrained('users')->restrictOnDelete();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['property_id', 'created_at']);
        });

        Schema::create('property_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->string('field', 30); // status | publication_status | availability_status
            $table->string('from_value', 30)->nullable();
            $table->string('to_value', 30);
            $table->text('remarks')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['property_id', 'created_at']);
        });

        Schema::create('property_favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['user_id', 'property_id']);
        });

        // Seller-initiated requests that need admin confirmation (mark sold, unavailable, update).
        Schema::create('property_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('property_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users')->restrictOnDelete();
            $table->string('request_type', 30); // MARK_SOLD | MARK_RENTED | MARK_UNAVAILABLE | UPDATE
            $table->text('message')->nullable();
            $table->string('status', 20)->default('PENDING')->index(); // PENDING | APPROVED | REJECTED
            $table->text('admin_remarks')->nullable();
            $table->foreignId('handled_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('handled_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'property_requests', 'property_favorites', 'property_status_history', 'property_approvals',
            'property_documents', 'property_videos', 'property_images', 'property_amenity_mapping',
            'property_contacts', 'property_locations', 'properties',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

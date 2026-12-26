<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Single hierarchical table: COUNTRY > STATE > DISTRICT > CITY > LOCALITY.
        Schema::create('locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('locations')->restrictOnDelete();
            $table->string('type', 20);
            $table->string('name', 150);
            $table->string('code', 20)->nullable();
            $table->string('pincode', 10)->nullable();
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->boolean('is_popular')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['parent_id', 'type', 'name']);
            $table->index(['type', 'is_active']);
        });

        Schema::create('property_categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->string('icon', 60)->nullable();
            $table->string('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('property_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('property_categories')->restrictOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            // Drive conditional sections of the property form.
            $table->boolean('has_land_details')->default(true);
            $table->boolean('has_building_details')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('property_amenities', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->unique();
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        // Small configurable lists: listing types, area units, facing, approval types,
        // priorities, ownership types, road types, furnishing, construction status, etc.
        Schema::create('master_options', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50);
            $table->string('code', 50);
            $table->string('label', 120);
            $table->decimal('factor', 18, 6)->nullable(); // e.g. area unit -> sq.ft conversion
            $table->string('color', 20)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['group', 'code']);
            $table->index(['group', 'is_active', 'sort_order']);
        });

        Schema::create('enquiry_sources', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('enquiry_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('code', 40)->unique();
            $table->string('label', 100);
            $table->string('color', 20)->default('secondary');
            $table->boolean('is_terminal')->default(false);
            $table->boolean('is_system')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('followup_types', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('code', 50)->unique();
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('lost_reasons', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('code', 50)->unique();
            $table->boolean('requires_details')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('system_settings', function (Blueprint $table) {
            $table->id();
            $table->string('group', 50); // website | application | smtp | sms | firebase
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->string('type', 20)->default('string'); // string | text | bool | int | json | image | secret
            // Secret values are stored encrypted with APP_KEY.
            $table->boolean('is_encrypted')->default(false);
            $table->boolean('is_public')->default(false);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('group');
        });

        Schema::create('social_media_links', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 50)->unique();
            $table->string('url', 500);
            $table->string('icon', 60)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_templates', function (Blueprint $table) {
            $table->id();
            $table->string('event', 80);
            $table->string('channel', 20); // IN_APP | PUSH | EMAIL | SMS | WHATSAPP
            $table->string('subject')->nullable();
            $table->string('title', 191);
            $table->text('body');
            $table->string('placeholders')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['event', 'channel']);
        });

        Schema::create('cms_pages', function (Blueprint $table) {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 191);
            $table->longText('content')->nullable();
            $table->string('meta_title', 191)->nullable();
            $table->string('meta_description', 300)->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table) {
            $table->id();
            $table->string('question', 300);
            $table->text('answer');
            $table->string('audience', 20)->default('ALL'); // ALL | BUYER | SELLER
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $table) {
            $table->id();
            $table->string('customer_name', 150);
            $table->string('designation', 150)->nullable();
            $table->string('location', 150)->nullable();
            $table->text('message');
            $table->unsignedTinyInteger('rating')->default(5);
            $table->string('photo_path')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach ([
            'testimonials', 'faqs', 'cms_pages', 'notification_templates', 'social_media_links',
            'system_settings', 'lost_reasons', 'followup_types', 'enquiry_statuses', 'enquiry_sources',
            'master_options', 'property_amenities', 'property_types', 'property_categories', 'locations',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

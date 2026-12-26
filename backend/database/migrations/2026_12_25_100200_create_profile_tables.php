<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('buyer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('address', 500)->nullable();
            $table->string('city', 100);
            $table->foreignId('state_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('pincode', 10)->nullable();
            $table->json('preferences')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('seller_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('address', 500)->nullable();
            $table->string('city', 100);
            $table->foreignId('state_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->string('pincode', 10);
            // UNVERIFIED | VERIFIED | FLAGGED
            $table->string('verification_status', 20)->default('UNVERIFIED')->index();
            $table->text('verification_remarks')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('terms_accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('employee_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('employee_code', 30)->unique();
            $table->string('designation', 100)->nullable();
            $table->string('department', 100)->nullable();
            $table->string('address', 500)->nullable();
            $table->date('joining_date')->nullable();
            // Reporting manager — drives "managers see their team" visibility.
            $table->foreignId('manager_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('max_open_enquiries')->nullable();
            $table->timestamps();
            $table->index('manager_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_profiles');
        Schema::dropIfExists('seller_profiles');
        Schema::dropIfExists('buyer_profiles');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->string('enquiry_number', 30)->unique();
            $table->foreignId('property_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            // Snapshot of buyer contact at enquiry time.
            $table->string('buyer_name', 150);
            $table->string('buyer_mobile', 20);
            $table->string('buyer_email', 191)->nullable();
            $table->string('enquiry_type', 20); // PURCHASE | RENT | LEASE
            $table->decimal('budget', 15, 2)->nullable();
            $table->string('interested_area', 200)->nullable();
            $table->text('message')->nullable();
            $table->string('preferred_contact_time', 50)->nullable();
            $table->date('preferred_contact_date')->nullable();
            $table->foreignId('source_id')->nullable()->constrained('enquiry_sources')->nullOnDelete();
            $table->string('status', 40)->default('NEW')->index();
            $table->string('priority', 20)->default('MEDIUM')->index();
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->timestamp('last_contacted_at')->nullable();
            $table->timestamp('next_followup_at')->nullable()->index();
            $table->boolean('is_duplicate')->default(false);
            $table->foreignId('duplicate_of_id')->nullable()->constrained('enquiries')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('reopen_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['assigned_to', 'status']);
            $table->index(['buyer_id', 'property_id']);
            $table->index('created_at');
        });

        Schema::create('enquiry_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('assigned_at');
            $table->text('remarks')->nullable();
            $table->boolean('is_current')->default(true);
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
            $table->index(['enquiry_id', 'is_current']);
            $table->index(['employee_id', 'is_current']);
        });

        Schema::create('enquiry_status_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->string('from_status', 40)->nullable();
            $table->string('to_status', 40);
            $table->text('remarks')->nullable();
            $table->foreignId('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['enquiry_id', 'created_at']);
        });

        // Append-only CRM timeline. Rows are never updated or deleted by the application.
        Schema::create('enquiry_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->string('activity_type', 20); // CALL | WHATSAPP | SMS | EMAIL | MEETING | SITE_VISIT | STATUS | ASSIGNMENT | OTHER
            $table->dateTime('activity_at');
            $table->string('contact_person', 150)->nullable();
            $table->string('call_outcome', 30)->nullable();
            $table->text('customer_feedback')->nullable();
            $table->text('customer_requirements')->nullable();
            $table->decimal('discussed_budget', 15, 2)->nullable();
            $table->foreignId('discussed_property_id')->nullable()->constrained('properties')->nullOnDelete();
            $table->text('internal_remarks')->nullable();
            $table->dateTime('next_followup_at')->nullable();
            $table->text('next_followup_notes')->nullable();
            $table->boolean('is_system')->default(false);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['enquiry_id', 'activity_at']);
        });

        Schema::create('followups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('followup_type_id')->nullable()->constrained('followup_types')->nullOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->text('description')->nullable();
            $table->text('previous_discussion')->nullable();
            $table->string('expected_action', 300)->nullable();
            $table->string('priority', 20)->default('MEDIUM');
            $table->string('status', 20)->default('PENDING')->index(); // PENDING | COMPLETED | RESCHEDULED | CANCELLED
            $table->text('completion_remarks')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('cancel_reason')->nullable();
            // Rescheduling closes this row and creates a new one pointing back here.
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('followups')->nullOnDelete();
            $table->timestamp('day_reminder_sent_at')->nullable();
            $table->timestamp('due_reminder_sent_at')->nullable();
            $table->timestamp('overdue_notified_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'status', 'scheduled_at']);
        });

        Schema::create('site_visits', function (Blueprint $table) {
            $table->id();
            $table->string('visit_code', 30)->unique();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('property_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained('users')->restrictOnDelete();
            $table->dateTime('scheduled_at')->index();
            $table->string('meeting_location', 300)->nullable();
            $table->string('status', 20)->default('SCHEDULED')->index(); // SCHEDULED | COMPLETED | CANCELLED | RESCHEDULED
            $table->text('customer_feedback')->nullable();
            $table->text('employee_remarks')->nullable();
            $table->string('next_action', 300)->nullable();
            $table->dateTime('next_followup_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('rescheduled_from_id')->nullable()->constrained('site_visits')->nullOnDelete();
            $table->timestamp('reminder_sent_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['employee_id', 'status', 'scheduled_at']);
        });

        // Won and lost closure records. Reopening deactivates the row instead of deleting it.
        Schema::create('deal_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->restrictOnDelete();
            $table->string('outcome', 10)->index(); // WON | LOST
            $table->foreignId('property_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('buyer_id')->constrained('users')->restrictOnDelete();
            // WON
            $table->decimal('final_price', 15, 2)->nullable();
            $table->text('negotiation_details')->nullable();
            $table->decimal('booking_amount', 15, 2)->nullable();
            $table->date('booking_date')->nullable();
            $table->date('closure_date');
            $table->string('payment_status', 20)->nullable(); // PENDING | PARTIAL | PAID
            $table->decimal('commission_amount', 15, 2)->nullable();
            // LOST
            $table->foreignId('lost_reason_id')->nullable()->constrained('lost_reasons')->nullOnDelete();
            $table->text('competitor_details')->nullable();
            $table->text('customer_feedback')->nullable();
            $table->text('final_discussion')->nullable();
            // Common
            $table->text('remarks')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('closed_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('reopened_at')->nullable();
            $table->foreignId('reopened_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('reopen_reason')->nullable();
            $table->timestamps();
            $table->index(['outcome', 'closure_date']);
            $table->index(['enquiry_id', 'is_active']);
        });

        Schema::create('deal_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('deal_closure_id')->constrained()->cascadeOnDelete();
            $table->string('payment_type', 20); // BOOKING | INSTALMENT | FINAL | COMMISSION
            $table->decimal('amount', 15, 2);
            $table->date('payment_date');
            $table->string('payment_mode', 30)->nullable();
            $table->string('reference_number', 100)->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        foreach ([
            'deal_payments', 'deal_closures', 'site_visits', 'followups',
            'enquiry_activities', 'enquiry_status_history', 'enquiry_assignments', 'enquiries',
        ] as $table) {
            Schema::dropIfExists($table);
        }
    }
};

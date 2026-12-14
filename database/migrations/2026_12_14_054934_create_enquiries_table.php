<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('enquiries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Basic information
            $table->string('customer_name');
            $table->string('customer_email')->nullable();
            $table->string('mobile', 20)->nullable();
            $table->boolean('mobile_withheld')->default(false);
            $table->string('alternate_mobile', 20)->nullable();
            $table->string('guardian_mobile', 20)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('enquiry_date');
            $table->string('client_rep');
            $table->string('gender', 16);
            $table->text('address')->nullable();
            $table->string('company_name')->nullable();
            $table->string('gst_number', 15)->nullable();
            $table->text('aadhaar_number')->nullable();
            $table->text('pan_number')->nullable();

            // Lead source & assignment
            $table->string('source_promotion', 32);
            $table->string('source_enquiry', 32);
            $table->string('primary_tag', 32)->nullable();
            $table->string('secondary_tag', 32)->nullable();
            $table->string('assigned_trainer')->nullable();
            $table->string('followup_stage', 32)->nullable();

            // Referral & remarks
            $table->text('remarks')->nullable();
            $table->string('referred_by_name')->nullable();
            $table->string('referred_member_code', 32)->nullable();
            $table->string('third_party_referral_name')->nullable();

            // Interests & employment
            $table->string('employment_status', 32)->nullable();
            $table->string('occupation')->nullable();
            $table->json('interested_in')->nullable();

            // Location
            $table->string('city')->nullable();
            $table->string('state')->nullable();
            $table->string('country')->nullable();
            $table->string('pincode', 10)->nullable();

            // Emergency contact
            $table->string('guardian_name')->nullable();
            $table->string('guardian_email')->nullable();
            $table->string('guardian_relation', 32)->nullable();

            $table->string('status', 16)->default('open')->index();
            $table->timestamps();

            $table->index(['branch_id', 'enquiry_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('enquiries');
    }
};

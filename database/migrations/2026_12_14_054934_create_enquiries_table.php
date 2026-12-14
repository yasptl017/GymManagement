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
            $table->string('customer_first_name', 200);
            $table->string('customer_last_name', 200)->nullable();
            $table->string('customer_email', 200)->nullable();
            $table->string('country_code', 5)->default('+91');
            $table->string('mobile', 15)->nullable()->index();
            $table->boolean('mobile_withheld')->default(false);
            $table->string('alternate_country_code', 5)->default('+91');
            $table->string('alternate_mobile', 15)->nullable();
            $table->string('guardian_mobile', 15)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->date('enquiry_date');
            $table->foreignId('client_rep_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('gender', 16);
            $table->string('address_line_1', 200)->nullable();
            $table->string('address_line_2', 200)->nullable();
            $table->string('company_name', 200)->nullable();
            $table->string('gst_number', 15)->nullable();
            $table->text('aadhaar_number')->nullable();
            $table->text('pan_number')->nullable();

            // Lead source & assignment
            $table->string('source_promotion', 32);
            $table->string('source_enquiry', 32);
            $table->string('primary_tag', 32)->nullable();
            $table->string('secondary_tag', 32)->nullable();
            $table->foreignId('assigned_trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('followup_stage', 32)->nullable();

            // Remarks & referral
            $table->text('remarks')->nullable();
            $table->foreignId('referred_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('referred_member_code', 32)->nullable();
            $table->string('third_party_referral_name', 200)->nullable();

            // Optional: interests & employment
            $table->string('employment_status', 32)->nullable();
            $table->string('occupation', 200)->nullable();
            $table->json('interested_in')->nullable();

            // Optional: location
            $table->string('city', 200)->nullable();
            $table->string('state', 200)->nullable();
            $table->string('country', 200)->nullable();
            $table->string('pincode', 10)->nullable();

            // Optional: emergency contact
            $table->string('guardian_first_name', 200)->nullable();
            $table->string('guardian_last_name', 200)->nullable();
            $table->string('guardian_email', 200)->nullable();
            $table->string('guardian_relation', 200)->nullable();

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

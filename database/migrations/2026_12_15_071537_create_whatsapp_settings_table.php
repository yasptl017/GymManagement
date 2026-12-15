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
        Schema::create('whatsapp_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gym_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('enabled_automations');
            $table->string('salutation', 16)->default('Dear');
            $table->text('birthday_template')->nullable();
            $table->text('irregular_member_template')->nullable();
            $table->text('enquiry_template')->nullable();
            $table->text('customized_bill_template')->nullable();
            $table->text('suffix_bill_creation')->nullable();
            $table->text('suffix_before_expiry')->nullable();
            $table->text('suffix_after_expiry')->nullable();
            $table->text('suffix_on_expiry')->nullable();
            $table->text('suffix_balance_due')->nullable();
            $table->text('suffix_paid_balance')->nullable();
            $table->string('phone_number_id', 32)->nullable();
            $table->string('business_account_id', 32)->nullable();
            $table->text('access_token')->nullable();
            $table->string('api_version', 8)->default('v23.0');
            $table->string('display_phone_number', 32)->nullable();
            $table->string('verified_name', 200)->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_settings');
    }
};

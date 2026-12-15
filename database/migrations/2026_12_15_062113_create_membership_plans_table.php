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
        Schema::create('membership_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gym_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // Basic information
            $table->string('name', 200);
            $table->text('description')->nullable();
            $table->json('categories');

            // Client app configuration
            $table->boolean('show_in_app')->default(false);
            $table->boolean('restrict_buy_in_app')->default(false);
            $table->boolean('allow_class_booking_in_app')->default(false);
            $table->unsignedInteger('app_sequence')->default(0);

            // Personal training
            $table->unsignedInteger('session_count')->default(0);
            $table->boolean('show_unlimited_sessions')->default(false);

            $table->boolean('disable_messages_and_follow_ups')->default(false);
            $table->text('terms_and_conditions')->nullable();

            // Pricing & duration
            $table->unsignedInteger('tenure');
            $table->string('tenure_unit', 8);
            $table->boolean('is_one_time')->default(false);
            $table->unsignedInteger('freeze_days')->nullable();
            $table->boolean('is_free_trial')->default(false);
            $table->decimal('price', 10, 2)->default(0);
            $table->decimal('discounted_price', 10, 2)->nullable();

            // Optional details
            $table->string('image_path')->nullable();
            $table->text('faqs')->nullable();
            $table->text('guidelines')->nullable();
            $table->text('dos_and_donts')->nullable();
            $table->text('shopping_list')->nullable();
            $table->text('snack_list')->nullable();
            $table->text('activities')->nullable();
            $table->text('other_text')->nullable();
            $table->string('appointment_type', 16)->nullable();

            $table->timestamps();

            $table->index(['gym_id', 'app_sequence']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('membership_plans');
    }
};

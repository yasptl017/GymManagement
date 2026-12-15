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
        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gym_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 200);
            $table->string('code', 32);
            $table->string('type', 32);
            $table->decimal('discount', 10, 2)->default(0);
            $table->string('fitness_service', 64)->nullable();
            $table->foreignId('membership_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('member_code', 32)->nullable();
            $table->string('member_type', 16);
            $table->date('starts_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->unsignedInteger('max_redemptions')->nullable();
            $table->unsignedInteger('max_redemptions_per_member')->nullable();
            $table->decimal('min_order', 10, 2)->nullable();
            $table->decimal('max_order', 10, 2)->nullable();
            $table->decimal('max_discount', 10, 2)->nullable();
            $table->text('terms_and_conditions')->nullable();
            $table->unsignedTinyInteger('installment_count')->nullable();
            $table->unsignedTinyInteger('installment_interval')->nullable();
            $table->string('installment_period', 16)->nullable();
            $table->decimal('interest_rate', 5, 2)->nullable();
            $table->timestamps();

            $table->unique(['gym_id', 'code']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupons');
    }
};

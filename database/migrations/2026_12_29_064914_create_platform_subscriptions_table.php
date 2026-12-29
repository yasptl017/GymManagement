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
        Schema::create('platform_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('gym_id')->constrained()->cascadeOnDelete();
            $table->foreignId('platform_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->string('plan_name', 100);
            $table->unsignedInteger('max_branches')->nullable();
            $table->unsignedInteger('max_members')->nullable();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('amount', 12, 2)->default(0);
            $table->string('payment_mode', 32)->nullable();
            $table->string('reference', 100)->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['gym_id', 'ends_on']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('platform_subscriptions');
    }
};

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
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('membership_plan_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            // The plan as sold, kept even if the plan is later renamed or deleted.
            $table->string('plan_name', 200);
            $table->date('invoice_date');
            $table->date('start_date');
            $table->date('end_date');

            $table->decimal('total_price', 10, 2);
            $table->decimal('paid_amount', 10, 2)->default(0);
            $table->string('payment_status', 16)->default('pending');
            $table->boolean('is_bounced')->default(false);

            $table->boolean('is_renewal')->default(false);
            $table->timestamp('renewed_at')->nullable();

            $table->timestamps();

            $table->index(['branch_id', 'invoice_date']);
            $table->index(['branch_id', 'end_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};

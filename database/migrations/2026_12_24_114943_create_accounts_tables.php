<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->json('account_data')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->decimal('written_off', 12, 2)->default(0);
        });
        Schema::create('account_receipts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('paid_on');
            $table->decimal('amount', 12, 2);
            $table->string('payment_mode', 30);
            $table->string('kind', 20)->default('payment');
            $table->text('note')->nullable();
            $table->json('data')->nullable();
            $table->timestamp('voided_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'paid_on']);
        });
        Schema::create('account_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('kind', 50);
            $table->uuid('operation_token')->nullable()->unique();
            $table->date('occurred_on');
            $table->json('data');
            $table->timestamps();
            $table->index(['branch_id', 'kind', 'occurred_on']);
        });
        Schema::create('account_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained()->restrictOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('recorded_at');
            $table->boolean('attended')->default(true);
            $table->string('activity')->nullable();
            $table->string('service')->nullable();
            $table->string('class_name')->nullable();
            $table->timestamp('deleted_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'recorded_at']);
        });
        Schema::create('account_vendors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('contact_name')->nullable();
            $table->string('phone_one', 30)->nullable();
            $table->string('phone_two', 30)->nullable();
            $table->string('gst_number', 30)->nullable();
            $table->text('note')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
        Schema::create('account_expenses', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vendor_id')->nullable()->constrained('account_vendors')->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title');
            $table->string('category', 20);
            $table->date('expense_date');
            $table->string('payment_mode', 30);
            $table->decimal('principal', 12, 2);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->string('gst_number', 30)->nullable();
            $table->text('note')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'expense_date']);
        });
        Schema::create('account_payrolls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->date('from_date');
            $table->date('to_date');
            $table->date('paid_on')->nullable();
            $table->foreignId('expense_id')->nullable()->constrained('account_expenses')->nullOnDelete();
            $table->json('calculation');
            $table->decimal('payable', 12, 2);
            $table->timestamps();
            $table->unique(['user_id', 'from_date', 'to_date']);
        });
    }

    public function down(): void
    {
        foreach (['account_payrolls', 'account_expenses', 'account_vendors', 'account_sessions', 'account_events', 'account_receipts'] as $name) {
            Schema::dropIfExists($name);
        }
        Schema::table('subscriptions', function (Blueprint $table): void {
            $table->dropColumn(['account_data', 'cancelled_at', 'archived_at', 'written_off']);
        });
    }
};

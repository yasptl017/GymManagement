<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->json('profile')->nullable();
        });
        Schema::create('fitness_center_settings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('settings')->nullable();
            $table->text('vendor_auth_api_key')->nullable();
            $table->text('smtp_password')->nullable();
            $table->timestamps();
        });
        Schema::create('center_announcements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 16);
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->string('audience', 16)->default('customer');
            $table->dateTime('event_at')->nullable();
            $table->string('event_type', 32)->nullable();
            $table->boolean('is_holiday')->default(false);
            $table->boolean('send_wish')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['branch_id', 'kind', 'is_active']);
        });
        Schema::create('equipment', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('serial_number', 100)->nullable();
            $table->date('purchased_on')->nullable();
            $table->decimal('purchase_cost', 12, 2)->nullable();
            $table->date('warranty_expires_on')->nullable();
            $table->date('next_service_on')->nullable();
            $table->string('status', 16)->default('working');
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['branch_id', 'serial_number']);
        });
        Schema::create('biometric_devices', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('name', 200);
            $table->string('serial_number', 100);
            $table->string('device_type', 16);
            $table->json('storage_types');
            $table->boolean('expiry_rule')->default(true);
            $table->string('server', 100);
            $table->timestamps();
            $table->unique(['branch_id', 'serial_number']);
        });
        Schema::create('center_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('customer_name', 200);
            $table->string('customer_email')->nullable();
            $table->text('feedback');
            $table->dateTime('submitted_at');
            $table->timestamps();
            $table->index(['branch_id', 'submitted_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('center_feedback');
        Schema::dropIfExists('biometric_devices');
        Schema::dropIfExists('equipment');
        Schema::dropIfExists('center_announcements');
        Schema::dropIfExists('fitness_center_settings');
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropColumn('profile');
        });
    }
};

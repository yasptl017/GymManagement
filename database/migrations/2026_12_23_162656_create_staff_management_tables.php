<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('staff_profiles', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('country_code', 5)->default('+91');
            $table->string('mobile', 20);
            $table->string('emergency_phone', 25)->nullable();
            $table->date('date_of_birth');
            $table->string('gender', 16);
            $table->string('employee_type', 32);
            $table->string('designation', 32)->nullable();
            $table->boolean('allow_discounting')->default(false);
            $table->boolean('only_his_clients')->default(false);
            $table->boolean('auto_allocate_leads')->default(false);
            $table->json('working_hours')->nullable();
            $table->string('photo_path')->nullable();
            $table->decimal('basic_pay', 12, 2)->default(0);
            $table->string('pay_period', 8)->default('month');
            $table->boolean('deduct_absent')->default(false);
            $table->decimal('late_penalty', 12, 2)->default(0);
            $table->string('street1', 200)->nullable();
            $table->string('street2', 200)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('pincode', 20)->nullable();
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });
        Schema::create('branch_staff_profile', function (Blueprint $table): void {
            $table->foreignId('staff_profile_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->primary(['staff_profile_id', 'branch_id']);
        });
        Schema::create('staff_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_in_at');
            $table->dateTime('checked_out_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'checked_in_at']);
        });
        Schema::create('staff_access_controls', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gym_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('permissions');
            $table->json('menu_access')->nullable();
            $table->timestamps();
        });
        Schema::create('staff_targets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assigned_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->string('target_type', 16);
            $table->string('commission_type', 16);
            $table->json('levels');
            $table->timestamps();
            $table->unique(['branch_id', 'user_id', 'year', 'month', 'target_type'], 'staff_target_period_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('staff_targets');
        Schema::dropIfExists('staff_access_controls');
        Schema::dropIfExists('staff_attendances');
        Schema::dropIfExists('branch_staff_profile');
        Schema::dropIfExists('staff_profiles');
    }
};

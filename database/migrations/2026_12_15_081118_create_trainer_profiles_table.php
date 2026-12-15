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
        Schema::create('trainer_profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();

            $table->string('first_name', 100);
            $table->string('last_name', 100);
            $table->string('country_code', 5)->default('+91');
            $table->string('mobile', 15);
            $table->string('emergency_phone', 20)->nullable();
            $table->date('date_of_birth');
            $table->string('gender', 16);

            $table->decimal('experience_years', 4, 1)->nullable();
            $table->unsignedSmallInteger('client_limit')->nullable();
            $table->boolean('show_in_app')->default(false);
            $table->string('service_type', 16)->default('both');
            $table->string('employee_type', 32);

            // {"monday": [{"from": "06:00", "to": "10:00"}], ...}, only days and shifts that are filled in.
            $table->json('working_hours')->nullable();
            $table->json('categories');
            $table->json('app_permissions');
            $table->string('photo_path')->nullable();

            $table->string('street1', 200)->nullable();
            $table->string('street2', 200)->nullable();
            $table->string('city', 100)->nullable();
            $table->string('state', 100)->nullable();
            $table->string('country', 100)->nullable();
            $table->string('pincode', 10)->nullable();

            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trainer_profiles');
    }
};

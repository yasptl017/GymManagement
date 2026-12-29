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
        Schema::table('gyms', function (Blueprint $table) {
            $table->foreignId('parent_gym_id')->nullable()->after('owner_id')->constrained('gyms')->nullOnDelete();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->foreignId('login_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('login_on_switch')->default(false);
        });

        Schema::table('staff_profiles', function (Blueprint $table) {
            $table->date('date_of_birth')->nullable()->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropConstrainedForeignId('login_user_id');
            $table->dropColumn('login_on_switch');
        });

        Schema::table('gyms', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_gym_id');
        });
    }
};

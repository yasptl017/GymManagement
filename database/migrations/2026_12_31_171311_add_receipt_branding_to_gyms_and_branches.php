<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The logo printed on every branch's receipts, a branch's own logo that replaces it and the fitness
     * center photo shown under the receipt header.
     */
    public function up(): void
    {
        Schema::table('gyms', function (Blueprint $table) {
            $table->string('logo_path')->nullable();
        });

        Schema::table('branches', function (Blueprint $table) {
            $table->string('logo_path')->nullable();
            $table->string('photo_path')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn(['logo_path', 'photo_path']);
        });

        Schema::table('gyms', function (Blueprint $table) {
            $table->dropColumn('logo_path');
        });
    }
};

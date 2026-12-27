<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The other branches a trainer was copied or imported to, besides their own branch.
     */
    public function up(): void
    {
        Schema::create('branch_trainer_profile', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trainer_profile_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['branch_id', 'trainer_profile_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('branch_trainer_profile');
    }
};

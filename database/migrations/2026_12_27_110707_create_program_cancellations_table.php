<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Days a program does not run, as Program Cancellations lists them.
     */
    public function up(): void
    {
        Schema::create('program_cancellations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->date('cancelled_on');
            $table->string('reason', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['program_id', 'cancelled_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('program_cancellations');
    }
};

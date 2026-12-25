<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Body measurements recorded for a client, used by the Weight Loss Analysis.
     */
    public function up(): void
    {
        Schema::create('client_measurements', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('measured_on');
            $table->decimal('weight_kg', 6, 2)->nullable();
            $table->decimal('body_fat', 5, 2)->nullable();
            $table->json('values')->nullable();
            $table->string('note', 500)->nullable();
            $table->timestamps();
            $table->index(['enquiry_id', 'measured_on']);
            $table->index(['branch_id', 'measured_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_measurements');
    }
};

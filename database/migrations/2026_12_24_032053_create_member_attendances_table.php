<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('checked_in_at');
            $table->dateTime('checked_out_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'checked_in_at']);
            $table->index(['enquiry_id', 'checked_in_at']);
        });
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->unsignedTinyInteger('fitness_level')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_attendances');
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropColumn('fitness_level');
        });
    }
};

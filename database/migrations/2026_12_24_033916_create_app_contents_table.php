<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void
    {
        Schema::create('app_contents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 30);
            $table->string('name');
            $table->string('image_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('ordering')->default(0);
            $table->json('data')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'kind', 'ordering']);
        });
    }
    public function down(): void
    {
        Schema::dropIfExists('app_contents');
    }
};

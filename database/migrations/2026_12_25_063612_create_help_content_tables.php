<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tutorial videos and FAQs, written by the super admin and shown to every gym.
     */
    public function up(): void
    {
        Schema::create('tutorial_videos', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 200);
            $table->string('description', 1000)->nullable();
            $table->string('video_url', 500);
            $table->string('category', 20)->index();
            $table->json('tags')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::create('faqs', function (Blueprint $table): void {
            $table->id();
            $table->string('product', 40);
            $table->string('module', 60);
            $table->string('question', 300);
            $table->text('answer');
            $table->string('video_url', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['product', 'module']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faqs');
        Schema::dropIfExists('tutorial_videos');
    }
};

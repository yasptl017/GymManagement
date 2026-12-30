<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phones a gym links by QR code to its own WhatsApp gateway server, each with a daily message limit.
     */
    public function up(): void
    {
        Schema::create('whatsapp_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('messaging_account_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->string('gateway_user_id', 64)->nullable();
            $table->text('token');
            $table->string('phone', 20)->nullable();
            $table->unsignedSmallInteger('daily_limit')->default(50);
            $table->boolean('is_active')->default(true);
            $table->string('status', 20)->default('pending');
            $table->date('sent_on')->nullable();
            $table->unsignedInteger('sent_today')->default(0);
            $table->timestamp('last_checked_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_devices');
    }
};

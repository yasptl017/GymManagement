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
        Schema::create('messaging_accounts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gym_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('provider', 30);
            $table->text('credentials')->nullable();
            $table->json('settings')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
            $table->unique(['gym_id', 'provider']);
        });

        Schema::create('message_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('gym_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('channel', 10);
            $table->string('provider', 30);
            $table->string('source', 40);
            $table->uuid('batch')->nullable();
            $table->string('recipient', 20);
            $table->string('recipient_name')->nullable();
            $table->text('body')->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 12);
            $table->string('provider_message_id')->nullable();
            $table->string('error', 500)->nullable();
            $table->unsignedSmallInteger('credits')->default(0);
            $table->timestamps();
            $table->index(['gym_id', 'channel', 'created_at']);
            $table->index(['gym_id', 'batch']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_logs');
        Schema::dropIfExists('messaging_accounts');
    }
};

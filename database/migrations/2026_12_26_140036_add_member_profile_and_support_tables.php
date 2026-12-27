<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Member profile details, client documents, member feedback, rejected import rows,
     * biometric device commands and logs, and when each user last read their notifications.
     */
    public function up(): void
    {
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->string('photo_path')->nullable();
            $table->json('medical_history')->nullable();
            $table->json('emergency_contact')->nullable();
            $table->string('biometric_status', 16)->nullable();
            $table->json('workout_assignment')->nullable();
        });

        Schema::create('challenge_participants', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('challenge_id')->constrained('catalog_items')->cascadeOnDelete();
            $table->foreignId('team_id')->nullable()->constrained('catalog_items')->nullOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('added_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['challenge_id', 'enquiry_id']);
        });

        Schema::create('client_documents', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title', 150);
            $table->string('path');
            $table->string('original_name');
            $table->string('mime_type', 100);
            $table->unsignedInteger('size');
            $table->timestamps();
        });

        Schema::create('member_feedback', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('trainer_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('question', 200);
            $table->string('question_type', 10);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('answer')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamps();
            $table->index(['branch_id', 'submitted_at']);
        });

        Schema::create('member_import_errors', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('batch');
            $table->unsignedInteger('line');
            $table->json('row');
            $table->json('errors');
            $table->timestamps();
        });

        Schema::create('biometric_commands', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('biometric_device_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 16);
            $table->text('command');
            $table->string('status', 16)->default('pending');
            $table->dateTime('sent_at')->nullable();
            $table->dateTime('completed_at')->nullable();
            $table->string('result', 100)->nullable();
            $table->timestamps();
            $table->index(['biometric_device_id', 'status']);
        });

        Schema::table('biometric_devices', function (Blueprint $table): void {
            $table->dateTime('last_seen_at')->nullable();
            $table->unsignedBigInteger('last_log_stamp')->default(0);
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->dateTime('notifications_read_at')->nullable();
        });

        Schema::table('message_logs', function (Blueprint $table): void {
            $table->string('automation_key', 120)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table): void {
            $table->dropUnique(['automation_key']);
            $table->dropColumn('automation_key');
        });
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('notifications_read_at'));
        Schema::table('biometric_devices', fn (Blueprint $table) => $table->dropColumn(['last_seen_at', 'last_log_stamp']));
        Schema::dropIfExists('biometric_commands');
        Schema::dropIfExists('member_import_errors');
        Schema::dropIfExists('member_feedback');
        Schema::dropIfExists('client_documents');
        Schema::dropIfExists('challenge_participants');
        Schema::table('enquiries', fn (Blueprint $table) => $table->dropColumn(['photo_path', 'medical_history', 'emergency_contact', 'biometric_status', 'workout_assignment']));
    }
};

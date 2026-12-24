<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batches (recurring classes), their bookings and feedback, programs and their attendance,
     * plus the activate/deactivate state of plans, coupons and combo offers.
     */
    public function up(): void
    {
        Schema::create('batches', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 200);
            $table->text('info')->nullable();
            $table->unsignedInteger('capacity')->nullable();
            $table->string('room_name', 200)->nullable();
            $table->string('banner_path')->nullable();
            $table->json('categories');
            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();
            $table->json('working_days');
            $table->time('start_time');
            $table->time('end_time')->nullable();
            $table->string('gender', 8)->default('unisex');
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
            $table->index(['branch_id', 'start_time']);
        });

        Schema::create('batch_trainer', function (Blueprint $table): void {
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['batch_id', 'user_id']);
        });

        Schema::table('enquiries', function (Blueprint $table): void {
            $table->foreignId('batch_id')->nullable()->constrained()->nullOnDelete();
        });

        Schema::create('class_bookings', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('batch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('booked_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('class_date');
            $table->string('status', 16);
            $table->string('token', 16);
            $table->string('plan_name', 200)->nullable();
            $table->dateTime('checked_in_at')->nullable();
            $table->string('check_in_source', 8)->nullable();
            $table->dateTime('cancelled_at')->nullable();
            $table->string('cancel_source', 32)->nullable();
            $table->dateTime('deleted_at')->nullable();
            $table->string('delete_source', 32)->nullable();
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('feedback')->nullable();
            $table->dateTime('feedback_at')->nullable();
            $table->timestamps();
            $table->index(['batch_id', 'class_date']);
            $table->index(['branch_id', 'class_date']);
        });

        Schema::create('programs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 200);
            $table->string('meeting_link', 2048);
            $table->json('working_days');
            $table->string('gender', 8)->default('unisex');
            $table->time('start_time');
            $table->time('end_time')->nullable();
            $table->string('program_type', 24);
            $table->json('categories');
            $table->timestamp('deactivated_at')->nullable();
            $table->timestamps();
        });

        Schema::create('program_trainer', function (Blueprint $table): void {
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->primary(['program_id', 'user_id']);
        });

        Schema::create('program_attendances', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('program_id')->constrained()->cascadeOnDelete();
            $table->foreignId('enquiry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('attended_at');
            $table->timestamps();
            $table->index(['program_id', 'attended_at']);
        });

        Schema::table('account_sessions', function (Blueprint $table): void {
            $table->unsignedTinyInteger('rating')->nullable();
            $table->text('feedback')->nullable();
        });

        foreach (['membership_plans', 'coupons', 'combo_offers'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->timestamp('deactivated_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['membership_plans', 'coupons', 'combo_offers'] as $name) {
            Schema::table($name, function (Blueprint $table): void {
                $table->dropColumn('deactivated_at');
            });
        }
        Schema::table('account_sessions', function (Blueprint $table): void {
            $table->dropColumn(['rating', 'feedback']);
        });
        Schema::dropIfExists('program_attendances');
        Schema::dropIfExists('program_trainer');
        Schema::dropIfExists('programs');
        Schema::dropIfExists('class_bookings');
        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('batch_id');
        });
        Schema::dropIfExists('batch_trainer');
        Schema::dropIfExists('batches');
    }
};

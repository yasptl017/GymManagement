<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Phones linked on this hosting by pairing code (sent by the cron worker), and the message each worker run
     * has picked up so two runs never send it twice.
     */
    public function up(): void
    {
        Schema::table('whatsapp_devices', function (Blueprint $table) {
            $table->string('driver', 10)->default('server')->after('messaging_account_id');
            $table->string('pairing_phone', 20)->nullable()->after('phone');
            $table->string('pairing_code', 12)->nullable()->after('pairing_phone');
            $table->timestamp('pairing_requested_at')->nullable()->after('pairing_code');
            $table->timestamp('pairing_code_at')->nullable()->after('pairing_requested_at');
            $table->string('pairing_error', 300)->nullable()->after('pairing_code_at');
            $table->string('pending_action', 10)->nullable()->after('pairing_error');
        });

        Schema::table('message_logs', function (Blueprint $table) {
            $table->timestamp('claimed_at')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('message_logs', function (Blueprint $table) {
            $table->dropColumn('claimed_at');
        });

        Schema::table('whatsapp_devices', function (Blueprint $table) {
            $table->dropColumn(['driver', 'pairing_phone', 'pairing_code', 'pairing_requested_at', 'pairing_code_at', 'pairing_error', 'pending_action']);
        });
    }
};

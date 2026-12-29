<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * How each check-in was recorded, and the member code a client had on the old software.
     */
    public function up(): void
    {
        Schema::table('member_attendances', function (Blueprint $table) {
            $table->string('source', 20)->nullable()->after('recorded_by');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->string('legacy_code', 40)->nullable()->after('referred_member_code')->index();
        });
    }

    public function down(): void
    {
        Schema::table('member_attendances', function (Blueprint $table) {
            $table->dropColumn('source');
        });

        Schema::table('enquiries', function (Blueprint $table) {
            $table->dropIndex(['legacy_code']);
            $table->dropColumn('legacy_code');
        });
    }
};

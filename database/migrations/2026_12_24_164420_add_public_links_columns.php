<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Give every branch an unguessable code for its public links and QR codes, and keep the
     * signature captured by the public enrollment form.
     */
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->string('public_code', 32)->nullable()->unique();
        });

        DB::table('branches')->whereNull('public_code')->orderBy('id')->pluck('id')->each(
            fn (int $id) => DB::table('branches')->where('id', $id)->update(['public_code' => Str::lower(Str::random(16))])
        );

        Schema::table('enquiries', function (Blueprint $table): void {
            $table->string('signature_path')->nullable();
            $table->dateTime('signed_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table): void {
            $table->dropUnique(['public_code']);
            $table->dropColumn('public_code');
        });

        Schema::table('enquiries', function (Blueprint $table): void {
            $table->dropColumn(['signature_path', 'signed_at']);
        });
    }
};

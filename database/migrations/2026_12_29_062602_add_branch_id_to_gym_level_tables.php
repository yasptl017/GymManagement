<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Tables shared by the whole gym, which a branch may now keep rows of its own in.
     *
     * @var list<string>
     */
    private const array TABLES = ['membership_plans', 'coupons', 'combo_offers'];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('branch_id')->nullable()->after('gym_id')->constrained()->nullOnDelete();
            });
        }

        Schema::table('messaging_accounts', function (Blueprint $table) {
            $table->foreignId('branch_id')->nullable()->after('gym_id')->constrained()->cascadeOnDelete();
            $table->unique(['gym_id', 'provider', 'branch_id']);
        });

        Schema::table('messaging_accounts', function (Blueprint $table) {
            $table->dropUnique(['gym_id', 'provider']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('messaging_accounts', function (Blueprint $table) {
            $table->unique(['gym_id', 'provider']);
        });

        Schema::table('messaging_accounts', function (Blueprint $table) {
            $table->dropUnique(['gym_id', 'provider', 'branch_id']);
            $table->dropConstrainedForeignId('branch_id');
        });

        foreach (self::TABLES as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->dropConstrainedForeignId('branch_id');
            });
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The app used to run on UTC and now runs on India time. Times the app saved itself (created and updated times,
 * when a message went out, a live check-in...) were saved in UTC, so they move forward 5 hours 30 minutes to keep
 * showing the right clock time. Times people typed in, which were already in India time, stay as they are.
 */
return new class extends Migration
{
    /** The difference between India time and UTC. */
    private const int OFFSET_MINUTES = 330;

    /** Tables kept by the framework itself, whose times are not shown in the app. */
    private const array SKIPPED_TABLES = ['migrations', 'jobs', 'job_batches', 'failed_jobs', 'cache', 'cache_locks', 'sessions', 'password_reset_tokens'];

    /** Columns filled from what staff type in or a device reports, which were already India time. */
    private const array TYPED_COLUMNS = ['recorded_at', 'attended_at', 'event_at', 'feedback_at'];

    public function up(): void
    {
        $this->shift('+');
    }

    public function down(): void
    {
        $this->shift('-');
    }

    private function shift(string $direction): void
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            return;
        }

        // Only this app's own database: the server may hold other databases with tables of the same name.
        foreach (array_unique(Schema::getTableListing(DB::getDatabaseName(), schemaQualified: false)) as $table) {
            if (in_array($table, self::SKIPPED_TABLES, true)) {
                continue;
            }
            $columns = collect(Schema::getColumns($table))
                ->filter(fn (array $column): bool => in_array(strtolower($column['type_name']), ['timestamp', 'datetime'], true) && ! in_array($column['name'], self::TYPED_COLUMNS, true))
                ->pluck('name');
            foreach ($columns as $column) {
                DB::table($table)->whereNotNull($column)->update([$column => DB::raw("`{$column}` {$direction} INTERVAL ".self::OFFSET_MINUTES.' MINUTE')]);
            }
        }
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Rows saved before this fix stored schedule_config as a JSON string inside the
 * JSON column (json_encode() on top of the model's array cast). Rewrite them as
 * a plain JSON object. Rows that are already objects are left alone.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('recurring_expenses')
            ->whereNotNull('schedule_config')
            ->orderBy('id')
            ->chunkById(100, function ($rows) {
                foreach ($rows as $row) {
                    $decoded = json_decode($row->schedule_config, true);

                    if (!is_string($decoded)) {
                        continue; // already an object (or null)
                    }

                    $schedule = json_decode($decoded, true);

                    DB::table('recurring_expenses')
                        ->where('id', $row->id)
                        ->update(['schedule_config' => is_array($schedule) ? json_encode($schedule) : null]);
                }
            });
    }

    public function down(): void
    {
        // Nothing to undo: the old double-encoded form was a bug.
    }
};

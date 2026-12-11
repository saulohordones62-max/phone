<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('activity_logs', 'team_id')) {
            return;
        }

        DB::table('activity_logs')->whereNull('team_id')->whereNotNull('user_id')
            ->orderBy('id')->chunkById(100, function ($logs): void {
                foreach ($logs as $log) {
                    $memberships = DB::table('team_members')->where('user_id', $log->user_id)->limit(2)->pluck('team_id');

                    if ($memberships->count() === 1) {
                        DB::table('activity_logs')->where('id', $log->id)->whereNull('team_id')
                            ->update(['team_id' => $memberships->first()]);
                    }
                }
            });
    }

    public function down(): void
    {
        // Keep inferred audit ownership when reverting application code.
    }
};

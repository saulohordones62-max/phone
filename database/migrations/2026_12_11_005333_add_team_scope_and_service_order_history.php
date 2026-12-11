<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ensurePersonalTeams();

        foreach (['clients', 'devices', 'service_orders', 'products', 'sales', 'financial_entries', 'technical_docs'] as $tableName) {
            if (! Schema::hasColumn($tableName, 'team_id')) {
                Schema::table($tableName, function (Blueprint $table): void {
                    $table->foreignId('team_id')->nullable()->constrained('teams')->restrictOnDelete();
                });
            }
        }

        Schema::table('service_orders', function (Blueprint $table): void {
            if (! Schema::hasColumn('service_orders', 'public_number')) {
                $table->string('public_number', 32)->nullable()->unique();
            }
            if (! Schema::hasColumn('service_orders', 'created_by')) {
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('service_orders', 'updated_by')) {
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            }
            if (! Schema::hasColumn('service_orders', 'status_comment')) {
                $table->text('status_comment')->nullable();
            }
        });

        Schema::table('products', function (Blueprint $table): void {
            if (! Schema::hasColumn('products', 'barcode')) {
                $table->string('barcode')->nullable();
            }
            if (! Schema::hasColumn('products', 'supplier')) {
                $table->string('supplier')->nullable();
            }
        });

        $this->backfillSingleTeamRecords();
        $this->backfillOrderNumbers();

        if (! Schema::hasTable('service_order_status_histories')) {
            Schema::create('service_order_status_histories', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('service_order_id')->constrained()->cascadeOnDelete();
                $table->foreignId('team_id')->nullable()->constrained()->restrictOnDelete();
                $table->string('from_status')->nullable();
                $table->string('to_status');
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->text('comment')->nullable();
                $table->timestamps();
                $table->index(['team_id', 'service_order_id', 'created_at'], 'so_status_team_order_created_idx');
            });

        }

        if (! collect(Schema::getIndexes('service_order_status_histories'))->contains('name', 'so_status_team_order_created_idx')) {
            Schema::table('service_order_status_histories', function (Blueprint $table): void {
                $table->index(['team_id', 'service_order_id', 'created_at'], 'so_status_team_order_created_idx');
            });
        }

        DB::table('service_orders')->whereNotExists(function ($history): void {
            $history->selectRaw('1')->from('service_order_status_histories')
                ->whereColumn('service_order_status_histories.service_order_id', 'service_orders.id');
        })->orderBy('id')->chunkById(100, function ($orders): void {
            foreach ($orders as $order) {
                DB::table('service_order_status_histories')->insert([
                    'service_order_id' => $order->id,
                    'team_id' => $order->team_id,
                    'from_status' => null,
                    'to_status' => $order->status,
                    'user_id' => $order->updated_by ?? $order->created_by,
                    'comment' => 'Histórico inicial da ordem existente.',
                    'created_at' => $order->created_at ?? now(),
                    'updated_at' => $order->created_at ?? now(),
                ]);
            }
        });

        if (! Schema::hasTable('product_movements')) {
            Schema::create('product_movements', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('team_id')->constrained()->restrictOnDelete();
                $table->foreignId('product_id')->constrained()->restrictOnDelete();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->foreignId('service_order_id')->nullable()->constrained()->nullOnDelete();
                $table->string('type', 16);
                $table->unsignedInteger('quantity');
                $table->unsignedInteger('balance_after');
                $table->text('comment')->nullable();
                $table->timestamps();
                $table->index(['team_id', 'product_id', 'created_at'], 'product_move_team_product_created_idx');
            });
        }

        Schema::table('activity_logs', function (Blueprint $table): void {
            if (! Schema::hasColumn('activity_logs', 'team_id')) {
                $table->foreignId('team_id')->nullable()->constrained()->nullOnDelete();
            }
            if (! Schema::hasColumn('activity_logs', 'record_type')) {
                $table->string('record_type')->nullable();
                $table->unsignedBigInteger('record_id')->nullable();
                $table->string('ip', 45)->nullable();
            }
        });
    }

    public function down(): void
    {
        // Keep team assignments, order numbers, and their audit history when reverting application code.
    }

    private function ensurePersonalTeams(): void
    {
        DB::table('users')->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                $hasMembership = DB::table('team_members')->where('user_id', $user->id)->exists();
                if ($hasMembership) {
                    if (! $user->current_team_id) {
                        $teamId = DB::table('team_members')->where('user_id', $user->id)->value('team_id');
                        DB::table('users')->where('id', $user->id)->update(['current_team_id' => $teamId]);
                    }

                    continue;
                }

                $baseSlug = trim((string) preg_replace('/[^a-z0-9]+/i', '-', strtolower($user->name)), '-') ?: 'equipe';
                $slug = $baseSlug;
                for ($suffix = 2; DB::table('teams')->where('slug', $slug)->exists(); $suffix++) {
                    $slug = $baseSlug.'-'.$suffix;
                }
                $now = now();
                $teamId = DB::table('teams')->insertGetId([
                    'name' => $user->name."'s Team",
                    'slug' => $slug,
                    'is_personal' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('team_members')->insert([
                    'team_id' => $teamId,
                    'user_id' => $user->id,
                    'role' => 'owner',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
                DB::table('users')->where('id', $user->id)->update(['current_team_id' => $teamId]);
            }
        });
    }

    private function backfillSingleTeamRecords(): void
    {
        if (DB::table('teams')->count() !== 1) {
            return;
        }

        $teamId = DB::table('teams')->value('id');
        foreach (['clients', 'devices', 'service_orders', 'products', 'sales', 'financial_entries', 'technical_docs'] as $tableName) {
            DB::table($tableName)->whereNull('team_id')->update(['team_id' => $teamId]);
        }
    }

    private function backfillOrderNumbers(): void
    {
        DB::table('service_orders')->whereNull('public_number')->orderBy('id')->chunkById(100, function ($orders): void {
            foreach ($orders as $order) {
                $year = substr((string) ($order->created_at ?? now()->toDateString()), 0, 4);
                DB::table('service_orders')->where('id', $order->id)->whereNull('public_number')->update([
                    'public_number' => 'OS-'.$year.'-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                ]);
            }
        });
    }
};

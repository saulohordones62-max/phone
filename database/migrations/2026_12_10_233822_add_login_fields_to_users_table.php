<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        foreach ([
            'username' => fn (Blueprint $table) => $table->string('username', 50)->nullable(),
            'public_id' => fn (Blueprint $table) => $table->uuid('public_id')->nullable(),
            'avatar_path' => fn (Blueprint $table) => $table->string('avatar_path')->nullable(),
            'recovery_code_hash' => fn (Blueprint $table) => $table->string('recovery_code_hash')->nullable(),
            'failed_login_attempts' => fn (Blueprint $table) => $table->unsignedSmallInteger('failed_login_attempts')->default(0),
            'locked_until' => fn (Blueprint $table) => $table->timestamp('locked_until')->nullable(),
        ] as $column => $definition) {
            if (! Schema::hasColumn('users', $column)) {
                Schema::table('users', $definition);
            }
        }

        $this->backfillUsernames();
        $this->backfillPublicIds();
        $this->addUniqueIndexIfMissing('users', 'username', 'users_username_unique');
        $this->addUniqueIndexIfMissing('users', 'public_id', 'users_public_id_unique');
    }

    public function down(): void
    {
        // Keep populated login fields and generated identifiers when rolling back application code.
    }

    private function addUniqueIndexIfMissing(string $tableName, string $columnName, string $indexName): void
    {
        $hasUniqueIndex = collect(Schema::getIndexes($tableName))->contains(
            fn (array $index): bool => $index['unique'] && $index['columns'] === [$columnName],
        );

        if (! $hasUniqueIndex) {
            Schema::table($tableName, function (Blueprint $table) use ($columnName, $indexName): void {
                $table->unique($columnName, $indexName);
            });
        }
    }

    private function backfillUsernames(): void
    {
        DB::table('users')->where(function ($query): void {
            $query->whereNull('username')->orWhere('username', '');
        })->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                DB::transaction(function () use ($user): void {
                    $base = Str::lower((string) Str::before((string) $user->email, '@'));
                    $base = preg_replace('/[^a-z0-9._-]/', '', $base) ?: 'user';
                    $base = substr($base, 0, 50);
                    if (strlen($base) < 3) {
                        $base = str_pad($base, 3, 'user');
                    }

                    $candidate = $base;
                    for ($suffix = 2; DB::table('users')->where('username', $candidate)->where('id', '!=', $user->id)->exists(); $suffix++) {
                        $suffixText = (string) $suffix;
                        $candidate = substr($base, 0, 50 - strlen($suffixText)).$suffixText;
                    }

                    DB::table('users')->where('id', $user->id)->where(function ($query): void {
                        $query->whereNull('username')->orWhere('username', '');
                    })->update(['username' => $candidate]);
                });
            }
        });
    }

    private function backfillPublicIds(): void
    {
        DB::table('users')->whereNull('public_id')->orderBy('id')->chunkById(100, function ($users): void {
            foreach ($users as $user) {
                DB::table('users')->where('id', $user->id)->whereNull('public_id')->update(['public_id' => (string) Str::uuid()]);
            }
        });
    }
};

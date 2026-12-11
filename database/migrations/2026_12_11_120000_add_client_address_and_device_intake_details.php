<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('clients', function (Blueprint $table): void {
            $table->string('cep', 8)->nullable();
            $table->string('state', 2)->nullable();
            $table->string('city', 120)->nullable();
            $table->string('district', 120)->nullable();
            $table->string('street', 180)->nullable();
            $table->string('address_number', 30)->nullable();
            $table->string('complement', 120)->nullable();
            $table->string('cpf_normalized', 11)->nullable();
        });

        $normalizedCpf = "REPLACE(REPLACE(REPLACE(cpf, '.', ''), '-', ''), ' ', '')";
        $uniqueCpfs = DB::table('clients')
            ->selectRaw("MIN(id) AS id, team_id, {$normalizedCpf} AS cpf_normalized")
            ->whereNotNull('team_id')
            ->whereNotNull('cpf')
            ->whereRaw("LENGTH({$normalizedCpf}) = 11")
            ->groupBy('team_id')
            ->groupByRaw($normalizedCpf)
            ->havingRaw('COUNT(*) = 1')
            ->get();

        foreach ($uniqueCpfs as $client) {
            DB::table('clients')->where('id', $client->id)->update(['cpf_normalized' => $client->cpf_normalized]);
        }

        Schema::table('clients', function (Blueprint $table): void {
            $table->unique(['team_id', 'cpf_normalized'], 'clients_team_cpf_normalized_unique');
        });

        Schema::table('devices', function (Blueprint $table): void {
            $table->unsignedTinyInteger('battery_health')->nullable();
            $table->text('screen_lock_observations')->nullable();
            $table->text('accessories_observations')->nullable();
            $table->index(['team_id', 'category', 'brand'], 'devices_team_category_brand_idx');
        });
    }

    public function down(): void
    {
        Schema::table('devices', function (Blueprint $table): void {
            $table->dropIndex('devices_team_category_brand_idx');
            $table->dropColumn(['battery_health', 'screen_lock_observations', 'accessories_observations']);
        });

        Schema::table('clients', function (Blueprint $table): void {
            $table->dropUnique('clients_team_cpf_normalized_unique');
            $table->dropColumn(['cep', 'state', 'city', 'district', 'street', 'address_number', 'complement', 'cpf_normalized']);
        });
    }
};

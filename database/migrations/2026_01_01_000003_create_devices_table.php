<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $t->string('category');
            $t->string('brand');
            $t->string('model');
            $t->string('imei1')->nullable();
            $t->string('imei2')->nullable();
            $t->string('serial_number')->nullable();
            $t->string('color')->nullable();
            $t->string('storage')->nullable();
            $t->string('physical_condition')->nullable();
            $t->string('battery_condition')->nullable();
            $t->string('screen_lock')->nullable();
            $t->string('accessories')->nullable();
            $t->json('photos')->nullable();
            $t->text('notes')->nullable();
            $t->index('imei1');
            $t->index('imei2');
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devices');
    }
};

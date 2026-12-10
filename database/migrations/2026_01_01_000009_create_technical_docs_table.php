<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technical_docs', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('brand')->nullable();
            $t->string('model')->nullable();
            $t->string('type')->nullable();
            $t->string('url', 2048)->nullable();
            $t->text('description')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technical_docs');
    }
};

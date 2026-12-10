<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('category')->nullable();
            $t->string('brand')->nullable();
            $t->string('sku')->nullable();
            $t->integer('quantity')->default(0);
            $t->integer('min_stock')->default(5);
            $t->decimal('cost_price', 10, 2)->default(0);
            $t->decimal('sale_price', 10, 2)->default(0);
            $t->text('notes')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};

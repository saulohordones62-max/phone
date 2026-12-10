<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_entries', function (Blueprint $t) {
            $t->id();
            $t->enum('type', ['entrada', 'saida']);
            $t->string('category');
            $t->string('description');
            $t->decimal('amount', 10, 2);
            $t->date('date');
            $t->string('payment_method')->nullable();
            $t->foreignId('service_order_id')->nullable()->constrained('service_orders')->nullOnDelete();
            $t->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $t->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_entries');
    }
};

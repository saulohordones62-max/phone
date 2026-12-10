<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('service_orders', function (Blueprint $t) {
            $t->id();
            $t->foreignId('client_id')->constrained('clients')->restrictOnDelete();
            $t->foreignId('device_id')->constrained('devices')->restrictOnDelete();
            $t->foreignId('technician_id')->nullable()->constrained('users')->nullOnDelete();
            $t->text('reported_defect');
            $t->text('requested_service')->nullable();
            $t->date('expected_completion')->nullable();
            $t->decimal('labor_cost', 10, 2)->default(0);
            $t->decimal('parts_cost', 10, 2)->default(0);
            $t->decimal('discount', 10, 2)->default(0);
            $t->decimal('total', 10, 2)->default(0);
            $t->string('status')->default('aguardando_avaliacao');
            $t->text('notes')->nullable();
            $t->timestamp('completed_at')->nullable();
            $t->timestamp('delivered_at')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_orders');
    }
};

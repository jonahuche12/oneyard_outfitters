<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_receipt_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('stock_sale_id')->constrained('stock_sales')->restrictOnDelete();
            $table->string('event_type', 40);
            $table->string('recipient_type', 20)->nullable();
            $table->string('recipient_masked', 120)->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('details')->nullable();
            $table->dateTime('created_at')->nullable();

            $table->index(['stock_sale_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sale_receipt_events');
    }
};

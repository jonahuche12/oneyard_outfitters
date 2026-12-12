<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_sale_returns', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained()->restrictOnDelete();
            $table->foreignId('stock_item_id')->constrained()->restrictOnDelete();

            // Linked return: the sale and line it came from. Quick return: both null.
            $table->foreignId('stock_sale_id')->nullable()->constrained('stock_sales')->restrictOnDelete();
            $table->foreignId('stock_sale_item_id')->nullable()->constrained('stock_sale_items')->restrictOnDelete();

            $table->decimal('quantity', 12, 3);
            $table->decimal('unit_price', 15, 2);        // price it was sold at
            $table->decimal('return_value', 15, 2);      // quantity x unit_price
            $table->decimal('unit_cost', 15, 6)->nullable(); // cost used to restock

            $table->string('customer_name', 150)->nullable();
            $table->string('customer_phone', 30)->nullable();

            // Money: balance_applied reduces an unpaid sale balance; the rest is refundable.
            $table->decimal('balance_applied', 15, 2)->default(0);
            $table->decimal('refundable_amount', 15, 2)->default(0);
            $table->decimal('refunded_amount', 15, 2)->default(0);
            $table->string('refund_method', 20)->nullable();   // cash | bank
            $table->foreignId('store_debt_id')->nullable()->constrained('store_debts')->restrictOnDelete();

            $table->string('condition', 20)->default('restock'); // restock | damaged
            $table->string('reason', 500);
            $table->foreignId('store_daily_cash_record_id')->nullable()
                ->constrained('store_daily_cash_records')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['store_id', 'created_at']);
            $table->index('stock_sale_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_sale_returns');
    }
};

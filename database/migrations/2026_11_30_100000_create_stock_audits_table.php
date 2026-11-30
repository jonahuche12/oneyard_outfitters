<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_audits', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('stock_item_id');
            $table->unsignedBigInteger('store_id');

            // Quantities in the item's own unit (yard, kg, bale).
            $table->decimal('expected_quantity', 12, 3);
            $table->decimal('counted_quantity', 12, 3);

            // Signed: counted minus expected. Negative = shortage, positive = surplus.
            $table->decimal('variance', 12, 3);

            // Tolerance in force when the audit was recorded.
            $table->decimal('tolerance', 12, 3);

            $table->string('result', 10);
            $table->string('due_reason', 20);
            $table->text('note')->nullable();

            $table->foreignId('audited_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('audited_at');
            $table->date('business_date');
            $table->timestamps();

            // An audit must belong to a stock level the store actually holds.
            $table->foreign(
                ['stock_item_id', 'store_id'],
                'stock_audits_level_fk'
            )->references(['stock_item_id', 'store_id'])
                ->on('stock_levels')
                ->restrictOnDelete();

            $table->index(
                ['stock_item_id', 'store_id', 'audited_at'],
                'stock_audits_item_store_date_index'
            );
            $table->index(['store_id', 'business_date'], 'stock_audits_store_date_index');
            $table->index(['store_id', 'result'], 'stock_audits_store_result_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_audits');
    }
};

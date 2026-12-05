<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('store_credit_offers', function (Blueprint $table) {
            $table->foreignId('parent_offer_id')->nullable()->after('store_id')
                ->constrained('store_credit_offers')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('store_credit_offers', function (Blueprint $table) {
            $table->dropConstrainedForeignId('parent_offer_id');
        });
    }
};

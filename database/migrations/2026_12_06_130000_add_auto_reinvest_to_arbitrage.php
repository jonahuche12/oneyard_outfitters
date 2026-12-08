<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('arbitrage_partners', function (Blueprint $table) {
            $table->unsignedTinyInteger('auto_reinvest_percent')->default(0)->after('terms_accepted_at');
        });

        Schema::create('arbitrage_reinvest_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('old_percent');
            $table->unsignedTinyInteger('new_percent');
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->string('terms_version', 50)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });

        Schema::create('arbitrage_auto_reinvestments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('arbitrage_pool_share_id')->unique()->constrained('arbitrage_pool_shares')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedTinyInteger('percent');
            $table->decimal('share_amount', 15, 2);
            $table->decimal('amount', 15, 2)->default(0);
            $table->string('status', 10);
            $table->string('skip_reason', 40)->nullable();
            $table->foreignId('wallet_entry_id')->nullable()->unique()->constrained('staff_wallet_entries')->restrictOnDelete();
            $table->foreignId('principal_entry_id')->nullable()->unique()->constrained('arbitrage_principal_entries')->restrictOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('arbitrage_auto_reinvestments');
        Schema::dropIfExists('arbitrage_reinvest_settings');

        Schema::table('arbitrage_partners', function (Blueprint $table) {
            $table->dropColumn('auto_reinvest_percent');
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_rewards', function (Blueprint $table): void {
            $table->string('vendor', 20)->nullable()->after('vendor_reference');
        });

        // Every purchase made before this column existed went through VTpass.
        DB::table('customer_rewards')
            ->whereNotNull('vendor_reference')
            ->update(['vendor' => 'vtpass']);
    }

    public function down(): void
    {
        Schema::table('customer_rewards', function (Blueprint $table): void {
            $table->dropColumn('vendor');
        });
    }
};

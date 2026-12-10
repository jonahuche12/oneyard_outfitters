<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stock_audits', function (Blueprint $table) {
            // A redo is a NEW row pointing at the audit it replaces. The original is
            // never modified: it is superseded when another row points at it.
            $table->unsignedBigInteger('redoes_audit_id')->nullable()->after('note');
            $table->text('redo_reason')->nullable()->after('redoes_audit_id');

            $table->foreign('redoes_audit_id', 'stock_audits_redoes_fk')
                ->references('id')->on('stock_audits')
                ->restrictOnDelete();

            // One redo per audit (NULLs are allowed many times).
            $table->unique('redoes_audit_id', 'stock_audits_redoes_unique');
        });
    }

    public function down(): void
    {
        Schema::table('stock_audits', function (Blueprint $table) {
            $table->dropForeign('stock_audits_redoes_fk');
            $table->dropUnique('stock_audits_redoes_unique');
            $table->dropColumn(['redoes_audit_id', 'redo_reason']);
        });
    }
};

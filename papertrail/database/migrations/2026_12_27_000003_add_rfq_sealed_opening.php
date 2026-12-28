<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rfqs', function (Blueprint $table) {
            $table->unsignedBigInteger('opening_chair_id')->nullable()->index();
            $table->text('opening_public_key')->nullable();
            $table->dateTime('opening_at')->nullable();
        });
        Schema::table('rfq_supplier_quotations', function (Blueprint $table) {
            $table->longText('sealed_response')->nullable();
            $table->dateTime('opened_at')->nullable();
            $table->unsignedBigInteger('opened_by')->nullable();
        });
    }

    public function down(): void
    {
        if (DB::table('rfq_supplier_quotations')->whereNotNull('sealed_response')->exists()) {
            throw new RuntimeException('Open or preserve outstanding sealed quotations before rollback.');
        }
        Schema::table('rfq_supplier_quotations', fn (Blueprint $table) => $table->dropColumn(['sealed_response', 'opened_at', 'opened_by']));
        Schema::table('rfqs', fn (Blueprint $table) => $table->dropColumn(['opening_chair_id', 'opening_public_key', 'opening_at']));
    }
};

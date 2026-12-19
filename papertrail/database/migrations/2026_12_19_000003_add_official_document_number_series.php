<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('official_number_counters', function (Blueprint $table) {
            $table->string('document_type', 8);
            $table->string('fund', 3);
            $table->unsignedSmallInteger('year');
            $table->unsignedBigInteger('last_number')->default(0);
            $table->primary(['document_type', 'fund', 'year']);
        });
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('official_fund_code', 3)->nullable();
        });
        Schema::table('inspection_acceptance_records', function (Blueprint $table) {
            $table->string('legacy_iar_number')->nullable();
        });
        // Preserve the value older saved reports printed in their IAR No. box.
        DB::table('inspection_acceptance_records')->update(['legacy_iar_number' => DB::raw('document_reference_number')]);
    }

    public function down(): void
    {
        Schema::table('inspection_acceptance_records', function (Blueprint $table) {
            $table->dropColumn('legacy_iar_number');
        });
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropColumn('official_fund_code');
        });
        Schema::dropIfExists('official_number_counters');
    }
};

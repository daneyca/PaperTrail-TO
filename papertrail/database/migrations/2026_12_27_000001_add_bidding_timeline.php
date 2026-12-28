<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitive_bidding_records', function (Blueprint $table) {
            $table->json('bidding_timeline')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('competitive_bidding_records', function (Blueprint $table) {
            $table->dropColumn('bidding_timeline');
        });
    }
};

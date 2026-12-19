<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('competitive_bidding_suppliers', function (Blueprint $table) {
            $table->string('mobile_number', 16)->nullable();
            $table->unsignedInteger('decision_revision')->default(0);
        });

        Schema::create('bidder_decision_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_id')->constrained('competitive_bidding_suppliers')->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('revision');
            $table->string('decision', 24);
            $table->string('channel', 8);
            $table->string('recipient')->nullable();
            $table->string('status', 24);
            $table->unsignedInteger('attempt')->default(0);
            $table->string('provider_reference')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
            $table->unique(['supplier_id', 'revision', 'channel'], 'bidder_decision_channel_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bidder_decision_notices');
        Schema::table('competitive_bidding_suppliers', function (Blueprint $table) {
            $table->dropColumn(['mobile_number', 'decision_revision']);
        });
    }
};

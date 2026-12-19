<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budget_reviews', function (Blueprint $table) {
            $table->foreignId('approved_by_login_id')->nullable()->constrained('users')->nullOnDelete();
            $table->json('approved_funding_details')->nullable();
        });

        Schema::table('accounting_reviews', function (Blueprint $table) {
            $table->foreignId('approved_by_login_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('budget_review_id')->nullable()->unique()->constrained('budget_reviews')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('budget_review_id');
            $table->dropConstrainedForeignId('approved_by_login_id');
        });

        Schema::table('budget_reviews', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by_login_id');
            $table->dropColumn('approved_funding_details');
        });
    }
};

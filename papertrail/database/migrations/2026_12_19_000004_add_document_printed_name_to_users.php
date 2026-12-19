<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('document_printed_name')->nullable());
        DB::table('users')->where('user_id', 'MO-001')->where('name', 'Office of the Municipal Mayor')
            ->whereNull('principal_user_id')->whereNull('typed_signature_name')
            ->update(['document_printed_name' => 'Rod Ivan Cuares Pano']);
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('document_printed_name'));
    }
};

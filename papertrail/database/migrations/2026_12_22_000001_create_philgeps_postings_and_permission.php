<?php

use App\Models\Permission;
use App\Models\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('philgeps_postings', function (Blueprint $table) {
            $table->id();
            $table->string('related_document_type', 255);
            $table->unsignedBigInteger('related_document_id');
            $table->string('philgeps_reference_number')->nullable();
            $table->string('project_title');
            $table->date('posting_date')->nullable();
            $table->dateTime('closing_at')->nullable();
            $table->text('posting_url')->nullable();
            $table->string('status', 32)->default('pending_posting');
            $table->text('remarks')->nullable();
            $table->foreignId('created_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->date('last_reminder_date')->nullable();
            $table->timestamps();

            $table->index(['status', 'closing_at'], 'philgeps_status_closing_idx');
            $table->index(['related_document_type', 'related_document_id'], 'philgeps_related_document_idx');
            $table->index('philgeps_reference_number', 'philgeps_reference_idx');
        });

        $permission = Permission::updateOrCreate(
            ['key' => 'philgeps.monitor'],
            [
                'name' => 'PhilGEPS Monitoring',
                'group' => 'PhilGEPS',
                'description' => 'View and manage manually recorded PhilGEPS posting information.',
            ],
        );

        Role::query()->where('code', 'bac_secretariat')->first()?->permissions()->syncWithoutDetaching([$permission->id]);
    }

    public function down(): void
    {
        $permission = Permission::query()->where('key', 'philgeps.monitor')->first();

        if ($permission) {
            $permission->roles()->detach();
            $permission->delete();
        }

        Schema::dropIfExists('philgeps_postings');
    }
};

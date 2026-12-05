<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        'catalogue.view', 'catalogue.create', 'catalogue.edit', 'catalogue.publish', 'catalogue.archive',
        'pricing.view', 'pricing.edit', 'inventory.view', 'inventory.adjust',
        'catalogue.media', 'catalogue.certificates', 'catalogue.audit',
    ];

    public function up(): void
    {
        Schema::create('catalogue_audit_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('resource', 40);
            $table->unsignedBigInteger('resource_id');
            $table->string('action', 24);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('reason', 255);
            $table->timestamp('created_at');
            $table->index(['resource', 'resource_id', 'id']);
        });

        DB::table('roles')->insertOrIgnore(['name' => 'administrator']);
        $role = DB::table('roles')->where('name', 'administrator')->value('id');

        foreach (self::PERMISSIONS as $permission) {
            DB::table('permissions')->insertOrIgnore(['name' => $permission]);
            DB::table('permission_role')->insertOrIgnore([
                'permission_id' => DB::table('permissions')->where('name', $permission)->value('id'),
                'role_id' => $role,
            ]);
        }
    }

    public function down(): void
    {
        DB::table('permissions')->whereIn('name', self::PERMISSIONS)->delete();
        Schema::dropIfExists('catalogue_audit_events');
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const PERMISSIONS = [
        'orders.view',
        'orders.transition',
        'fulfilment.pack',
        'fulfilment.dispatch',
        'fulfilment.approve_high_value',
        'finance.invoices',
        'finance.refunds',
        'finance.reconcile',
        'returns.view',
        'returns.manage',
        'returns.inspect',
        'cms.view',
        'cms.edit',
        'cms.publish',
        'promotions.view',
        'promotions.edit',
        'reports.view',
        'reports.export',
        'support.view',
        'support.manage',
        'notifications.view',
        'notifications.retry',
        'audit.view',
    ];

    public function up(): void
    {
        Schema::create('shipments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->enum('direction', ['outbound', 'return'])->default('outbound');
            $table->string('carrier', 80);
            $table->string('tracking_number', 120)->nullable()->unique();
            $table->decimal('insured_value', 18, 2);
            $table->boolean('high_value_approval_required')->default(false);
            $table->enum('status', ['pending', 'packed', 'approved', 'dispatched', 'delivered', 'cancelled'])->default('pending');
            $table->dateTime('dispatched_at', 6)->nullable();
            $table->dateTime('delivered_at', 6)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'direction']);
        });

        Schema::create('shipment_approvals', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('approver_id')->constrained('users')->restrictOnDelete();
            $table->enum('decision', ['approved', 'rejected']);
            $table->decimal('threshold_amount', 18, 2);
            $table->string('reason', 255);
            $table->dateTime('created_at', 6);
        });

        Schema::create('custody_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shipment_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_piece_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('event_type', 48);
            $table->string('notes', 500);
            $table->dateTime('created_at', 6);
            $table->index(['shipment_id', 'id']);
        });

        Schema::create('invoices', function (Blueprint $table): void {
            $table->id();
            $table->string('invoice_number', 32)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->string('trigger_event', 48);
            $table->char('currency', 3)->default('INR');
            $table->decimal('subtotal', 18, 2);
            $table->decimal('discount_total', 18, 2);
            $table->decimal('shipping_total', 18, 2);
            $table->decimal('tax_total', 18, 2);
            $table->decimal('payable_total', 18, 2);
            $table->json('snapshot');
            $table->string('pdf_path', 500);
            $table->foreignId('issued_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('issued_at', 6);
            $table->unique(['order_id', 'trigger_event']);
        });

        Schema::create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 36)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('reason', 500);
            $table->boolean('is_defective')->default(false);
            $table->boolean('is_custom_or_engraved')->default(false);
            $table->enum('status', ['requested', 'reviewed', 'approved', 'rejected', 'received', 'inspected', 'refund_approved', 'closed'])->default('requested');
            $table->json('evidence_paths');
            $table->string('resolution_notes', 500)->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('return_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('return_request_id')->constrained()->restrictOnDelete();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('inventory_piece_id')->nullable()->constrained()->restrictOnDelete();
            $table->unsignedInteger('quantity');
            $table->enum('inspection_status', ['pending', 'restockable', 'damaged', 'quarantined'])->default('pending');
            $table->string('inspection_notes', 500)->nullable();
            $table->foreignId('inspected_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->dateTime('inspected_at', 6)->nullable();
            $table->char('disposition_event_key', 64)->nullable()->unique();
            $table->timestamps();
        });

        Schema::create('refunds', function (Blueprint $table): void {
            $table->id();
            $table->char('public_id', 36)->unique();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->foreignId('payment_attempt_id')->constrained()->restrictOnDelete();
            $table->foreignId('return_request_id')->nullable()->constrained()->restrictOnDelete();
            $table->decimal('amount', 18, 2);
            $table->char('currency', 3)->default('INR');
            $table->string('reason', 500);
            $table->enum('status', ['pending', 'approved', 'succeeded', 'failed'])->default('pending');
            $table->char('idempotency_key_hash', 64)->unique();
            $table->string('provider_refund_id', 120)->nullable()->unique();
            $table->foreignId('approved_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('processed_at', 6)->nullable();
            $table->timestamps();
            $table->index(['order_id', 'status']);
        });

        Schema::create('credit_notes', function (Blueprint $table): void {
            $table->id();
            $table->string('credit_note_number', 32)->unique();
            $table->foreignId('invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('refund_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('trigger_key', 120)->unique();
            $table->decimal('amount', 18, 2);
            $table->char('currency', 3)->default('INR');
            $table->string('reason', 500);
            $table->json('snapshot');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('issued_at', 6);
        });

        Schema::create('cms_pages', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 120)->unique();
            $table->string('title', 180);
            $table->unsignedBigInteger('published_version_id')->nullable();
            $table->timestamps();
        });

        Schema::create('cms_versions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cms_page_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('version_number');
            $table->string('title', 180);
            $table->text('body_html');
            $table->text('static_fallback_text');
            $table->string('seo_title', 160)->nullable();
            $table->string('seo_description', 300)->nullable();
            $table->enum('status', ['draft', 'published', 'archived'])->default('draft');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->dateTime('created_at', 6);
            $table->unique(['cms_page_id', 'version_number']);
        });

        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->foreign('published_version_id')->references('id')->on('cms_versions')->nullOnDelete();
        });

        Schema::create('cms_publications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('cms_page_id')->constrained()->restrictOnDelete();
            $table->foreignId('cms_version_id')->constrained()->restrictOnDelete();
            $table->enum('action', ['publish', 'rollback']);
            $table->foreignId('actor_id')->constrained('users')->restrictOnDelete();
            $table->string('reason', 255);
            $table->dateTime('created_at', 6);
        });

        Schema::create('support_tickets', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->enum('type', ['inquiry', 'callback', 'appointment'])->default('inquiry');
            $table->string('customer_name', 120);
            $table->string('customer_email', 255);
            $table->string('customer_phone', 32)->nullable();
            $table->string('subject', 180);
            $table->text('message');
            $table->enum('status', ['open', 'assigned', 'resolved', 'closed'])->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['status', 'id']);
        });

        Schema::create('notifications_outbox', function (Blueprint $table): void {
            $table->id();
            $table->string('event_key', 128)->unique();
            $table->enum('channel', ['email', 'sms'])->default('email');
            $table->string('template', 64);
            $table->string('recipient_masked', 180);
            $table->text('recipient_encrypted');
            $table->foreignId('order_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('support_ticket_id')->nullable()->constrained()->restrictOnDelete();
            $table->json('payload');
            $table->enum('status', ['pending', 'sent', 'failed'])->default('pending');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->unsignedSmallInteger('max_attempts')->default(3);
            $table->string('last_error', 500)->nullable();
            $table->dateTime('next_retry_at')->nullable();
            $table->dateTime('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'next_retry_at', 'id']);
        });

        Schema::create('operations_audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->restrictOnDelete();
            $table->string('action', 64);
            $table->string('resource_type', 64);
            $table->string('resource_id', 64);
            $table->json('before')->nullable();
            $table->json('after')->nullable();
            $table->string('reason', 255);
            $table->dateTime('created_at', 6);
            $table->index(['resource_type', 'resource_id', 'id']);
            $table->index(['actor_id', 'created_at', 'id']);
        });

        // Grant all operational permissions to administrator role and seed least-privilege business roles.
        DB::table('roles')->insertOrIgnore(['name' => 'administrator']);
        $adminRoleId = DB::table('roles')->where('name', 'administrator')->value('id');
        foreach (['admin.access', ...self::PERMISSIONS] as $name) {
            DB::table('permissions')->insertOrIgnore(['name' => $name]);
            $permId = DB::table('permissions')->where('name', $name)->value('id');
            DB::table('permission_role')->insertOrIgnore(['permission_id' => $permId, 'role_id' => $adminRoleId]);
        }

        $roleMatrix = [
            'content_editor' => ['admin.access', 'cms.view', 'cms.edit', 'catalogue.view'],
            'pricing_finance' => ['admin.access', 'pricing.view', 'pricing.edit', 'orders.view', 'finance.invoices', 'finance.refunds', 'finance.reconcile', 'reports.view', 'reports.export', 'audit.view'],
            'fulfilment_staff' => ['admin.access', 'orders.view', 'orders.transition', 'fulfilment.pack', 'fulfilment.dispatch', 'returns.view', 'returns.inspect', 'inventory.view'],
            'support_agent' => ['admin.access', 'support.view', 'support.manage', 'orders.view', 'returns.view', 'notifications.view', 'notifications.retry'],
            'auditor' => ['admin.access', 'orders.view', 'reports.view', 'audit.view', 'catalogue.audit', 'notifications.view'],
        ];

        foreach ($roleMatrix as $roleName => $perms) {
            DB::table('roles')->insertOrIgnore(['name' => $roleName]);
            $roleId = DB::table('roles')->where('name', $roleName)->value('id');
            foreach ($perms as $perm) {
                DB::table('permissions')->insertOrIgnore(['name' => $perm]);
                $permId = DB::table('permissions')->where('name', $perm)->value('id');
                DB::table('permission_role')->insertOrIgnore(['permission_id' => $permId, 'role_id' => $roleId]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('cms_pages', function (Blueprint $table): void {
            $table->dropForeign(['published_version_id']);
        });

        foreach ([
            'operations_audit_logs',
            'notifications_outbox',
            'support_tickets',
            'cms_publications',
            'cms_versions',
            'cms_pages',
            'credit_notes',
            'refunds',
            'return_items',
            'return_requests',
            'invoices',
            'custody_events',
            'shipment_approvals',
            'shipments',
        ] as $table) {
            Schema::dropIfExists($table);
        }

        DB::table('permissions')->whereIn('name', self::PERMISSIONS)->delete();
    }
};

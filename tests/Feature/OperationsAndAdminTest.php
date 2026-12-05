<?php

namespace Tests\Feature;

use App\Models\CmsPage;
use App\Models\Invoice;
use App\Models\MetalGrade;
use App\Models\NotificationOutbox;
use App\Models\Order;
use App\Models\ProductVariant;
use App\Models\Role;
use App\Models\Shipment;
use App\Models\User;
use App\Services\Commerce\CartService;
use App\Services\Commerce\CheckoutQuoteService;
use App\Services\Commerce\OrderCheckoutService;
use App\Services\Commerce\PaymentSandboxService;
use App\Services\Commerce\PaymentWebhookService;
use App\Services\Operations\SupportAndNotificationService;
use App\Services\Pricing\RateVersionService;
use Database\Seeders\SyntheticCatalogueSeeder;
use Database\Seeders\SyntheticCommerceSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use LogicException;
use Tests\TestCase;

class OperationsAndAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_fulfilment_high_value_approval_custody_and_immutable_invoice_workflow(): void
    {
        Storage::fake('local');
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);

        // Create a high-value confirmed order (>= INR 50,000) using qty 2 of DEMO-003-1 (~38k -> let's use qty 3 => ~58k).
        $customer = User::factory()->create();
        $order = $this->createCapturedOrder($customer, 'DEMO-003-1', 3, 'Meera Kapoor');

        // Captured payment automatically issued ONE immutable PDF invoice.
        $invoice = Invoice::query()->where('order_id', $order->id)->firstOrFail();
        $this->assertDatabaseCount('invoices', 1);
        Storage::disk('local')->assertExists($invoice->pdf_path);

        // Customer owner can download PDF; another customer is denied (403).
        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version])
            ->get('/orders/'.$order->order_number.'/invoice')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $other = User::factory()->create();
        $this->actingAs($other)->withSession(['identity.version' => $other->auth_version])
            ->get('/orders/'.$order->order_number.'/invoice')
            ->assertForbidden();

        // Subsequent rate update does NOT alter issued invoice, and direct mutation throws LogicException.
        $grade = MetalGrade::query()->where('code', '22k')->firstOrFail();
        app(RateVersionService::class)->publish($grade, [
            'currency' => 'INR',
            'rate_per_gram' => '9500.000000',
            'effective_at' => now()->toISOString(),
            'source' => 'Post-invoice rate update',
        ], User::factory()->create());
        $this->assertSame($order->payable_total, $invoice->fresh()->payable_total);

        // Fulfilment staff packs high-value order; invalid transition & unapproved dispatch are blocked.
        $fulfilment = $this->staffWithRole('fulfilment_staff');
        $this->postJson('/api/v1/admin/operations/orders/'.$order->id.'/transitions', [
            'status' => 'delivered',
            'reason' => 'Invalid jump must fail',
        ])->assertStatus(409)->assertJsonPath('reason', 'invalid_order_transition');

        $shipmentId = $this->postJson('/api/v1/admin/operations/orders/'.$order->id.'/pack', [
            'carrier' => 'Sequel Insured',
            'notes' => 'Tamper-evident seal applied',
        ])->assertCreated()
            ->assertJsonPath('data.high_value_approval_required', true)
            ->json('data.id');

        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/dispatch', [
            'tracking_number' => 'SEQ-HIGH-0001',
        ])->assertStatus(409)->assertJsonPath('reason', 'high_value_approval_required');

        // Fulfilment staff lacks high-value approval permission (403).
        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/approve', [
            'decision' => 'approved',
            'reason' => 'Self-approval must fail',
        ])->assertForbidden();

        // Administrator approves high-value dispatch -> dispatch & delivery succeed with custody records.
        $admin = $this->staffWithRole('administrator');
        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/approve', [
            'decision' => 'approved',
            'reason' => 'Verified insured courier manifest',
        ])->assertCreated();

        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/dispatch', [
            'tracking_number' => 'SEQ-HIGH-0001',
            'notes' => 'Handed to Sequel courier',
        ])->assertOk()->assertJsonPath('data.status', 'dispatched');

        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/deliver', [
            'notes' => 'Signed delivery by recipient',
        ])->assertOk()->assertJsonPath('data.status', 'delivered');

        $this->assertSame('delivered', $order->fresh()->status);
        $this->assertDatabaseHas('custody_events', ['shipment_id' => $shipmentId, 'event_type' => 'handed_to_carrier']);
        $this->assertDatabaseHas('operations_audit_logs', ['actor_id' => $admin->id, 'action' => 'dispatch_approval_approved']);

        $this->expectException(LogicException::class);
        $invoice->update(['payable_total' => '1.00']);
    }

    public function test_returns_inspection_quarantine_and_capped_idempotent_refunds(): void
    {
        Storage::fake('local');
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);

        $customer = User::factory()->create();
        $order = $this->createCapturedOrder($customer, 'DEMO-003-1', 2, 'Nisha Verma');
        $variant = ProductVariant::query()->where('sku', 'DEMO-003-1')->firstOrFail();

        // Deliver order so returns are eligible.
        $admin = $this->staffWithRole('administrator');
        $shipmentId = $this->postJson('/api/v1/admin/operations/orders/'.$order->id.'/pack', ['carrier' => 'Insured'])->assertCreated()->json('data.id');
        if (Shipment::findOrFail($shipmentId)->high_value_approval_required) {
            $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/approve', ['decision' => 'approved', 'reason' => 'Approved'])->assertCreated();
        }
        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/dispatch', ['tracking_number' => 'TRK-RET-1'])->assertOk();
        $this->postJson('/api/v1/admin/operations/shipments/'.$shipmentId.'/deliver')->assertOk();

        $orderItem = $order->items()->firstOrFail();

        // Custom/engraved non-defective return is automatically excluded (rejected).
        $this->actingAs($customer)->withSession(['identity.version' => $customer->auth_version]);
        $this->post('/api/v1/orders/'.$order->order_number.'/returns', [
            'reason' => 'Changed mind on engraved ring',
            'is_custom_or_engraved' => true,
            'is_defective' => false,
            'items' => [['order_item_id' => $orderItem->id, 'quantity' => 1]],
        ], ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.status', 'rejected');

        // Defective return with photo evidence is accepted for review.
        $returnData = $this->post('/api/v1/orders/'.$order->order_number.'/returns', [
            'reason' => 'Clasp defect on arrival',
            'is_custom_or_engraved' => true,
            'is_defective' => true,
            'items' => [['order_item_id' => $orderItem->id, 'quantity' => 1]],
            'evidence' => [UploadedFile::fake()->image('defect.jpg')],
        ], ['Accept' => 'application/json'])->assertCreated()->json('data');

        $returnId = $returnData['id'];
        $returnItemId = $returnData['items'][0]['id'];
        $this->assertSame('requested', $returnData['status']);

        // Staff reviews, receives, and inspects as damaged -> held in quarantine, NEVER added to available stock!
        $availableBefore = (int) $variant->inventoryBalance()->firstOrFail()->available;
        $this->staffWithRole('administrator');
        $this->postJson('/api/v1/admin/operations/returns/'.$returnId.'/review', ['decision' => 'approved', 'notes' => 'Approved defective collection'])->assertOk();
        $this->postJson('/api/v1/admin/operations/returns/'.$returnId.'/receive', ['notes' => 'Parcel received'])->assertOk();
        $this->postJson('/api/v1/admin/operations/return-items/'.$returnItemId.'/inspect', [
            'disposition' => 'damaged',
            'notes' => 'Broken clasp verified; hold in quarantine',
        ])->assertOk();

        // Duplicate inspection disposition is blocked.
        $this->postJson('/api/v1/admin/operations/return-items/'.$returnItemId.'/inspect', [
            'disposition' => 'restockable',
            'notes' => 'Cannot re-inspect',
        ])->assertStatus(409)->assertJsonPath('reason', 'disposition_already_committed');

        $this->assertDatabaseHas('inventory_balances', [
            'variant_id' => $variant->id,
            'available' => $availableBefore,
            'quarantined' => 1,
        ]);

        // Capped idempotent refund: replay same key returns single refund, over-cap rejected (409), CreditNote issued.
        $half = '10000.00';
        $first = $this->postJson('/api/v1/admin/operations/orders/'.$order->id.'/refunds', [
            'amount' => $half,
            'reason' => 'Partial defective refund',
            'idempotency_key' => 'refund-key-cap-test-01',
            'return_request_id' => $returnId,
        ])->assertCreated()->json('data');

        $replay = $this->postJson('/api/v1/admin/operations/orders/'.$order->id.'/refunds', [
            'amount' => $half,
            'reason' => 'Partial defective refund',
            'idempotency_key' => 'refund-key-cap-test-01',
            'return_request_id' => $returnId,
        ])->assertCreated()->json('data');

        $this->assertSame($first['id'], $replay['id']);
        $this->assertDatabaseCount('refunds', 1);
        $this->assertDatabaseCount('credit_notes', 1);

        // Attempt refund exceeding remaining captured balance -> 409 refund_cap_exceeded.
        $this->postJson('/api/v1/admin/operations/orders/'.$order->id.'/refunds', [
            'amount' => $order->payable_total,
            'reason' => 'Over-cap refund attempt',
            'idempotency_key' => 'refund-key-cap-test-02',
        ])->assertStatus(409)->assertJsonPath('reason', 'refund_cap_exceeded');
        $this->assertDatabaseCount('refunds', 1);
    }

    public function test_cms_sanitization_draft_publish_rollback_and_rbac_boundary(): void
    {
        // Content editor can create draft (HTML sanitized), cannot publish or export CSV or change rates.
        $this->staffWithRole('content_editor');

        $v1 = $this->postJson('/api/v1/admin/operations/cms/drafts', [
            'slug' => 'craftsmanship',
            'title' => 'Our Craftsmanship',
            'body_html' => '<p>Hand-finished gold.</p><script>alert("xss")</script><a href="javascript:alert(1)">bad</a>',
            'static_fallback_text' => 'Hand-finished gold jewellery crafted in small batches.',
            'reason' => 'Initial draft',
        ])->assertCreated()->json('data');

        $this->assertStringNotContainsString('<script', $v1['body_html']);
        $this->assertStringNotContainsString('javascript:', $v1['body_html']);
        $this->assertStringContainsString('<p>Hand-finished gold.</p>', $v1['body_html']);

        // Unpublished draft is hidden publicly.
        $this->get('/pages/craftsmanship')->assertNotFound();

        // Content editor cannot publish CMS, export CSV, or change metal rates.
        $page = CmsPage::query()->where('slug', 'craftsmanship')->firstOrFail();
        $this->postJson('/api/v1/admin/operations/cms/pages/'.$page->id.'/publish/'.$v1['id'], ['reason' => 'Denied'])->assertForbidden();
        $this->get('/api/v1/admin/operations/reports/orders.csv')->assertForbidden();
        $this->postJson('/api/v1/admin/catalogue/rates', [])->assertForbidden();

        // Administrator publishes v1, creates & publishes v2, then rolls back to v1.
        $this->staffWithRole('administrator');
        $this->postJson('/api/v1/admin/operations/cms/pages/'.$page->id.'/publish/'.$v1['id'], ['reason' => 'Launch v1'])->assertOk();
        $this->get('/pages/craftsmanship')->assertOk()->assertSee('Hand-finished gold.');

        $v2 = $this->postJson('/api/v1/admin/operations/cms/drafts', [
            'slug' => 'craftsmanship',
            'title' => 'Our Craftsmanship v2',
            'body_html' => '<p>Updated atelier story v2.</p>',
            'static_fallback_text' => 'Updated atelier story v2.',
            'reason' => 'Draft v2',
        ])->assertCreated()->json('data');

        $this->postJson('/api/v1/admin/operations/cms/pages/'.$page->id.'/publish/'.$v2['id'], ['reason' => 'Launch v2'])->assertOk();
        $this->get('/pages/craftsmanship')->assertOk()->assertSee('Updated atelier story v2.');

        $this->postJson('/api/v1/admin/operations/cms/pages/'.$page->id.'/rollback/'.$v1['id'], ['reason' => 'Revert to v1'])->assertOk();
        $this->get('/pages/craftsmanship')->assertOk()->assertSee('Hand-finished gold.')->assertDontSee('Updated atelier story v2.');
    }

    public function test_csv_formula_injection_neutralization_and_notification_outage_retry_recovery(): void
    {
        Storage::fake('local');
        $this->seed([SyntheticCatalogueSeeder::class, SyntheticCommerceSeeder::class]);

        // Place order whose recipient name attempts CSV formula injection.
        $customer = User::factory()->create(['email' => 'priya@example.test']);
        $order = $this->createCapturedOrder($customer, 'DEMO-003-1', 1, "=CMD|' /C calc'!A0");

        // Finance user exports CSV -> formula cell is neutralized with leading apostrophe and audited.
        $finance = $this->staffWithRole('pricing_finance');
        $csv = $this->get('/api/v1/admin/operations/reports/orders.csv')
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->getContent();

        $this->assertStringContainsString("'=CMD|' /C calc'!A0", $csv);
        $this->assertDatabaseHas('operations_audit_logs', ['actor_id' => $finance->id, 'action' => 'report_csv_exported']);

        $summary = $this->getJson('/api/v1/admin/operations/reports/summary')->assertOk()->json('data');
        $this->assertSame($order->payable_total, $summary['captured_total']);
        $this->assertSame($order->payable_total, $summary['net_sales_total']);

        // Simulate notification outage: delivery fails without affecting the confirmed order!
        $notifService = app(SupportAndNotificationService::class);
        $notification = NotificationOutbox::query()->where('event_key', 'order-confirmed:'.$order->id)->firstOrFail();
        $this->assertSame('p***@example.test', $notification->recipient_masked);

        // Exhaust retries during simulated outage.
        config()->set('operations.simulate_notification_outage', true);
        for ($i = 0; $i < 3; $i++) {
            $notification->refresh();
            $notification->update(['next_retry_at' => now()->subMinute()]);
            $notifService->dispatchPending(25, simulateOutage: true);
        }
        $notification->refresh();
        $this->assertSame('failed', $notification->status);
        $this->assertSame('confirmed', $order->fresh()->status);

        // Support agent queues manual retry; outage clears; cron command recovers and sends ONCE without duplicates.
        config()->set('operations.simulate_notification_outage', false);
        $this->staffWithRole('support_agent');
        $this->postJson('/api/v1/admin/operations/notifications/'.$notification->id.'/retry', [
            'reason' => 'SMTP restored',
        ])->assertOk()->assertJsonPath('data.status', 'pending');

        $this->artisan('notifications:dispatch', ['--limit' => 25])
            ->expectsOutput('Dispatched 1 notifications (0 failed).')
            ->assertSuccessful();

        // Second cron run sends 0 (no duplicate sends!).
        $this->artisan('notifications:dispatch', ['--limit' => 25])
            ->expectsOutput('Dispatched 0 notifications (0 failed).')
            ->assertSuccessful();

        $this->assertSame('sent', $notification->fresh()->status);
    }

    private function createCapturedOrder(User $customer, string $sku, int $quantity, string $recipientName): Order
    {
        $variant = ProductVariant::query()->where('sku', $sku)->firstOrFail();
        $carts = app(CartService::class);
        $cart = $carts->current($customer, null, create: true);
        $carts->addItem($cart, $variant, $quantity);

        $quote = app(CheckoutQuoteService::class)->create($cart->fresh(), $customer, null, '400001', 'insured_express');
        $placed = app(OrderCheckoutService::class)->placeOrder($cart->fresh(), $quote, [
            'customer_email' => $customer->email,
            'customer_phone' => '+91 9820012345',
            'shipping_address' => [
                'recipient_name' => $recipientName,
                'phone' => '+91 9820012345',
                'line1' => '10 Altamount Road',
                'city' => 'Mumbai',
                'state' => 'Maharashtra',
                'postcode' => '400001',
                'country' => 'IN',
            ],
        ], 'ops-order-key-'.uniqid(), $customer, null);

        $order = $placed['order'];
        $sandbox = app(PaymentSandboxService::class);
        $attempt = $sandbox->createAttempt($order, 'ops-attempt-key-'.uniqid());
        $body = json_encode([
            'event_id' => 'ops_evt_'.uniqid(),
            'event_type' => 'payment.captured',
            'provider_order_id' => $attempt->provider_order_id,
            'provider_payment_id' => 'ops_pay_'.uniqid(),
            'amount' => $attempt->expected_amount,
            'currency' => 'INR',
        ], JSON_THROW_ON_ERROR);
        app(PaymentWebhookService::class)->handle($body, $sandbox->signPayload($body));

        return $order->fresh(['items', 'invoices', 'capture']);
    }

    private function staffWithRole(string $roleName): User
    {
        $user = User::factory()->create();
        $user->forceFill(['totp_secret' => 'TEST-ONLY'])->save();
        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->attach($role);
        $this->actingAs($user)->withSession([
            'identity.version' => $user->auth_version,
            'staff.verified' => [$user->id, $user->auth_version],
        ]);

        return $user;
    }
}

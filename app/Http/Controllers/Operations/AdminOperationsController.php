<?php

namespace App\Http\Controllers\Operations;

use App\Models\CmsPage;
use App\Models\CmsVersion;
use App\Models\Coupon;
use App\Models\Invoice;
use App\Models\NotificationOutbox;
use App\Models\OperationsAuditLog;
use App\Models\Order;
use App\Models\PaymentException;
use App\Models\ReturnItem;
use App\Models\ReturnRequest;
use App\Models\Shipment;
use App\Models\SupportTicket;
use App\Services\Commerce\CommerceException;
use App\Services\Operations\CmsAndPromotionService;
use App\Services\Operations\InvoiceService;
use App\Services\Operations\OrderOperationsService;
use App\Services\Operations\ReportingAndExportService;
use App\Services\Operations\ReturnAndRefundService;
use App\Services\Operations\SupportAndNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminOperationsController
{
    public function __construct(
        private OrderOperationsService $orders,
        private InvoiceService $invoices,
        private ReturnAndRefundService $returns,
        private CmsAndPromotionService $cms,
        private ReportingAndExportService $reports,
        private SupportAndNotificationService $support,
    ) {}

    public function dashboard(Request $request): View
    {
        $user = $request->user();

        return view('admin.operations', [
            'summary' => $user->hasPermission('reports.view') ? $this->reports->summary() : null,
            'orders' => $user->hasPermission('orders.view') ? Order::query()->with(['shipments', 'invoices'])->latest('id')->limit(15)->get() : collect(),
            'returns' => $user->hasPermission('returns.view') ? ReturnRequest::query()->with('order')->latest('id')->limit(15)->get() : collect(),
            'exceptions' => $user->hasPermission('finance.reconcile') ? PaymentException::query()->latest('id')->limit(15)->get() : collect(),
            'tickets' => $user->hasPermission('support.view') ? SupportTicket::query()->latest('id')->limit(15)->get() : collect(),
            'notifications' => $user->hasPermission('notifications.view') ? NotificationOutbox::query()->latest('id')->limit(15)->get() : collect(),
            'canExport' => $user->hasPermission('reports.export'),
        ]);
    }

    public function orders(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'orders.view');

        return response()->json(Order::query()->with(['items', 'shipments.approval', 'invoices', 'refunds'])->latest('id')->paginate(20));
    }

    public function transitionOrder(Request $request, Order $order): JsonResponse
    {
        $this->requirePermission($request, 'orders.transition');
        $data = $request->validate([
            'status' => ['required', 'string', 'max:32'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return $this->runDomain(fn () => response()->json(['data' => $this->orders->transitionOrder($order, $data['status'], $request->user(), $data['reason'])]));
    }

    public function packOrder(Request $request, Order $order): JsonResponse
    {
        $this->requirePermission($request, 'fulfilment.pack');
        $data = $request->validate([
            'carrier' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->orders->packOrder($order, $request->user(), $data['carrier'], $data['notes'] ?? 'Packed and sealed'),
        ], 201));
    }

    public function approveDispatch(Request $request, Shipment $shipment): JsonResponse
    {
        $this->requirePermission($request, 'fulfilment.approve_high_value');
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->orders->approveHighValueDispatch($shipment, $request->user(), $data['decision'], $data['reason']),
        ], 201));
    }

    public function dispatchShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $this->requirePermission($request, 'fulfilment.dispatch');
        $data = $request->validate([
            'tracking_number' => ['required', 'string', 'max:120'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->orders->dispatchShipment($shipment, $request->user(), $data['tracking_number'], $data['notes'] ?? 'Handed to insured carrier'),
        ]));
    }

    public function deliverShipment(Request $request, Shipment $shipment): JsonResponse
    {
        $this->requirePermission($request, 'fulfilment.dispatch');
        $data = $request->validate([
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->orders->markDelivered($shipment, $request->user(), $data['notes'] ?? 'Delivered to recipient'),
        ]));
    }

    public function issueInvoice(Request $request, Order $order): JsonResponse
    {
        $this->requirePermission($request, 'finance.invoices');

        return $this->runDomain(fn () => response()->json([
            'data' => $this->invoices->issueForOrder($order, $request->user()),
        ], 201));
    }

    public function downloadInvoice(Request $request, Invoice $invoice): StreamedResponse
    {
        $this->requirePermission($request, 'finance.invoices');
        $disk = Storage::disk('local');
        abort_unless($disk->exists($invoice->pdf_path), 404);

        return $disk->download($invoice->pdf_path, $invoice->invoice_number.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function returns(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'returns.view');

        return response()->json(ReturnRequest::query()->with(['order', 'items'])->latest('id')->paginate(20));
    }

    public function reviewReturn(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $this->requirePermission($request, 'returns.manage');
        $data = $request->validate([
            'decision' => ['required', 'in:approved,rejected'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->returns->reviewReturn($returnRequest, $request->user(), $data['decision'], $data['notes']),
        ]));
    }

    public function receiveReturn(Request $request, ReturnRequest $returnRequest): JsonResponse
    {
        $this->requirePermission($request, 'returns.inspect');
        $data = $request->validate(['notes' => ['nullable', 'string', 'max:500']]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->returns->markReceived($returnRequest, $request->user(), $data['notes'] ?? 'Received return parcel'),
        ]));
    }

    public function inspectReturnItem(Request $request, ReturnItem $returnItem): JsonResponse
    {
        $this->requirePermission($request, 'returns.inspect');
        $data = $request->validate([
            'disposition' => ['required', 'in:restockable,damaged,quarantined'],
            'notes' => ['required', 'string', 'max:500'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->returns->inspectItem($returnItem, $request->user(), $data['disposition'], $data['notes']),
        ]));
    }

    public function initiateRefund(Request $request, Order $order): JsonResponse
    {
        $this->requirePermission($request, 'finance.refunds');
        $data = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'reason' => ['required', 'string', 'max:500'],
            'idempotency_key' => ['required', 'string', 'min:12', 'max:128'],
            'return_request_id' => ['nullable', 'integer', 'exists:return_requests,id'],
        ]);

        $returnRequest = isset($data['return_request_id']) ? ReturnRequest::find($data['return_request_id']) : null;

        return $this->runDomain(fn () => response()->json([
            'data' => $this->returns->initiateRefund(
                $order,
                $data['amount'],
                $data['reason'],
                $data['idempotency_key'],
                $request->user(),
                $returnRequest,
            ),
        ], 201));
    }

    public function cmsPages(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'cms.view');

        return response()->json(['data' => CmsPage::query()->with(['publishedVersion', 'versions'])->latest('id')->get()]);
    }

    public function saveCmsDraft(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'cms.edit');
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            'title' => ['required', 'string', 'max:180'],
            'body_html' => ['required', 'string', 'max:20000'],
            'static_fallback_text' => ['required', 'string', 'max:10000'],
            'seo_title' => ['nullable', 'string', 'max:160'],
            'seo_description' => ['nullable', 'string', 'max:300'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->cms->saveDraft($data['slug'], $data, $request->user()),
        ], 201));
    }

    public function publishCmsVersion(Request $request, CmsPage $page, CmsVersion $version): JsonResponse
    {
        $this->requirePermission($request, 'cms.publish');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->cms->publish($page, $version, $request->user(), $data['reason'], 'publish'),
        ]));
    }

    public function rollbackCmsVersion(Request $request, CmsPage $page, CmsVersion $version): JsonResponse
    {
        $this->requirePermission($request, 'cms.publish');
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->cms->publish($page, $version, $request->user(), $data['reason'], 'rollback'),
        ]));
    }

    public function promotions(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'promotions.view');

        return response()->json(['data' => Coupon::query()->latest('id')->get()]);
    }

    public function savePromotion(Request $request, ?Coupon $coupon = null): JsonResponse
    {
        $this->requirePermission($request, 'promotions.edit');
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'regex:/^\d{1,12}(?:\.\d{1,4})?$/'],
            'min_subtotal' => ['nullable', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'max_discount' => ['nullable', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['nullable', 'boolean'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return $this->runDomain(fn () => response()->json([
            'data' => $this->cms->upsertCoupon($data, $request->user(), $data['reason'], $coupon),
        ], $coupon === null ? 201 : 200));
    }

    public function reportSummary(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'reports.view');

        return response()->json(['data' => $this->reports->summary()]);
    }

    public function exportOrdersCsv(Request $request): Response
    {
        $this->requirePermission($request, 'reports.export');
        $csv = $this->reports->exportOrdersCsv($request->user());

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="orders-report.csv"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function supportTickets(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'support.view');

        return response()->json(SupportTicket::query()->latest('id')->paginate(20));
    }

    public function updateSupportTicket(Request $request, SupportTicket $ticket): JsonResponse
    {
        $this->requirePermission($request, 'support.manage');
        $data = $request->validate([
            'status' => ['required', 'in:open,assigned,resolved,closed'],
            'assigned_to' => ['nullable', 'integer', 'exists:users,id'],
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json([
            'data' => $this->support->updateTicket($ticket, $data, $request->user(), $data['reason']),
        ]);
    }

    public function notifications(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'notifications.view');

        return response()->json(NotificationOutbox::query()->latest('id')->paginate(20));
    }

    public function retryNotification(Request $request, NotificationOutbox $notification): JsonResponse
    {
        $this->requirePermission($request, 'notifications.retry');
        $reason = (string) $request->input('reason', 'Manual staff notification retry');

        return $this->runDomain(fn () => response()->json([
            'data' => $this->support->retryNotification($notification, $request->user(), $reason),
        ]));
    }

    public function auditLogs(Request $request): JsonResponse
    {
        $this->requirePermission($request, 'audit.view');

        return response()->json(OperationsAuditLog::query()->latest('id')->paginate(30));
    }

    private function requirePermission(Request $request, string $permission): void
    {
        abort_unless($request->user()?->hasPermission($permission) === true, 403);
    }

    private function runDomain(callable $action): JsonResponse
    {
        try {
            return $action();
        } catch (CommerceException $error) {
            return response()->json([
                'reason' => $error->reason,
                'message' => $error->getMessage(),
                'details' => $error->details,
            ], $error->status);
        }
    }
}

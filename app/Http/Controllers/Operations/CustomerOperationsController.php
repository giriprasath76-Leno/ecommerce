<?php

namespace App\Http\Controllers\Operations;

use App\Models\CmsPage;
use App\Models\Invoice;
use App\Models\Order;
use App\Services\Commerce\CommerceException;
use App\Services\Commerce\OrderCheckoutService;
use App\Services\Operations\ReturnAndRefundService;
use App\Services\Operations\SupportAndNotificationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerOperationsController
{
    public function __construct(
        private OrderCheckoutService $orders,
        private ReturnAndRefundService $returns,
        private SupportAndNotificationService $support,
    ) {}

    public function showCmsPage(string $slug): View
    {
        $page = CmsPage::query()
            ->where('slug', $slug)
            ->whereNotNull('published_version_id')
            ->with('publishedVersion')
            ->firstOrFail();

        return view('operations.cms-page', ['page' => $page, 'version' => $page->publishedVersion]);
    }

    public function showSupport(): View
    {
        return view('operations.support');
    }

    public function submitSupport(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', 'in:inquiry,callback,appointment'],
            'customer_name' => ['required', 'string', 'max:120'],
            'customer_email' => ['required', 'email', 'max:255'],
            'customer_phone' => ['nullable', 'string', 'max:24'],
            'order_number' => ['nullable', 'string', 'max:32'],
            'subject' => ['required', 'string', 'max:180'],
            'message' => ['required', 'string', 'max:4000'],
        ]);

        $ticket = $this->support->createTicket($data, $request->user());

        if ($request->expectsJson()) {
            return response()->json(['data' => [
                'reference' => $ticket->reference,
                'type' => $ticket->type,
                'status' => $ticket->status,
            ]], 201);
        }

        return redirect()->route('support.show')->with('status', 'Request received. Reference: '.$ticket->reference);
    }

    public function downloadInvoice(Request $request, string $orderNumber): StreamedResponse
    {
        $order = $this->authorizeOrder($request, $orderNumber);
        $invoice = Invoice::query()->where('order_id', $order->id)->latest('id')->firstOrFail();
        $disk = Storage::disk('local');
        abort_unless($disk->exists($invoice->pdf_path), 404);

        return $disk->download($invoice->pdf_path, $invoice->invoice_number.'.pdf', [
            'Content-Type' => 'application/pdf',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function submitReturn(Request $request, string $orderNumber): JsonResponse
    {
        $order = $this->authorizeOrder($request, $orderNumber);
        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
            'is_defective' => ['nullable', 'boolean'],
            'is_custom_or_engraved' => ['nullable', 'boolean'],
            'items' => ['required', 'array', 'min:1', 'max:20'],
            'items.*.order_item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:20'],
            'evidence' => ['nullable', 'array', 'max:4'],
            'evidence.*' => ['file', 'image', 'mimes:jpg,jpeg,png', 'max:4096'],
        ]);

        $evidencePaths = [];
        if ($request->hasFile('evidence')) {
            foreach ($request->file('evidence') as $file) {
                $stored = $file->storeAs('return-evidence', Str::uuid().'.'.$file->extension(), 'local');
                if (is_string($stored)) {
                    $evidencePaths[] = $stored;
                }
            }
        }

        try {
            $return = $this->returns->submitReturn(
                $order,
                $request->user(),
                $data['items'],
                $data['reason'],
                $evidencePaths,
                (bool) ($data['is_defective'] ?? false),
                (bool) ($data['is_custom_or_engraved'] ?? false),
            );
        } catch (CommerceException $error) {
            return response()->json(['reason' => $error->reason, 'message' => $error->getMessage()], $error->status);
        }

        return response()->json(['data' => $return], 201);
    }

    private function authorizeOrder(Request $request, string $orderNumber): Order
    {
        $order = Order::query()->where('order_number', $orderNumber)->firstOrFail();
        $sessionTokens = $request->user() === null
            ? $request->session()->get(OrderCheckoutService::SESSION_GUEST_ORDERS_KEY, [])
            : [];
        $guestToken = $request->header('X-Guest-Order-Token')
            ?? $request->query('guest_token')
            ?? ($sessionTokens[$orderNumber] ?? null);

        abort_unless(
            $this->orders->canViewOrder($order, $request->user(), is_string($guestToken) ? $guestToken : null),
            403,
        );

        return $order;
    }
}

<?php

namespace App\Http\Controllers\Commerce;

use App\Services\Commerce\PaymentWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentWebhookController
{
    public function __construct(private PaymentWebhookService $webhooks) {}

    public function handle(Request $request): JsonResponse
    {
        $rawBody = $request->getContent();
        $signature = $request->header('X-Payment-Signature');
        $result = $this->webhooks->handle($rawBody, is_string($signature) ? $signature : null);

        return response()->json([
            'status' => $result['status'],
            'message' => $result['message'],
            'event_id' => $result['event_id'],
        ], $result['http_status']);
    }
}

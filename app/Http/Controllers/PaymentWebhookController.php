<?php

namespace App\Http\Controllers;

use App\Http\Requests\PaymentWebhookRequest;
use App\Services\Payments\PaymentWebhookService;
use Illuminate\Http\JsonResponse;

class PaymentWebhookController extends Controller
{
    public function __construct(private PaymentWebhookService $paymentWebhooks) {}

    public function store(PaymentWebhookRequest $request): JsonResponse
    {
        $this->paymentWebhooks->receiveEvent($request->eventPayload());

        return response()->json(['status' => 'accepted']);
    }
}

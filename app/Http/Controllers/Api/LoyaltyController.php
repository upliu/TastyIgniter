<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\LoyaltyLedger;
use App\Services\LoyaltyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class LoyaltyController extends Controller
{
    public function balance(Request $request, LoyaltyService $loyalty): JsonResponse
    {
        $customer = $request->attributes->get('wechat_customer');
        $wallet = $loyalty->wallet($customer);

        return response()->json([
            'balance' => $wallet->balance,
            'frozen' => $wallet->frozen,
            'available' => $wallet->available(),
            'rules' => $loyalty->rules(),
        ]);
    }

    public function ledger(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('wechat_customer');
        $rows = LoyaltyLedger::query()
            ->where('wechat_customer_id', $customer->id)
            ->orderByDesc('id')
            ->limit(50)
            ->get()
            ->map->toApiArray()
            ->values();

        return response()->json(['data' => $rows]);
    }
}

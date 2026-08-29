<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WechatAuthService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class WechatAuthController extends Controller
{
    public function login(Request $request, WechatAuthService $auth): JsonResponse
    {
        $request->validate([
            'code' => 'required|string',
            'nickname' => 'nullable|string|max:32',
        ]);

        try {
            return response()->json($auth->login($request->string('code')->toString(), $request->input('nickname')));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}

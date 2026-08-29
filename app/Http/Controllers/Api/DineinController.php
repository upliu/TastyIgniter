<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\CustomerAddress;
use App\Models\DineinSession;
use App\Models\DiningTable;
use App\Models\Location;
use App\Models\MenuItem;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Services\QuoteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use InvalidArgumentException;

class DineinController extends Controller
{
    public function bootstrap(Request $request): JsonResponse
    {
        $location = Location::query()->find($request->integer('location_id'))
            ?: Location::query()->first();
        $table = null;
        if ($request->filled('table_id')) {
            $table = DiningTable::query()
                ->where('location_id', $location?->id)
                ->where('is_active', true)
                ->find($request->integer('table_id'));
        }

        return response()->json([
            'location' => $location?->toApiArray(),
            'table' => $table?->toApiArray(),
            'theme' => [
                'primary' => '#E95C1A',
                'soft' => '#FFF4EC',
                'text' => '#2B2B2B',
                'line' => '#F0E6DC',
            ],
        ]);
    }

    public function locations(): JsonResponse
    {
        $rows = Location::query()->orderBy('id')->get()->map->toApiArray()->values();

        return response()->json(['data' => $rows]);
    }

    public function openSession(Request $request): JsonResponse
    {
        $data = $request->validate([
            'location_id' => 'required|integer',
            'table_id' => 'required|integer',
            'guest_count' => 'required|integer|min:1|max:8',
        ]);

        $table = DiningTable::query()
            ->where('is_active', true)
            ->where('location_id', $data['location_id'])
            ->find($data['table_id']);

        if (! $table) {
            return response()->json(['message' => '桌台不存在'], 422);
        }

        $customer = $request->attributes->get('wechat_customer');

        $session = DineinSession::query()->create([
            'location_id' => $table->location_id,
            'table_id' => $table->id,
            'wechat_customer_id' => $customer?->id,
            'guest_count' => $data['guest_count'],
            'status' => 'open',
        ]);

        $session->load('diningTable', 'location');

        return response()->json([
            'session' => $session->toApiArray(),
            'location' => $session->location->toApiArray(),
            'table' => $session->diningTable->toApiArray(),
        ]);
    }

    public function menus(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $categories = Category::query()
            ->where('status', true)
            ->orderBy('priority')
            ->get();

        $menuQuery = MenuItem::query()
            ->with('options')
            ->where('status', true)
            ->orderBy('priority');

        if ($q !== '') {
            $menuQuery->where('name', 'like', '%'.$q.'%');
        }

        $menus = $menuQuery->get();
        $grouped = $categories->map(function (Category $category) use ($menus) {
            $items = $menus->where('category_id', $category->id)->values()->map->toApiArray();

            return [
                'id' => $category->id,
                'name' => $category->name,
                'slug' => $category->slug,
                'items' => $items,
            ];
        })->filter(fn ($c) => $q === '' || count($c['items']) > 0)->values();

        return response()->json([
            'q' => $q,
            'categories' => $grouped,
        ]);
    }

    public function quote(Request $request, QuoteService $quotes): JsonResponse
    {
        try {
            return response()->json($quotes->quote($request->all(), $request->attributes->get('wechat_customer')));
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function checkout(Request $request, CheckoutService $checkout): JsonResponse
    {
        try {
            return response()->json(
                $checkout->checkout($request->all(), $request->attributes->get('wechat_customer')),
                201
            );
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function payNotify(Request $request, CheckoutService $checkout): JsonResponse
    {
        try {
            $order = $checkout->handleNotify($request->all());

            return response()->json(['order' => $order->toApiArray()]);
        } catch (InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function orders(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('wechat_customer');
        $query = Order::query()
            ->with(['items', 'location', 'diningTable'])
            ->where('wechat_customer_id', $customer->id)
            ->orderByDesc('id');

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->string('order_type'));
        }

        return response()->json([
            'data' => $query->limit(50)->get()->map->toApiArray()->values(),
        ]);
    }

    public function showOrder(Request $request, int $id): JsonResponse
    {
        $customer = $request->attributes->get('wechat_customer');
        $order = Order::query()
            ->with(['items', 'location', 'diningTable'])
            ->where('wechat_customer_id', $customer->id)
            ->find($id);

        if (! $order) {
            return response()->json(['message' => '订单不存在'], 404);
        }

        return response()->json(['order' => $order->toApiArray()]);
    }

    public function addresses(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('wechat_customer');
        $rows = CustomerAddress::query()
            ->where('wechat_customer_id', $customer->id)
            ->orderByDesc('is_default')
            ->orderByDesc('id')
            ->get()
            ->map->toApiArray()
            ->values();

        return response()->json(['data' => $rows]);
    }

    public function storeAddress(Request $request): JsonResponse
    {
        $customer = $request->attributes->get('wechat_customer');
        $data = $request->validate([
            'contact_name' => 'required|string|max:32',
            'telephone' => 'required|string|max:20',
            'address' => 'required|string|max:191',
            'latitude' => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
            'is_default' => 'sometimes|boolean',
        ]);

        if (! empty($data['is_default'])) {
            CustomerAddress::query()->where('wechat_customer_id', $customer->id)->update(['is_default' => false]);
        }

        $address = CustomerAddress::query()->create($data + [
            'wechat_customer_id' => $customer->id,
            'is_default' => $data['is_default'] ?? false,
        ]);

        return response()->json(['address' => $address->toApiArray()], 201);
    }
}

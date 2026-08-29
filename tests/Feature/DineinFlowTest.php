<?php

namespace Tests\Feature;

use Database\Seeders\SaizeriyaDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DineinFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(SaizeriyaDemoSeeder::class);
    }

    public function test_search_filters_by_menu_name(): void
    {
        $hit = $this->getJson('/api/dinein/menus?q=肉酱面')->assertOk();
        $names = collect($hit->json('categories'))->flatMap(fn ($c) => $c['items'])->pluck('name');
        $this->assertTrue($names->contains('米兰风味肉酱面'));

        $miss = $this->getJson('/api/dinein/menus?q=不存在的菜')->assertOk();
        $this->assertSame([], $miss->json('categories'));
    }

    public function test_dinein_pay_first_and_earn_points(): void
    {
        $auth = $this->postJson('/api/wechat/login', ['code' => 'mock-dinein'])->assertOk();
        $this->assertSame(50, $auth->json('points'));
        $token = $auth->json('token');

        $session = $this->withToken($token)->postJson('/api/dinein/session', [
            'location_id' => 1,
            'table_id' => 1,
            'guest_count' => 2,
        ])->assertOk();

        $pasta = $this->menuId('米兰风味肉酱面');
        $payload = [
            'order_type' => 'dinein',
            'location_id' => 1,
            'session_id' => $session->json('session.id'),
            'items' => [['menu_id' => $pasta, 'qty' => 2]],
        ];

        $quote = $this->withToken($token)->postJson('/api/dinein/quote', $payload)->assertOk();
        $this->assertEquals(33.0, $quote->json('items_total'));
        $this->assertEquals(33.0, $quote->json('payable'));

        $checkout = $this->withToken($token)->postJson('/api/dinein/checkout', $payload)->assertCreated();
        $this->assertTrue($checkout->json('order.processed'));
        $this->assertSame('paid', $checkout->json('order.status'));
        $this->assertSame(33, $checkout->json('order.points_earned'));

        $balance = $this->withToken($token)->getJson('/api/loyalty/balance')->assertOk();
        $this->assertSame(83, $balance->json('available'));
    }

    public function test_delivery_rejects_below_minimum_then_succeeds(): void
    {
        $token = $this->postJson('/api/wechat/login', ['code' => 'mock-delivery'])->json('token');
        $soup = $this->menuId('玉米浓汤');

        $this->withToken($token)->postJson('/api/dinein/quote', [
            'order_type' => 'delivery',
            'location_id' => 1,
            'telephone' => '13800138000',
            'address' => '淮海中路 100 号',
            'items' => [['menu_id' => $soup, 'qty' => 1]],
        ])->assertStatus(422);

        $rice = $this->menuId('米兰炖饭');
        $ok = $this->withToken($token)->postJson('/api/dinein/quote', [
            'order_type' => 'delivery',
            'location_id' => 1,
            'telephone' => '13800138000',
            'address' => '淮海中路 100 号',
            'items' => [['menu_id' => $rice, 'qty' => 2]],
        ])->assertOk();

        $this->assertEquals(6, $ok->json('delivery_fee'));
        $this->assertGreaterThanOrEqual(30, $ok->json('items_total'));
    }

    public function test_collection_and_points_redeem(): void
    {
        $token = $this->postJson('/api/wechat/login', ['code' => 'mock-points'])->json('token');
        $pasta = $this->menuId('米兰风味肉酱面');

        $this->withToken($token)->postJson('/api/dinein/checkout', [
            'order_type' => 'collection',
            'location_id' => 1,
            'telephone' => '13800138000',
            'pickup_at' => now()->addMinutes(30)->format('Y-m-d H:i'),
            'items' => [['menu_id' => $pasta, 'qty' => 4]],
        ])->assertCreated();

        $quote = $this->withToken($token)->postJson('/api/dinein/quote', [
            'order_type' => 'collection',
            'location_id' => 1,
            'telephone' => '13800138000',
            'pickup_at' => now()->addMinutes(40)->format('Y-m-d H:i'),
            'points' => 100,
            'items' => [['menu_id' => $pasta, 'qty' => 2]],
        ])->assertOk();

        $this->assertSame(100, $quote->json('points_used'));
        $this->assertEquals(1.0, $quote->json('points_discount'));
        $this->assertEquals(32.0, $quote->json('payable'));
    }

    private function menuId(string $name): int
    {
        $res = $this->getJson('/api/dinein/menus?q='.urlencode($name))->json('categories');

        return (int) collect($res)->flatMap(fn ($c) => $c['items'])->firstWhere('name', $name)['id'];
    }
}

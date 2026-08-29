<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\Location;
use App\Models\MenuItem;
use App\Models\MenuOption;
use Illuminate\Database\Seeder;

class SaizeriyaDemoSeeder extends Seeder
{
    public function run(): void
    {
        $location = Location::query()->updateOrCreate(
            ['slug' => 'saizeriya-demo'],
            [
                'name' => '萨莉亚（演示店）',
                'telephone' => '021-58881234',
                'address' => '上海市徐汇区淮海中路 999 号',
                'latitude' => 31.2200,
                'longitude' => 121.4360,
                'is_open' => true,
                'dinein_enabled' => true,
                'delivery_enabled' => true,
                'collection_enabled' => true,
                'min_delivery_amount' => 30,
                'delivery_fee' => 6,
                'delivery_radius_km' => 5,
                'collection_lead_minutes' => 15,
            ]
        );

        foreach ([['A1', 4], ['A2', 4], ['B1', 6]] as [$name, $max]) {
            DiningTable::query()->updateOrCreate(
                ['location_id' => $location->id, 'name' => $name],
                ['min_capacity' => 1, 'max_capacity' => $max, 'is_active' => true]
            );
        }

        $catalog = [
            ['人气', 'popular', [
                ['米兰风味肉酱面', 16.5, '🍝', '浓郁肉酱配宽意面，门店人气第一。'],
                ['玛格丽特披萨', 19.9, '🍕', '番茄、马苏里拉与罗勒。', true],
                ['蒜香烤田螺', 18.0, '🐌', '烤箱黄油蒜香田螺。'],
            ]],
            ['沙拉与汤', 'salad', [
                ['凯撒沙拉', 12.9, '🥗', '罗马生菜、帕玛森与面包丁。'],
                ['玉米浓汤', 8.5, '🥣', '一杯热玉米浓汤。'],
                ['蔬菜汤', 7.9, '🍲', '时蔬清汤。'],
            ]],
            ['披萨', 'pizza', [
                ['海鲜披萨', 24.9, '🍕', '虾仁、鱿鱼与青椒。', true],
                ['夏威夷披萨', 21.9, '🍍', '火腿与菠萝。'],
            ]],
            ['意面', 'pasta', [
                ['奶油蘑菇意面', 17.5, '🍝', '白酱蘑菇意面。'],
                ['番茄海鲜意面', 19.5, '🍝', '酸甜番茄配海鲜。'],
                ['青酱意面', 16.9, '🍝', '罗勒青酱。'],
            ]],
            ['米饭', 'rice', [
                ['米兰炖饭', 18.9, '🍚', '番红花炖饭。'],
                ['茄汁肉酱饭', 16.5, '🍛', '肉酱盖浇饭。'],
            ]],
            ['肉类', 'meat', [
                ['香煎鸡排', 22.0, '🍗', '外酥里嫩鸡排。'],
                ['黑椒牛排', 36.0, '🥩', '黑椒汁西冷牛排。', true],
            ]],
            ['配菜', 'sides', [
                ['香蒜面包', 6.5, '🍞', '黄油蒜香法棍。'],
                ['炸薯条', 8.9, '🍟', '外脆内软。'],
            ]],
            ['甜品', 'dessert', [
                ['提拉米苏', 12.0, '🍰', '马斯卡彭与可可。'],
                ['巧克力蛋糕', 11.0, '🍫', '浓郁巧克力。'],
            ]],
            ['饮料', 'drinks', [
                ['柠檬红茶', 6.0, '🍋', '冰/热可选。'],
                ['橙汁', 7.5, '🍊', '鲜榨风味橙汁。'],
                ['可乐', 5.5, '🥤', '听装可乐。'],
            ]],
        ];

        $priority = 1;
        foreach ($catalog as [$catName, $slug, $items]) {
            $category = Category::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $catName, 'priority' => $priority++, 'status' => true]
            );

            $itemPriority = 1;
            foreach ($items as $item) {
                [$name, $price, $emoji, $desc] = $item;
                $hasOptions = $item[4] ?? false;
                $menu = MenuItem::query()->updateOrCreate(
                    ['category_id' => $category->id, 'name' => $name],
                    [
                        'description' => $desc,
                        'price' => $price,
                        'emoji' => $emoji,
                        'status' => true,
                        'has_options' => $hasOptions,
                        'priority' => $itemPriority++,
                    ]
                );

                if ($hasOptions && $menu->options()->count() === 0) {
                    if (str_contains($name, '披萨')) {
                        MenuOption::query()->create([
                            'menu_id' => $menu->id,
                            'name' => '尺寸',
                            'display_type' => 'radio',
                            'is_required' => true,
                            'values' => [
                                ['id' => 1, 'name' => '6寸', 'price' => 0],
                                ['id' => 2, 'name' => '9寸', 'price' => 8],
                            ],
                        ]);
                    }
                    if (str_contains($name, '牛排')) {
                        MenuOption::query()->create([
                            'menu_id' => $menu->id,
                            'name' => '熟度',
                            'display_type' => 'radio',
                            'is_required' => true,
                            'values' => [
                                ['id' => 1, 'name' => '三分', 'price' => 0],
                                ['id' => 2, 'name' => '五分', 'price' => 0],
                                ['id' => 3, 'name' => '七分', 'price' => 0],
                            ],
                        ]);
                    }
                }
            }
        }
    }
}

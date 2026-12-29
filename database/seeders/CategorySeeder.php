<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public const TREE = [
        'Women' => ['Dresses', 'Tops', 'Blazers', 'Ethnic Wear', 'Trousers'],
        'Men' => ['Shirts', 'T-Shirts', 'Jackets', 'Trousers'],
        'Kids' => ['Co-ord Sets', 'Dresses'],
        'Accessories' => ['Bags', 'Sunglasses', 'Watches'],
        'Beauty' => ['Lipstick', 'Fragrance'],
    ];

    public function run(): void
    {
        $this->seedTree();
    }

    /** @return array<string, array<string, int>> */
    public function seedTree(): array
    {
        $ids = [];
        $order = 1;
        foreach (self::TREE as $name => $children) {
            $parent = Category::firstOrCreate(['name' => $name, 'parent_id' => null], ['sort_order' => $order++, 'is_active' => true]);
            foreach ($children as $index => $child) {
                $ids[$name][$child] = Category::firstOrCreate(['name' => $child, 'parent_id' => $parent->id], ['sort_order' => $index + 1, 'is_active' => true])->id;
            }
        }

        return $ids;
    }
}

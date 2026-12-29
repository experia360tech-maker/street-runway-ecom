<?php

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\User;
use App\Services\ProductImageStorage;
use Database\Seeders\CategorySeeder;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use RuntimeException;

#[Signature('catalog:street-runway {--apply}')]
#[Description('Preview the Street Runway demo catalog or import missing products locally')]
class ImportStreetRunway extends Command
{
    public function handle(ProductImageStorage $storage): int
    {
        $folder = database_path('seeders/runway/');
        $items = json_decode(file_get_contents($folder.'products.json'), true, flags: JSON_THROW_ON_ERROR);
        $images = [];
        foreach ($items as $item) {
            if (! in_array($item['category'], CategorySeeder::TREE[$item['parent']] ?? [], true)
                || preg_match('/footwear|shoes?|sandals?|slippers?|boots?|heels?|sneakers?|trainers?|loafers?|flip.flops?/i', $item['name'])
                || $item['price'] <= 0 || $item['stock'] < 0) {
                throw new RuntimeException('Invalid demo listing.');
            }
            foreach ($item['images'] as $key) {
                if (! ctype_alpha($key)) {
                    throw new RuntimeException('Invalid image key.');
                }
                $file = $folder.$key.'.jpg';
                $images[$key] ??= $storage->encode(file_get_contents($file));
            }
            $this->line(implode(' | ', [$item['id'], $item['parent'], $item['category'], $item['name'], 'INR '.$item['price'], $item['stock'], implode(',', $item['images'])]));
        }
        if (! $this->option('apply')) {
            return self::SUCCESS;
        }

        $testing = app()->runningUnitTests() && DB::getDriverName() === 'sqlite' && DB::getDatabaseName() === ':memory:';
        if (config('shop.currency') !== 'INR' || (! $testing && (! app()->environment('local') || config('app.name') !== 'Street Runway'
            || DB::getDriverName() !== 'mysql' || DB::getDatabaseName() !== 'street_runway_ecom' || DB::scalar('SELECT DATABASE()') !== 'street_runway_ecom'
            || ! DB::selectOne("SHOW SESSION STATUS LIKE 'Ssl_cipher'")->Value))) {
            throw new RuntimeException('Check the Street Runway demo database and currency.');
        }

        DB::transaction(function () use ($items, $images, $storage): void {
            $vendor = User::where('email', 'vendor@streetrunway.test')->where('role', 'vendor')->where('is_active', true)->lockForUpdate()->sole();
            if (! $vendor->vendorProfile?->isApproved()) {
                throw new RuntimeException('Approved demo vendor required.');
            }
            $categories = (new CategorySeeder)->seedTree();
            foreach ($items as $item) {
                $product = Product::withTrashed()->firstOrCreate(
                    ['vendor_id' => $vendor->id, 'sku' => 'RUNWAY-'.$item['id']],
                    ['category_id' => $categories[$item['parent']][$item['category']], 'name' => $item['name'], 'description' => $item['brand'].' · '.$item['description'],
                        'price' => $item['price'], 'compare_at_price' => ($item['originalPrice'] ?? 0) > $item['price'] ? $item['originalPrice'] : null,
                        'stock' => $item['stock'], 'status' => 'active', 'is_active' => true]
                );
                if ($product->wasRecentlyCreated) {
                    foreach ($item['images'] as $position => $key) {
                        $product->images()->create(['path' => $storage->store($images[$key]), 'is_primary' => $position === 0, 'sort_order' => $position + 1]);
                    }
                }
            }
        });

        return self::SUCCESS;
    }
}

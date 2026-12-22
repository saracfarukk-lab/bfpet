<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\ContentStatus;
use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Brand;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Page;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Yalnızca lokal kurulum için örnek veri: yönetici, saha personeli, onaylı bayi, onay bekleyen
 * bayi ve birkaç pet ürünü. Canlı ortamda çalışmaz.
 *
 *   php artisan db:seed --class=LocalDemoSeeder
 */
class LocalDemoSeeder extends Seeder
{
    public const PASSWORD = 'BfPet-Lokal-2026';

    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('LocalDemoSeeder canlı ortamda çalıştırılamaz.');
        }

        if (Role::query()->where('name', 'saha')->doesntExist()) {
            Artisan::call('kosar:sync-permissions');
        }

        $admin = User::query()->updateOrCreate(
            ['email' => 'yonetici@bfpet.test'],
            ['name' => 'BF Pet Yönetici', 'password' => Hash::make(self::PASSWORD), 'is_active' => true],
        );
        $superAdmin = Role::query()->where('name', Role::SUPER_ADMIN)->first();
        if ($superAdmin !== null) {
            $admin->roles()->syncWithoutDetaching([$superAdmin->id]);
        }

        $field = User::query()->updateOrCreate(
            ['email' => 'saha@bfpet.test'],
            ['name' => 'Saha Satış', 'password' => Hash::make(self::PASSWORD), 'is_active' => true],
        );
        $field->roles()->syncWithoutDetaching([Role::query()->where('name', 'saha')->firstOrFail()->id]);

        $group = CustomerGroup::query()->updateOrCreate(
            ['slug' => 'bayi'],
            [
                'name' => 'Bayi',
                'description' => 'Onaylı bayi hesapları',
                'badge_color' => 'blue',
                'is_active' => true,
                'position' => 30,
                'discount_rate' => 15,
            ],
        );

        $dealer = Customer::query()->updateOrCreate(
            ['email' => 'bayi@bfpet.test'],
            [
                'password' => Hash::make(self::PASSWORD),
                'first_name' => 'Örnek',
                'last_name' => 'Bayi',
                'phone' => '05550000001',
                'company_name' => 'Patili Dostlar Pet Shop Ltd. Şti.',
                'tax_office' => 'Kadıköy',
                'tax_number' => '1234567890',
                'is_active' => true,
                'credit_limit' => 50000,
            ],
        );
        $dealer->forceFill([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $admin->id,
            'email_verified_at' => now(),
        ])->save();
        $dealer->groups()->syncWithoutDetaching([$group->id]);

        $pending = Customer::query()->updateOrCreate(
            ['email' => 'bekleyen@bfpet.test'],
            [
                'password' => Hash::make(self::PASSWORD),
                'first_name' => 'Bekleyen',
                'last_name' => 'Bayi',
                'phone' => '05550000002',
                'company_name' => 'Mama Dünyası Tic.',
                'tax_office' => 'Bornova',
                'tax_number' => '9876543210',
                'is_active' => true,
            ],
        );
        $pending->forceFill(['approval_status' => 'pending', 'approved_at' => null, 'approved_by' => null])->save();

        $catalog = [
            ['LUPOX', 'Köpek Maması', [
                ['LPX-YK-15', 'LUPOX Yetişkin Köpek Maması Kuzu Etli 15 Kg', 2450],
                ['LPX-YV-15', 'LUPOX Yavru Köpek Maması Tavuklu 15 Kg', 2590],
                ['LPX-YK-03', 'LUPOX Yetişkin Köpek Maması Kuzu Etli 3 Kg', 640],
                ['LPX-OD-01', 'LUPOX Köpek Ödül Maması Biftekli 100 Gr', 95],
            ]],
            ['MYNX', 'Kedi Maması', [
                ['MNX-YK-10', 'MYNX Yetişkin Kedi Maması Somonlu 10 Kg', 2190],
                ['MNX-ST-10', 'MYNX Kısırlaştırılmış Kedi Maması Tavuklu 10 Kg', 2290],
                ['MNX-YV-02', 'MYNX Yavru Kedi Maması 2 Kg', 520],
                ['MNX-KM-10', 'MYNX Topaklanan Kedi Kumu 10 Lt', 310],
            ]],
        ];

        foreach ($catalog as $position => [$brandName, $categoryName, $items]) {
            $brand = Brand::query()->updateOrCreate(
                ['slug' => Str::slug($brandName)],
                ['name' => $brandName, 'position' => $position],
            );
            $category = ProductCategory::query()->updateOrCreate(
                ['slug' => Str::slug($categoryName)],
                ['name' => $categoryName, 'parent_id' => null, 'position' => $position, 'is_visible' => true],
            );

            foreach ($items as $i => [$sku, $name, $price]) {
                $product = Product::query()->updateOrCreate(
                    ['sku' => $sku],
                    [
                        'type' => ProductType::Simple,
                        'status' => ProductStatus::Published,
                        'name' => $name,
                        'slug' => Str::slug($name),
                        'short_description' => $name,
                        'description' => $name.' — lokal demo ürünü.',
                        'brand_id' => $brand->id,
                        'regular_price' => $price,
                        'sale_price' => null,
                        'tax_rate' => 20,
                        'manage_stock' => true,
                        'stock_quantity' => 500,
                        'stock_status' => StockStatus::InStock,
                        'catalog_visibility' => 'visible',
                        'free_shipping' => true,
                        'show_installments' => false,
                        'bulk_quote_enabled' => true,
                        'position' => $i,
                        'published_at' => now(),
                    ],
                );
                $product->categories()->syncWithoutDetaching([$category->id]);
            }
        }

        // İletişim sayfası (iletişim bilgileri config/kosar.php $marka dizisinden gelir).
        Page::query()->firstOrCreate(
            ['slug' => (string) config('kosar.contact.page_slug', 'iletisim')],
            [
                'title' => 'İletişim',
                'content' => '',
                'template' => 'default',
                'status' => ContentStatus::Published,
                'position' => 0,
                'published_at' => now(),
            ],
        );
    }
}

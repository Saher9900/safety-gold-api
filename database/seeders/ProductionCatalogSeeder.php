<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\Brand;
use App\Models\Category;
use App\Models\CategoryTranslation;
use App\Models\Product;
use App\Models\ProductSpecification;
use App\Models\ProductSpecificationTranslation;
use App\Models\ProductImage;
use App\Models\ProductTranslation;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\VariantPrice;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

final class ProductionCatalogSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Safety Gold Admin',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'is_active' => true,
            ],
        );

        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test Customer',
                'password' => Hash::make('password'),
                'role' => UserRole::Customer,
                'is_active' => true,
            ],
        );

        $categories = [
            ['head-protection', 'Head Protection', 'حماية الرأس', 'Helmets, face shields, and goggles'],
            ['hand-protection', 'Hand Protection', 'حماية اليدين', 'Cut, chemical, and thermal gloves'],
            ['foot-protection', 'Foot Protection', 'حماية القدمين', 'Safety shoes and protective boots'],
            ['workwear', 'Workwear', 'ملابس العمل', 'High-visibility and industrial workwear'],
            ['respiratory-protection', 'Respiratory Protection', 'الحماية التنفسية', 'Masks, respirators, and filters'],
            ['hearing-fall-protection', 'Hearing, Fall & Safety Equipment', 'حماية السمع والسقوط', 'Harnesses, ear muffs, and site equipment'],
        ];

        $categoryModels = [];
        $categoryImages = [
            'head-protection' => 'https://lh3.googleusercontent.com/aida/ALJJyrBElcphtGpsQV4xCpCCBdY9Zh1gxj5kqSPvOqL7Do9ua9On9yYllxz14s4SNCMudVXFzk-JUV6NSpltFmS8XykMe7Fwf7mJ3IkYPyUTDEZ9CUZKQk87kSyUIsXxvkM0v1K2KO_5XyEcoxEZ6EFAqh7Fg-bQKkxTwqKfOTCWK-HDTmPzD_Whwk_CuJysb5eBTqNBRVij41bFF0Fvc2pCb2HsclATMao37qtEZMbyVRiBzzGno35q8UFdR_wcuEA',
            'hand-protection' => 'https://lh3.googleusercontent.com/aida/ALJJyrArWOF7gJ6qBC13ZEtLmYxss-xOUnVQkhPTvDWuf4TBrUn3ITm0cUgrFmvNODd6LzMUp8lajC-HiBhEhkm_U3PN2oYVLPwXfFyjoBgl_iYYJ-DT8jBk5AXJcJV2ejcxojyqD0y9HTEKEXsuEUiocMnFjAr9sxZz6BpFsB4aRR9PH0GbTduAiWfUIfkaevDao7oCepOYeP3hCoaa8QBes3C9t-UpPjYwLSOTRNn_I9jljv2zFU46EHw5W--ltNM',
            'foot-protection' => 'https://lh3.googleusercontent.com/aida/ALJJyrB2p9h0yKQcN9i9HnyjPbMKxeAeRkaQl0zJKEKpaA6bJf_ZdSwGRItoN__C5LGyl0kk1KjOktWaiDbfofYO4gOVacCzgp2CYyk58HAad-Y-yKSctMeHWpJs89OuabygjpSoHHQ5Eir9vIOgM7jZLRORmcqNAuGnauzDcDaTIkk4ehBF282MlVwchQ-XAvg82THYhp4LAScOBHQOrJw9e-2l-IgLXOhRCntmJWvkRa2dGwAWyHhF16crzQzUz1c',
            'workwear' => 'https://lh3.googleusercontent.com/aida/ALJJyrBjz7L-xcAnf2p0w6iQAfyRr_M1MYzj-ZtbYWyRn7FnpUgP_Oitudo_T6kA-ZDlC61QXrPo0oKtBo0d7_neOx-24xhMAWgfmo5PGjBaOXysjoqkcYVR7GZcv0KRC6iFUYVaI031INZgC5UynYEUJ93vzMOXQ1nyE8W29Mn7shC8BuTEweaY3Sq_q-TPNQjKOnpQpP-SmUSz2xSZSRId1OPZUDOIc_71hwAZzQ1nraj1YmSbqo',
            'respiratory-protection' => 'https://lh3.googleusercontent.com/aida/ALJJyrD-Z0GE21qx86rqrN9mLHwc-jtPtD_shUzBQ76GW0NlKZ7_BfhhM8W0FXrwjWg1qrUg_fvwHtsetCxzfgU2yzBwF4VeJk8KTxrRfKz6Z0t89q7llchxonueaaAGdwb7oS9ug4_dvr5BTOPXqhItQnzMR30FZ2pOqEDibSSNLCCdhcgZgGAeBQsKN-Ml2VR_5otpXoF7BjFmbkxK0cn3U_XA7cWeJ5RoF0cH-iEOvK-hbQb8q-u2wbl4vg',
        ];

        foreach ($categories as $index => [$slug, $name, $nameAr, $description]) {
            $category = Category::query()->updateOrCreate(
                ['id' => CategoryTranslation::query()->where('slug', $slug)->value('category_id')],
                [
                    'parent_id' => null,
                    'image_path' => $categoryImages[$slug] ?? null,
                    'is_active' => true,
                    'sort_order' => $index + 1,
                ],
            );

            CategoryTranslation::query()->updateOrCreate(
                ['category_id' => $category->id, 'locale' => 'en'],
                ['name' => $name, 'slug' => $slug, 'description' => $description],
            );
            CategoryTranslation::query()->updateOrCreate(
                ['category_id' => $category->id, 'locale' => 'ar'],
                ['name' => $nameAr, 'slug' => $slug.'-ar', 'description' => null],
            );

            $categoryModels[$slug] = $category;
        }

        $brands = [
            ['apex', 'Apex Safety', 'مؤسسة أبكس سلامة'],
            ['aegis', 'Aegis PPE', 'إيجيس للمعدات الوقائية'],
            ['guardian', 'Guardian Industrial', 'جارديان الصناعية'],
        ];

        $brandModels = [];

        foreach ($brands as [$slug, $name, $nameAr]) {
            $brandModels[$slug] = Brand::query()->updateOrCreate(
                ['slug' => $slug],
                ['name' => $name, 'logo_path' => null, 'is_active' => true],
            );
        }

        $products = [
            [
                'head-protection',
                'apex',
                'Safety Helmet',
                'خوذة سلامة',
                'apex-safety-helmet',
                'Vented industrial safety helmet with adjustable ratchet suspension.',
                'Egypt',
                'HELMET-001',
                500.00,
                10.25,
                25,
            ],
            [
                'hand-protection',
                'aegis',
                'Cut Resistant Gloves',
                'قفازات مقاومة للقطع',
                'cut-resistant-gloves',
                'Cut-resistant nitrile gloves for industrial handling.',
                'Egypt',
                'GLOVE-001',
                190.00,
                4.00,
                40,
            ],
            [
                'foot-protection',
                'guardian',
                'Steel Toe Safety Boots',
                'حذاء سلامة بواقي فولاذية',
                'steel-toe-safety-boots',
                'Protective steel-toe boots for construction and industrial sites.',
                'China',
                'BOOT-001',
                1250.00,
                26.00,
                18,
            ],
            [
                'workwear',
                'guardian',
                'High Visibility Vest',
                'سترة عاكسة مرئية',
                'high-visibility-vest',
                'Lightweight high-visibility vest for road and site work.',
                'Egypt',
                'VEST-001',
                350.00,
                7.25,
                50,
            ],
            [
                'respiratory-protection',
                'aegis',
                'Disposable Respirator',
                'قناع تنفس للاستعمال مرة واحدة',
                'disposable-respirator',
                'Multi-purpose protective respirator for dusty environments.',
                'Europe',
                'RESP-001',
                75.00,
                1.60,
                100,
            ],
            [
                'hearing-fall-protection',
                'guardian',
                'Safety Ear Muffs',
                'واقيات أذن سلامة',
                'safety-ear-muffs',
                'Comfortable industrial hearing protection with adjustable headband.',
                'Europe',
                'EAR-001',
                420.00,
                8.75,
                30,
            ],
        ];

        foreach ($products as [
            $categorySlug,
            $brandSlug,
            $name,
            $nameAr,
            $slug,
            $description,
            $country,
            $sku,
            $egp,
            $usd,
            $stock,
        ]) {
            $product = Product::query()->updateOrCreate(
                ['id' => ProductTranslation::query()->where('slug', $slug)->value('product_id')],
                [
                    'category_id' => $categoryModels[$categorySlug]->id,
                    'brand_id' => $brandModels[$brandSlug]->id,
                    'country_of_origin' => $country,
                    'is_active' => true,
                ],
            );

            ProductTranslation::query()->updateOrCreate(
                ['product_id' => $product->id, 'locale' => 'en'],
                ['name' => $name, 'slug' => $slug, 'description' => $description],
            );
            ProductTranslation::query()->updateOrCreate(
                ['product_id' => $product->id, 'locale' => 'ar'],
                ['name' => $nameAr, 'slug' => $slug.'-ar', 'description' => null],
            );

            $variant = ProductVariant::query()->updateOrCreate(
                ['sku' => $sku],
                [
                    'product_id' => $product->id,
                    'stock_quantity' => $stock,
                    'is_active' => true,
                ],
            );

            VariantPrice::query()->updateOrCreate(
                ['product_variant_id' => $variant->id, 'currency' => 'EGP'],
                ['amount' => number_format($egp, 2, '.', '')],
            );
            VariantPrice::query()->updateOrCreate(
                ['product_variant_id' => $variant->id, 'currency' => 'USD'],
                ['amount' => number_format($usd, 2, '.', '')],
            );

            $spec = ProductSpecification::query()->firstOrCreate([
                'product_id' => $product->id,
                'sort_order' => 1,
            ]);
            ProductSpecificationTranslation::query()->updateOrCreate(
                ['product_specification_id' => $spec->id, 'locale' => 'en'],
                ['label' => 'Country of origin', 'value' => $country],
            );
            ProductSpecificationTranslation::query()->updateOrCreate(
                ['product_specification_id' => $spec->id, 'locale' => 'ar'],
                ['label' => 'بلد المنشأ', 'value' => $country],
            );

            $productImages = [
                'apex-safety-helmet' => 'https://lh3.googleusercontent.com/aida/ALJJyrBSU4b843jG2IZbJeNrnbE4GITovrALrJcWqEDEMBrzYpf8StOcVW3yFHbQKsGzTXbXHXW74Y4dUKE6bMxax1HCrt0iwjJkP_l3TaFE33BYwDbrMXCHoPcqtV6jUOU8ehmThO9yKuDqnlXFxMtoC51H-C3PqEtmuV02bLxiPEtDQsYySuXrCwAJX2UDq61oArelz2rykwCcfmgOroF5NqWECYqviayL_2COhLasqDGBbkoyiLgcr8a_w',
                'cut-resistant-gloves' => 'https://lh3.googleusercontent.com/aida/ALJJyrDcOaJE7y-Cfx5eiNlevl67ItvDVH7OJrY-rzEgyRNJZB5QSY8yv54m8oydhU6ovwwSiO9jlinCxRw-h9AIBtf8d2uCN8ijiNeDF8ra-wboe7rQV11K0v_JBPHXnm15DxkTVTym5u5ZJh5lV37fa6IzA2IhO35DDIXGslxmAT-N53RkARCW5-mtu-hFGTtz-59XFyH9ffxWJPxbAKC1LPfuF-bJt0Jf86dFB9xx4UVtva-CheZ-T6Snw76pPw',
                'steel-toe-safety-boots' => 'https://lh3.googleusercontent.com/aida/ALJJyrB2p9h0yKQcN9iHnyjPbMKxeAeRkaQl0zJKEKpaA6bJf_ZdSwGRItoN__C5LGyl0kk1KjOktWaiDbfofYO4gOVacCzgp2CYyk58HAad-Y-yKSctMeHWpJs89OuabygjpSoHHQ5Eir9vIOgM7jZLRORmcqNAuGnauzDcDaTIkk4ehBF282MlVwchQ-XAvg82THYhp4LAScOBHQOrJw9e-2l-IgLXOhRCntmJWvkRa2dGwAWyHhF16crzQzUz1c',
                'disposable-respirator' => 'https://lh3.googleusercontent.com/aida/ALJJyrD-Z0GE21qx86rqrN9mLHwc-jtPtD_shUzBQ76GW0NlKZ7_BfhhM8W0FXrwjWg1qrUg_fvwHtsetCxzfgU2yzBwF4VeJk8KTxrRfKz6Z0t89q7llchxonueaaAGdwb7oS9ug4_dvr5BTOPXqhItQnzMR30FZ2pOqEDibSSNLCCdhcgZgGAeBQsKN-Ml2VR_5otpXoF7BjFmbkxK0cn3U_XA7cWeJ5RoF0cH-iEOvK-hbQb8q-u2wbl4vg',
            ];

            if (isset($productImages[$slug])) {
                ProductImage::query()->updateOrCreate(
                    ['product_id' => $product->id, 'sort_order' => 1],
                    [
                        'product_variant_id' => null,
                        'storage_path' => $productImages[$slug],
                        'alt_text_en' => $name,
                        'alt_text_ar' => $nameAr,
                    ],
                );
            }
        }

        $this->command?->info('Safety Gold catalog seed completed.');
    }
}

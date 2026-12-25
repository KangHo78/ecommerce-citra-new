<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StoreLocation;
use App\Support\ProductFamily;
use Illuminate\Database\Seeder;

class BrowserE2eSeeder extends Seeder
{
    public function run(): void
    {
        $primaryCompany = Company::query()->orderBy('id')->firstOrFail();
        $secondaryCompany = Company::query()->where('slug', 'pt-dua-sejahtera')->firstOrFail();
        Company::query()
            ->where('slug', 'pt-empat-perkasa')
            ->update(['is_active' => false]);
        $sourceProduct = Product::query()
            ->with('productVariants')
            ->where('company_id', $primaryCompany->id)
            ->where('slug', 'baut-hex-m8-x-25mm-galvanis')
            ->firstOrFail();
        $sourceVariant = $sourceProduct->productVariants->firstOrFail();

        $multiVariantProduct = Product::query()
            ->with(['productVariants.attributeValues.definition'])
            ->where('company_id', $primaryCompany->id)
            ->where('slug', 'baut-mur-baja-109')
            ->firstOrFail();

        $findVariant = fn (string $diameter, string $length) => $multiVariantProduct->productVariants
            ->firstOrFail(fn (ProductVariant $variant) => $variant->attributeValue('diameter') === $diameter
                && $variant->attributeValue('length_mm') === $length);

        $findVariant('M10', '20')->update([
            'price' => 3111,
            'stock' => 9,
            'image' => 'https://images.unsplash.com/photo-1609205807107-e8ec2120f9de?variant=e2e-m10-20',
        ]);
        $findVariant('M10', '25')->update([
            'price' => 3222,
            'stock' => 8,
            'image' => 'https://images.unsplash.com/photo-1609205807107-e8ec2120f9de?variant=e2e-m10-25',
        ]);
        $findVariant('M12', '25')->update([
            'price' => 4333,
            'stock' => 7,
            'image' => 'https://images.unsplash.com/photo-1609205807107-e8ec2120f9de?variant=e2e-m12-25',
        ]);

        $product = Product::query()->updateOrCreate(
            ['slug' => 'mur-hex-m8-pt-dua-e2e'],
            [
                'company_id' => $secondaryCompany->id,
                'name' => 'Mur Hex M8 PT Dua E2E',
                'main_category_id' => $sourceProduct->main_category_id,
                'category_detail_id' => $sourceProduct->category_detail_id,
                'category_id' => $sourceProduct->category_id,
                'description' => 'Fixture browser E2E untuk checkout lintas perusahaan.',
                'is_redeem_product' => false,
                'redeem_points' => 0,
                'status' => 'active',
            ]
        );

        ProductVariant::query()->updateOrCreate(
            ['product_id' => $product->id, 'sku' => 'E2E-PTDUA-M8'],
            [
                'variant_id' => $sourceVariant->variant_id,
                'image' => $sourceVariant->image,
                'price' => 1250,
                'stock' => 100,
                'weight_grams' => $sourceVariant->weight_grams,
                'length_cm' => $sourceVariant->length_cm,
                'width_cm' => $sourceVariant->width_cm,
                'height_cm' => $sourceVariant->height_cm,
                'low_stock_threshold' => 5,
            ]
        );

        $outOfStockProduct = Product::query()->updateOrCreate(
            ['slug' => 'mur-hex-m10-pt-dua-e2e'],
            [
                'company_id' => $secondaryCompany->id,
                'name' => 'Mur Hex M10 PT Dua E2E',
                'main_category_id' => $sourceProduct->main_category_id,
                'category_detail_id' => $sourceProduct->category_detail_id,
                'category_id' => $sourceProduct->category_id,
                'description' => 'Fixture produk habis untuk kontrak API katalog.',
                'is_redeem_product' => false,
                'redeem_points' => 0,
                'status' => 'active',
            ]
        );

        ProductVariant::query()->updateOrCreate(
            ['product_id' => $outOfStockProduct->id, 'sku' => 'E2E-PTDUA-M10'],
            [
                'variant_id' => $sourceVariant->variant_id,
                'image' => $sourceVariant->image,
                'price' => 2250,
                'stock' => 0,
                'weight_grams' => $sourceVariant->weight_grams,
                'length_cm' => $sourceVariant->length_cm,
                'width_cm' => $sourceVariant->width_cm,
                'height_cm' => $sourceVariant->height_cm,
                'low_stock_threshold' => 5,
            ]
        );

        Product::query()->updateOrCreate(
            ['slug' => 'mur-hex-inactive-pt-dua-e2e'],
            [
                'company_id' => $secondaryCompany->id,
                'name' => 'Mur Hex Nonaktif PT Dua E2E',
                'main_category_id' => $sourceProduct->main_category_id,
                'category_detail_id' => $sourceProduct->category_detail_id,
                'category_id' => $sourceProduct->category_id,
                'description' => 'Fixture produk nonaktif untuk kontrak API katalog.',
                'is_redeem_product' => true,
                'redeem_points' => 999,
                'status' => 'inactive',
            ]
        );

        // Barang sejenis beda ukuran, seperti barang dari ERP (satu ukuran = satu produk).
        foreach (['1/2"' => 5000, '3/4"' => 7500, '1"' => 10000, '1-1/2"' => 15000] as $size => $price) {
            $sized = Product::query()->updateOrCreate(
                ['slug' => 'elbow-90-pvc-e2e-'.str($size)->slug()],
                [
                    'company_id' => $primaryCompany->id,
                    'name' => 'ELBOW 90 PVC E2E '.$size,
                    'main_category_id' => $sourceProduct->main_category_id,
                    'category_detail_id' => $sourceProduct->category_detail_id,
                    // Seeder berjalan tanpa event model, jadi kunci jenis diisi langsung.
                    'family_key' => ProductFamily::key($primaryCompany->id, $sourceProduct->main_category_id, 'ELBOW 90 PVC E2E '.$size),
                    'description' => 'Fixture ukuran.',
                    'status' => 'active',
                ]
            );
            ProductVariant::query()->updateOrCreate(
                ['product_id' => $sized->id],
                ['variant_id' => $sourceVariant->variant_id, 'sku' => 'E2E-ELBOW-'.$price, 'price' => $price, 'stock' => 20, 'weight_grams' => 100]
            );
        }

        $sourceLocation = StoreLocation::query()
            ->where('company_id', $primaryCompany->id)
            ->where('is_active', true)
            ->firstOrFail();

        StoreLocation::query()->updateOrCreate(
            ['company_id' => $secondaryCompany->id, 'label' => 'Lokasi PT Dua E2E'],
            [
                'province_id' => $sourceLocation->province_id,
                'city_id' => $sourceLocation->city_id,
                'city_name' => $sourceLocation->city_name,
                'province_name' => $sourceLocation->province_name,
                'is_active' => true,
            ]
        );
    }
}

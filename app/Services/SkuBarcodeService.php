<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Milon\Barcode\DNS1D;

class SkuBarcodeService
{
    public function generateProductSku(Category $category): string
    {
        $code = $this->resolveCategoryCode($category);
        $number = $this->nextSkuNumber($code);

        return sprintf('%s-%05d', $code, $number);
    }

    public function generateProductBarcode(): string
    {
        do {
            $barcode = $this->generateEan13();
        } while ($this->barcodeExists($barcode));

        return $barcode;
    }

    public function generateVariantSku(Product $product, string $variant): string
    {
        $cleanVariant = str_replace([' ', '.', ','], '-', $variant);
        $cleanVariant = strtoupper(preg_replace('/-+/', '-', trim($cleanVariant, '-')));

        return "{$product->sku}-{$cleanVariant}";
    }

    public function generateVariantBarcode(): string
    {
        return $this->generateProductBarcode();
    }

    public function generateLabelData(Product $product): array
    {
        $dns1d = new DNS1D;
        $siteName = setting('site_name', config('app.name', 'Shop'));

        $labels = [];

        if ($product->variant_product && $product->variations->isNotEmpty()) {
            foreach ($product->variations as $variation) {
                $labels[] = [
                    'site_name' => $siteName,
                    'product_name' => $product->name,
                    'variant' => $variation->variant,
                    'price' => $variation->sale_price ?: $variation->price,
                    'sku' => $variation->sku,
                    'barcode' => $variation->barcode,
                    'barcode_img' => $this->getBarcodePngDataUri($dns1d, $variation->barcode),
                ];
            }
        } else {
            $labels[] = [
                'site_name' => $siteName,
                'product_name' => $product->name,
                'variant' => null,
                'price' => $product->sale_price ?: $product->price,
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'barcode_img' => $this->getBarcodePngDataUri($dns1d, $product->barcode),
            ];
        }

        return $labels;
    }

    protected function getBarcodePngDataUri(DNS1D $dns1d, string $barcode): string
    {
        $png = $dns1d->getBarcodePNG($barcode, 'EAN13', 6, 100);

        return 'data:image/png;base64,'.$png;
    }

    public function generateCodeFromName(string $name): string
    {
        return strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $name), 0, 3));
    }

    public function generateUniqueCategoryCode(string $name, ?int $ignoreId = null): string
    {
        $base = $this->generateCodeFromName($name) ?: 'CAT';
        $code = $base;
        $i = 2;

        while (Category::where('code', $code)
            ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
            ->exists()) {
            $suffix = (string) $i;
            $code = substr($base, 0, 10 - strlen($suffix)).$suffix;
            $i++;
        }

        return $code;
    }

    public function resolveCategoryCode(Category $category): string
    {
        if ($category->code) {
            return strtoupper($category->code);
        }

        return strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $category->name), 0, 3));
    }

    protected function nextSkuNumber(string $code): int
    {
        $prefix = $code.'-';

        $lastSku = Product::where('sku', 'like', "{$prefix}%")
            ->orderByDesc('sku')
            ->value('sku');

        if ($lastSku) {
            $number = (int) substr($lastSku, strlen($prefix));

            return $number + 1;
        }

        return 1;
    }

    protected function generateEan13(): string
    {
        $prefix = '200';
        $digits = $prefix;

        for ($i = 0; $i < 9; $i++) {
            $digits .= mt_rand(0, 9);
        }

        $checkSum = 0;
        for ($i = 0; $i < 12; $i++) {
            $checkSum += (int) $digits[$i] * (($i % 2 === 0) ? 1 : 3);
        }
        $checkDigit = (10 - ($checkSum % 10)) % 10;

        return $digits.$checkDigit;
    }

    protected function barcodeExists(string $barcode): bool
    {
        return Product::where('barcode', $barcode)->exists()
            || DB::table('product_stocks')->where('barcode', $barcode)->exists();
    }
}

<?php

namespace App\Livewire\Components;

use App\Helpers\PriceHelper;
use App\Models\Product;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class BestSellers extends Component
{
    /** ۳ سطر × ۴ ستون */
    public int $limit = 12;

    public function render()
    {
        $products = Product::query()
            // مجموع تعداد فروش از order_items
            ->withSum('orderItems as total_sold', 'quantity')
            ->whereHas('orderItems')          // فقط محصولاتی که حداقل یک فروش دارن
            ->orderByDesc('total_sold')
            ->limit($this->limit)
            ->get()
            ->map(function ($product) {
                $hasDiscount = PriceHelper::hasDiscount($product);

                return [
                    'id'           => $product->id,
                    'title'        => english_to_persian_num($product->title),
                    'url'          => route('product-page', [
                        'title' => $product->dashed_url,
                        'npi'   => $product->id,
                    ]),
                    'image'        => $this->getProductImage($product->id),
                    'has_discount' => $hasDiscount,
                    'price'        => english_to_persian_num(
                        number_format(PriceHelper::getProductPrice($product))
                    ),
                    'base_price'   => $hasDiscount
                        ? english_to_persian_num(
                            number_format(PriceHelper::getBasePrice($product))
                        )
                        : null,
                    'total_sold'   => (int) $product->total_sold,
                ];
            });

        return view('livewire.components.best-sellers', [
            'products' => $products,
        ]);
    }

    /**
     * اولین عکس محصول: /storage/products/{id}/small/{file}
     */
    protected function getProductImage(int $productId): ?string
    {
        $disk = Storage::disk('public');
        $path = "products/{$productId}/small";

        if (! $disk->exists($path)) {
            return null;
        }

        $files = $disk->files($path);
        if (empty($files)) {
            return null;
        }

        return asset('storage/' . ltrim($files[0], '/'));
    }
}
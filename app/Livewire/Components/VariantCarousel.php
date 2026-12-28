<?php

namespace App\Livewire\Components;

use App\Helpers\PriceHelper;
use App\Models\Url;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class VariantCarousel extends Component
{
    public string $dashedUrl;
    public string $description;
    protected $url;
    public $title;

    protected array $imageCache = [];

    public function mount()
    {
        $this->url   = Url::query()->where('dashed_url', $this->dashedUrl)->first();
        $this->title = $this->url->title_h1 ?? '';
    }

    public function render()
    {
        $variants = collect();

        foreach ($this->url->products as $product) {
            if (! $product->variants || $product->variants->isEmpty()) {
                continue;
            }

            $hasDiscount = PriceHelper::hasDiscount($product);
            $price       = english_to_persian_num(
                number_format(PriceHelper::getProductPrice($product))
            );
            $basePrice   = $hasDiscount
                ? english_to_persian_num(
                    number_format(PriceHelper::getBasePrice($product))
                )
                : null;



            foreach ($product->variants as $variant) {
                $variants->push([
                    'id'            => $variant->id,
                    'title'         => english_to_persian_num($variant->name),
                    'product_title' => english_to_persian_num($product->title),

                    'url'           => route('product-page', [
                            'title' => $product->dashed_url,
                            'npi'   => $product->id,
                        ]) . '?nvi=' . $variant->id,

                    'image'         => $this->getVariantImageUrl($product->id, $variant->id),
                    'has_discount'  => $hasDiscount,
                    'price'         => $price,
                    'base_price'    => $basePrice,
                    'variant_title' => $product->variant,
                ]);
            }
        }

        return view('livewire.components.variant-carousel', [
            'products' => $variants,
        ]);
    }


    protected function getVariantImageUrl(int $productId, int $variantId): ?string
    {
        $cacheKey = "{$productId}-{$variantId}";

        if (array_key_exists($cacheKey, $this->imageCache)) {
            return $this->imageCache[$cacheKey];
        }

        $path = "products/{$productId}/small/{$variantId}.webp";

        if (! Storage::disk('public')->exists($path)) {
            return $this->imageCache[$cacheKey] = null;
        }

        return $this->imageCache[$cacheKey] = asset('storage/' . $path);
    }
}
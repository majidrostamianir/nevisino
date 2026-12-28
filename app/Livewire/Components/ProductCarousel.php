<?php

namespace App\Livewire\Components;

use App\Helpers\PriceHelper;
use App\Models\Url;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class ProductCarousel extends Component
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
        $products = $this->url->products->map(function ($product) {
            $hasDiscount = PriceHelper::hasDiscount($product);

            return [
                'id'           => $product->id,
                'title'        => english_to_persian_num($product->title),
                'url'          => route('product-page', [
                    'title' => $product->dashed_url,
                    'npi'   => $product->id,
                ]),
                'images'       => $this->getImageUrls($product->id),
                'has_discount' => $hasDiscount,
                'price'        => english_to_persian_num(number_format(PriceHelper::getProductPrice($product))),
                'base_price'   => $hasDiscount
                    ? english_to_persian_num(number_format(PriceHelper::getBasePrice($product)))
                    : null,
            ];
        });

        return view('livewire.components.product-carousel', [
            'products' => $products,
        ]);
    }

    protected function getImageUrls(int $productId): array
    {
        if (isset($this->imageCache[$productId])) {
            return $this->imageCache[$productId];
        }

        $path = "products/{$productId}/small";
        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            return $this->imageCache[$productId] = [];
        }

        return $this->imageCache[$productId] = array_map(
            fn ($f) => asset('storage/' . ltrim($f, '/')),
            $disk->files($path)
        );
    }
}
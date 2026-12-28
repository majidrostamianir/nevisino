<?php

namespace App\Livewire\Components;

use App\Models\Url;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;

class ProductCarousel extends Component
{
    public string $dashedUrl;
    public string $description;
    protected $url;
    public $title;

    /** کش URL عکس‌ها در هر ریکوئست */
    protected array $imageCache = [];

    public function mount()
    {
        $this->url   = Url::query()->where('dashed_url', $this->dashedUrl)->first();
        $this->title = $this->url->title_h1 ?? '';
    }

    public function render()
    {
        $products = $this->url->products;

        $imageUrls = [];
        foreach ($products as $product) {
            $imageUrls[$product->id] = $this->getImageUrls($product->id);
        }

        return view('livewire.components.product-carousel', [
            'products'  => $products,
            'imageUrls' => $imageUrls,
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

        $urls = array_map(
            fn ($f) => asset('storage/' . ltrim($f, '/')),
            $disk->files($path)
        );

        return $this->imageCache[$productId] = $urls;
    }
}
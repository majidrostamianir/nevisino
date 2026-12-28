<?php

namespace App\Livewire\Components;

use App\Models\Url;
use Livewire\Component;

class ProductCarousel extends Component
{
    public string $dashedUrl;
    public string $description;
    protected $url;
    public $title;

    public function mount()
    {
        $this->url = Url::query()->where('dashed_url' , $this->dashedUrl)->first();
        $this->title = $this->url->title_h1 ?? '';
    }

    public function render()
    {
        $products = $this->url->products;

        return view('livewire.components.product-carousel', [
            'products' => $products,
        ]);
    }
}
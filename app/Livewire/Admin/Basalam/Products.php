<?php

namespace App\Livewire\Admin\Basalam;

use App\Jobs\SyncProductToBasalam;
use App\Jobs\UpdateBasalamSku;
use App\Models\BasalamProduct;
use App\Models\Product;
use Livewire\Component;
use Livewire\WithPagination;

class Products extends Component
{
    use WithPagination;

    public string $search = '';
    public string $statusFilter = 'all';
    public array  $selected = [];
    public bool   $skipPhotos = true;   // ← پیش‌فرض تیک‌خورده

    public ?float $profitPercent = null;
    public bool   $forceStock = false;  // ← تیک موجودی اجباری = ۱

    public function mount(): void
    {
        // اگر کلید در کش هست یعنی تیک قبلاً خورده بوده
        $this->forceStock     = (bool) \Cache::get('basalam_force_stock', false);
        $this->profitPercent = (float) \Cache::get('basalam_profit_percent', 9);
    }

    public function updatedForceStock(): void
    {
        if ($this->forceStock) {
            \Cache::forever('basalam_force_stock', 1);
            session()->flash('success', '✅ حالت «موجودی = ۱» روشن شد.');
        } else {
            \Cache::forget('basalam_force_stock');
            session()->flash('success', '❌ حالت «موجودی واقعی» فعال شد.');
        }
    }

    public function saveProfitPercent(): void
    {
        $this->validate(['profitPercent' => 'required|numeric|min:0|max:200']);
        \Cache::forever('basalam_profit_percent', (float) $this->profitPercent);
        session()->flash('success', "درصد افزایش قیمت به {$this->profitPercent}% تغییر کرد.");
    }

    public function updatedSearch()       { $this->resetPage(); }
    public function updatedStatusFilter() { $this->resetPage(); }

    public function syncSelected(): void
    {
        if (empty($this->selected)) {
            session()->flash('warning', 'هیچ محصولی انتخاب نشده.');
            return;
        }

        $products = Product::whereIn('id', $this->selected)->get();

        foreach ($products as $product) {
            SyncProductToBasalam::dispatch($product, false, $this->skipPhotos,true);
        }

        session()->flash('success', count($products) . ' محصول در صف سینک قرار گرفت.');
        $this->selected = [];
    }

    public function syncFailed(): void
    {
        $products = Product::whereHas('basalamProducts', fn ($q) => $q->where('status', 'failed'))->get();
        foreach ($products as $product) {
            SyncProductToBasalam::dispatch($product, false, $this->skipPhotos);
        }

        session()->flash('success', count($products) . ' محصول ناموفق در صف سینک قرار گرفت.');
    }

    public function clearFailed(): void
    {
        BasalamProduct::where('status', 'failed')->update([
            'status'     => 'pending',
            'last_error' => null,
        ]);
        session()->flash('success', 'وضعیت محصولات ناموفق ریست شد.');
    }

    public function toggleSelectAll($ids): void
    {
        $this->selected = array_map('intval', $ids);
    }

    public function updateSkus(): void
    {
        if (empty($this->selected)) {
            session()->flash('warning', 'هیچ محصولی انتخاب نشده.');
            return;
        }

        $listings = BasalamProduct::whereIn('product_id', $this->selected)
            ->whereNotNull('basalam_product_id')
            ->get();

        foreach ($listings as $listing) {
            UpdateBasalamSku::dispatch($listing->id);
        }

        session()->flash('success', count($listings) . ' SKU در صف آپدیت قرار گرفت.');
        $this->selected = [];
    }

    public function render()
    {
        $query = Product::with(['category', 'basalamProducts', 'variants'])->latest('id');

        if ($this->search) {
            $query->where('title', 'like', '%' . $this->search . '%');
        }

        match ($this->statusFilter) {
            'none'    => $query->whereDoesntHave('basalamProducts'),
            'failed'  => $query->whereHas('basalamProducts', fn ($q) => $q->where('status', 'failed')),
            'pending' => $query->whereHas('basalamProducts', fn ($q) => $q->where('status', 'pending')),
            'synced'  => $query->whereHas('basalamProducts', fn ($q) => $q->where('status', 'synced'))
                ->whereDoesntHave('basalamProducts', fn ($q) => $q->whereIn('status', ['failed', 'pending'])),
            default   => null,
        };

        $products = $query->get();

        $stats = [
            'total'   => Product::count(),
            'synced'  => BasalamProduct::where('status', 'synced')->count(),
            'failed'  => BasalamProduct::where('status', 'failed')->count(),
            'pending' => BasalamProduct::where('status', 'pending')->count(),
        ];

        return view('livewire.admin.basalam.products', [
            'products' => $products,
            'stats'    => $stats,
        ])->layout('components.layouts.admin');
    }
}
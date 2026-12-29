<?php

namespace App\Livewire\Components;

use App\Models\Category;
use Livewire\Component;

class CircleCategory extends Component
{
    /**
     * ✏️ آیدی دسته‌بندی‌ها رو اینجا دستی وارد کن
     * ترتیب نمایش در گرید دقیقاً همون ترتیب این آرایه‌ست
     *
     * @var array<int>
     */
    public array $categoryIds = [
        12, 5, 33, 7, 19, 44, 2,1,6,4,9,
        8, 61, 15, 22, 40, 3, 9, 27, 51, 18, 6,
    ];

    public function render()
    {
        if (empty($this->categoryIds)) {
            return view('livewire.components.circle-category', [
                'items' => collect(),
            ]);
        }

        $items = Category::query()
            ->whereIn('id', $this->categoryIds)
            ->get()
            // ترتیب رو مطابق ترتیب آرایه حفظ کن
            ->sortBy(fn($cat) => array_search($cat->id, $this->categoryIds))
            ->values()
            ->map(fn($cat) => [
                'id' => $cat->id,
                'title' => $cat->title,
                'image' => $cat->image
                    ? asset('storage/' . ltrim($cat->image, '/'))
                    : null,
                'url' => route('category-page', $cat->dashed_url),
            ]);

        return view('livewire.components.circle-category', [
            'items' => $items,
        ]);
    }
}
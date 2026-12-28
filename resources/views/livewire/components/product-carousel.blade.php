<div class="relative border border-slate-300 shadow-xs mb-8 px-4 rounded-2xl"
     x-data="{
        scrollLeft(container) {
            container.scrollBy({ left: -280, behavior: 'smooth' });
        },
        scrollRight(container) {
            container.scrollBy({ left: 280, behavior: 'smooth' });
        }
     }">

    {{-- هدر: بیرون از اسلایدر --}}
    <div class="flex items-center justify-between gap-8 pt-4">
        <div>
            <h3 class="text-md md:text-xl font-bold text-gray-600">
                {{ $this->title }}
            </h3>
            <p class="text-xs text-gray-500">
                {{ $description }}
            </p>
        </div>

        <a href="{{ route('category-page', $dashedUrl) }}"
           wire:navigate
           class="inline-flex items-center gap-1 text-sm font-semibold shrink-0 group">
            <span>مشاهده همه</span>
            <svg class="w-4 h-4 transition-transform group-hover:-translate-x-1"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 5l-7 7 7 7"/>
            </svg>
        </a>
    </div>

    {{-- دکمه‌های ناوبری --}}
    <div class="absolute -bottom-5 left-1/2 -translate-x-1/2 z-10 flex items-center gap-2">
        <button
                @click="scrollRight($refs.sliderContainer)"
                class="flex items-center justify-center bg-white rounded-full shadow-lg p-2 hover:bg-gray-100 transition-all cursor-pointer border border-gray-300">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 18l6-6-6-6"/>
            </svg>
        </button>

        <button
                @click="scrollLeft($refs.sliderContainer)"
                class="flex items-center justify-center bg-white rounded-full shadow-lg p-2 hover:bg-gray-100 transition-all cursor-pointer border border-gray-300">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M15 18l-6-6 6-6"/>
            </svg>
        </button>
    </div>

    {{-- اسلایدر محصولات --}}
    <div x-ref="sliderContainer"
         class="flex items-stretch overflow-x-auto overflow-y-hidden hide-scrollbar gap-x-2 w-full scroll-smooth"
         style="scroll-behavior: smooth;">

        {{-- محصولات --}}
        @foreach($products as $product)
            @php
                $productImages = $imageUrls[$product->id] ?? [];
            @endphp

            {{-- عرض ثابت → همه‌ی کارت‌ها هم‌عرض، همه‌ی عکس‌ها هم‌سایز --}}
            <div class="w-[180px] md:w-[230px] py-4 flex shrink-0"
                 wire:key="product-{{ $product->id }}">

                <a href="{{ route('product-page', [
                        'title' => $product->dashed_url,
                        'npi'   => $product->id,
                    ]) }}"
                   wire:navigate
                   class="flex flex-col items-center shadow-xs shadow-gray-200 bg-white/90 rounded-xl cursor-pointer h-full w-full overflow-hidden">

                    {{-- 🖼 محفظه‌ی تصویر: مربع قطعی --}}
                    <div class="w-full relative overflow-hidden rounded-t-xl aspect-square group/img bg-gray-50"
                         x-data="{
                             images: @js($productImages),
                             current: 0,
                             timer: null,
                             init() {
                                 if (this.images.length > 1) this.scheduleNext();
                             },
                             destroy() { clearTimeout(this.timer); },
                             scheduleNext() {
                                 const delay = 2500 + Math.random() * 3500;
                                 this.timer = setTimeout(() => {
                                     this.pickNext();
                                     this.scheduleNext();
                                 }, delay);
                             },
                             pickNext() {
                                 if (this.images.length <= 1) return;
                                 let next;
                                 do {
                                     next = Math.floor(Math.random() * this.images.length);
                                 } while (next === this.current);
                                 this.current = next;
                             },
                             onImageError(idx) {
                                 this.images.splice(idx, 1);
                                 if (this.current >= this.images.length) {
                                     this.current = Math.max(0, this.images.length - 1);
                                 }
                                 if (this.images.length <= 1) {
                                     clearTimeout(this.timer);
                                     this.timer = null;
                                 }
                             }
                         }">

                        {{-- پلیس‌هولدر --}}
                        <template x-if="images.length === 0">
                            <div class="absolute inset-0 flex items-center justify-center bg-gray-50">
                                <svg class="w-12 h-12 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        </template>

                        {{-- پدینگ روی wrapper، نه روی img → رندر یکنواخت --}}
                        <div class="absolute inset-0 p-3 transition-transform duration-500 ease-out group-hover/img:scale-110">
                            <div class="relative w-full h-full">
                                <template x-for="(img, idx) in images" :key="img">
                                    <img
                                            x-show="current === idx"
                                            x-transition:enter="transition ease-out duration-700"
                                            x-transition:enter-start="opacity-0"
                                            x-transition:enter-end="opacity-100"
                                            x-transition:leave="transition ease-in duration-500"
                                            x-transition:leave-start="opacity-100"
                                            x-transition:leave-end="opacity-0"
                                            :src="img"
                                            alt="{{ $product->title }}"
                                            x-on:error="onImageError(idx)"
                                            class="absolute inset-0 w-full h-full object-cover rounded-xl">
                                </template>
                            </div>
                        </div>

                        {{-- بج تخفیف --}}
                        @if(\App\Helpers\PriceHelper::hasDiscount($product))
                            <div class="absolute top-3 left-3 bg-red-500 text-white px-3 py-1 rounded-full text-xs font-bold animate-pulse z-10">
                                تخفیف ویژه!
                            </div>
                        @endif
                    </div>

                    {{-- محتوا --}}
                    <div class="flex-1 flex flex-col w-full py-3 px-2">
                        <h5 class="text-sm mb-1 text-right line-clamp-2 h-10">
                            {{ english_to_persian_num($product->title) }}
                        </h5>

                        <div class="text-left mt-auto">
                            @if(\App\Helpers\PriceHelper::hasDiscount($product))
                                <h5 class="text-xs text-gray-400 line-through">
                                    {{ english_to_persian_num(number_format(\App\Helpers\PriceHelper::getBasePrice($product))) }}
                                </h5>
                                <h5 class="text-xl text-black font-bold mt-1">
                                    {{ english_to_persian_num(number_format(\App\Helpers\PriceHelper::getProductPrice($product))) }}
                                </h5>
                            @else
                                <h5 class="text-xl text-black font-bold mt-1">
                                    {{ english_to_persian_num(number_format(\App\Helpers\PriceHelper::getProductPrice($product))) }}
                                </h5>
                            @endif
                        </div>
                    </div>
                </a>
            </div>
        @endforeach

        @if($products->isEmpty())
            <div class="min-w-[180px] md:min-w-[230px] py-8 flex items-center justify-center">
                <p class="text-gray-500 text-sm font-bold">محصولی برای نمایش وجود ندارد</p>
            </div>
        @endif

    </div>
</div>
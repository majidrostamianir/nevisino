<div class="relative border border-slate-300 shadow-xs  mb-8 px-4 rounded-2xl"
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
            <p class="text-xs text-gray-500 ">
                {{ $description }}
            </p>
        </div>

        <a href="{{ route('category-page', $dashedUrl) }}"
           wire:navigate
           class="inline-flex items-center gap-1 text-sm font-semibold  shrink-0 group">
            <span>مشاهده همه</span>
            <svg class="w-4 h-4 transition-transform group-hover:-translate-x-1"
                 fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                      d="M15 5l-7 7 7 7"/>
            </svg>
        </a>
    </div>


    <div class="absolute -bottom-5  left-1/2 -translate-x-1/2 z-10 flex items-center gap-2">
        {{-- دکمه راست --}}
        <button
                @click="scrollRight($refs.sliderContainer)"
                class="flex items-center justify-center bg-white rounded-full shadow-lg p-2 hover:bg-gray-100 transition-all cursor-pointer border border-gray-300">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none"
                 stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M9 18l6-6-6-6"/>
            </svg>
        </button>

        {{-- دکمه چپ --}}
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
         class="flex overflow-x-auto overflow-y-hidden hide-scrollbar gap-x-2 w-full scroll-smooth"
         style="scroll-behavior: smooth;">

        {{-- محصولات --}}
        @foreach($products as $product)
            <div class="min-w-[180px] md:min-w-[230px] py-4 flex"
                 wire:key="product-{{ $product->id }}">
                <a href="{{ route('product-page', [
                    'title' => $product->dashed_url,
                    'npi'   => $product->id,
                ]) }}"
                   wire:navigate
                   class="flex flex-col items-center shadow-xs shadow-gray-200 bg-white/90 rounded-xl cursor-pointer h-full w-full overflow-hidden">
                    <div class="w-full relative overflow-hidden rounded-t-xl">
                        <img class="w-full p-3 rounded-2xl aspect-square hover:scale-135 transition-transform"
                             src="{{ asset('storage/products/' . $product->id . '/small/1.webp') }}"
                             alt="{{ $product->title }}">

                        @if(\App\Helpers\PriceHelper::hasDiscount($product))
                            <div class="absolute top-3 left-3 bg-red-500 text-white px-3 py-1 rounded-full text-xs font-bold animate-pulse">
                                تخفیف ویژه!
                            </div>
                        @endif
                    </div>

                    {{-- flex-1 + flex-col → ناحیه‌ی محتوا پرکننده‌ی فضای باقی‌مانده --}}
                    <div class="flex-1 flex flex-col w-full py-3 px-2">
                        <h5 class="text-sm mb-1 text-right">
                            {{ english_to_persian_num($product->title) }}
                        </h5>

                        {{-- mt-auto → قیمت همیشه به پایین می‌چسبد --}}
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

        {{-- حالت خالی --}}
        @if($products->isEmpty())
            <div class="min-w-[180px] md:min-w-[230px] py-8 flex items-center justify-center">
                <p class="text-gray-500 text-sm font-bold">محصولی برای نمایش وجود ندارد</p>
            </div>
        @endif

    </div>
</div>
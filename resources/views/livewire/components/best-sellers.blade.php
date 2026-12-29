<div class="max-w-7xl   border border-slate-300 shadow-xs mx-auto py-4 mb-16 px-4 rounded-2xl">

    <div class="flex items-center justify-between mb-6">
        <h2 class="text-lg md:text-xl font-bold text-gray-700">پرفروش‌ترین‌ها</h2>
    </div>

    @if($products->isEmpty())
        <p class="text-center text-gray-500 text-sm py-8">
            محصولی برای نمایش وجود ندارد
        </p>
    @else
        <div class="grid grid-cols-4 gap-2 sm:gap-3 md:gap-4">

            @foreach($products as $product)
                <a href="{{ $product['url'] }}"
                   wire:navigate
                   wire:key="best-seller-{{ $product['id'] }}"
                   class="group flex flex-col sm:flex-row sm:items-center
                          gap-1 sm:gap-3  rounded-lg sm:rounded-xl
                          transition-all p-1.5 sm:p-3">

                    {{-- 🖼 تصویر --}}
                    <div class="w-full sm:w-20 md:w-24 aspect-square sm:aspect-square
                                rounded-md sm:rounded-lg overflow-hidden
                                shrink-0 bg-gray-50 relative">

                        @if($product['image'])
                            <img src="{{ $product['image'] }}"
                                 alt="{{ $product['title'] }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover
                                        transition-transform duration-500 ease-out
                                        group-hover:scale-110">
                        @else
                            <div class="w-full h-full flex items-center justify-center">
                                <svg class="w-5 h-5 sm:w-8 sm:h-8 text-gray-300"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                          stroke-width="1.5"
                                          d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                            </div>
                        @endif

                        @if($product['has_discount'])
                            <div class="absolute top-0.5 right-0.5 sm:top-1 sm:right-1
                                        bg-red-500 text-white
                                        px-1 py-0.5 rounded-full
                                        text-[8px] sm:text-[10px] font-bold">
                                تخفیف
                            </div>
                        @endif
                    </div>

                    {{-- 📝 محتوا --}}
                    <div class="flex-1 flex flex-col justify-between
                                sm:h-20 md:h-24 min-w-0 w-full">

                        {{-- اسم --}}
                        <h5 class="text-[10px] sm:text-xs md:text-sm
                                   text-gray-700 text-center sm:text-right
                                   line-clamp-2 leading-3 sm:leading-5
                                   group-hover:text-gray-900 transition-colors">
                            {{ $product['title'] }}
                        </h5>

                        {{-- قیمت --}}
                        <div class="flex flex-col sm:flex-row sm:items-baseline
                                    sm:gap-2 items-center justify-center sm:justify-start
                                    mt-1 sm:mt-0">

                            @if($product['has_discount'])
                                <span class="text-[8px] sm:text-[10px] text-gray-400 line-through
                                             order-2 sm:order-1">
                                    {{ $product['base_price'] }}
                                </span>
                            @endif

                            <span class="text-[11px] sm:text-sm md:text-base  text-black
                                         order-1 sm:order-2">
                                {{ $product['price'] }}
                            </span>
                        </div>
                    </div>
                </a>
            @endforeach

        </div>
    @endif

</div>
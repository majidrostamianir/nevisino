<div class="max-w-7xl mx-auto px-4 mb-18">

    @if($items->isEmpty())
        <p class="text-center text-gray-500 text-sm py-8">
            دسته‌بندی‌ای برای نمایش وجود ندارد
        </p>
    @else
        <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-5 lg:grid-cols-9 gap-4 md:gap-6">

            @foreach($items as $item)
                <a href="{{ $item['url'] }}"
                   wire:navigate
                   wire:key="circle-category-{{ $item['id'] }}"
                   class="group flex flex-col items-center text-center">

                    {{-- تصویر گرد --}}
                    <div class="w-20 h-20 md:w-24 md:h-24 rounded-full overflow-hidden
                                ring-2 ring-gray-100 group-hover:ring-red-400
                                transition-all duration-300 bg-gray-50 shrink-0">

                        @if(! empty($item['image']))
                            <img src="{{ $item['image'] }}"
                                 alt="{{ $item['title'] }}"
                                 loading="lazy"
                                 class="w-full h-full object-cover
                                        transition-transform duration-500 ease-out
                                        group-hover:scale-110">
                        @else
                            <div class="w-full h-full flex items-center justify-center
                                        bg-gradient-to-br from-gray-100 to-gray-200">
                                <span class="text-lg font-bold text-gray-400">
                                    {{ mb_substr($item['title'], 0, 1) }}
                                </span>
                            </div>
                        @endif
                    </div>

                    {{-- متن زیر تصویر --}}
                    <span class="mt-3 text-xs md:text-sm font-semibold text-gray-700
                                 group-hover:text-red-500 transition-colors
                                 line-clamp-2 leading-6">
                        {{ $item['title'] }}
                    </span>
                </a>
            @endforeach

        </div>
    @endif

</div>
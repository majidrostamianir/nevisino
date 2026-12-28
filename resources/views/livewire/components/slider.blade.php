<div class="flex gap-4 mb-8">
    <!-- باکس سفید: سبد تخفیف -->
    <div class="w-3/12 aspect-[2.5] hidden lg:flex bg-yellow-300 shadow-md overflow-hidden rounded-xl text-center flex-col">
        <div class="w-full py-4 font-bold ">
            سبد تخفیف
        </div>
        <div x-data="productCarousel(@js($productsForJs))"
             class="relative flex-1 min-h-[50vh] flex flex-col justify-center">
            <div class="absolute top-0 left-0 right-0 h-0.5  overflow-hidden z-10">
                <div
                        x-ref="progress"
                        class="h-full bg-red-500 transition-none"
                        style="width: 0%;"
                        x-bind:style="progressWidth"
                ></div>
            </div>

            <div class="relative w-[90%] h-[90%] mx-auto flex items-center justify-center ">
                <template x-for="(product, index) in products" :key="index">
                    <a
                            x-show="currentIndex === index"
                            x-transition:enter="transition duration-500"
                            x-transition:enter-start="opacity-0"
                            x-transition:enter-end="opacity-100"
                            x-transition:leave="transition duration-300"
                            x-transition:leave-start="opacity-100"
                            x-transition:leave-end="opacity-0"
                            class="absolute inset-0 flex flex-col items-center justify-center px-4 cursor-pointer"
                            :href="product.link"
                            wire:navigate
                    >
                        <div class="block w-[80%] h-auto mx-auto mb-5 rounded-2xl overflow-hidden shadow-2xl">
                            <img :src="product.image" alt=""
                                 class="w-full h-full rounded-2xl border border-gray-300">
                        </div>

                        <div class="block font-bold text-base line-clamp-2 max-w-full " x-text="product.name"></div>

                        <!-- نمایش قیمت بر اساس تخفیف -->
                        <template x-if="product.has_discount">
                            <div>
                                <div class="text-sm line-through text-gray-400 mt-4"
                                     x-text="formatPrice(product.base_price)"></div>
                                <div class="text-lg font-bold text-green-600"
                                     x-text="formatPrice(product.final_price)"></div>
                            </div>
                        </template>
                        <template x-if="!product.has_discount">
                            <div class="text-lg font-bold text-gray-700 mt-4"
                                 x-text="formatPrice(product.final_price)"></div>
                        </template>
                    </a>
                </template>
            </div>
        </div>
    </div>
    <!-- کاروسل اصلی -->
    <div class="w-full lg:w-9/12 relative ">
        <div x-data="carousel()"
             x-init="slides = [
        ['{{ asset('images/banner1.webp') }}', '/category/دفتر'],
        ['{{ asset('images/banner2.webp') }}', '/category/مداد-رنگی']
    ]"
             class="relative w-full aspect-[2.5] overflow-hidden rounded-2xl shadow">
            <!-- اسلایدها -->
            <div class="relative h-full">
                <template x-for="(slide, index) in slides" :key="index">
                    <div
                            x-show="currentIndex === index"
                            x-transition:enter="transition ease-out duration-700"
                            x-transition:enter-start="opacity-0 translate-x-full"
                            x-transition:enter-end="opacity-100 translate-x-0"
                            x-transition:leave="transition ease-in duration-500"
                            x-transition:leave-start="opacity-100 translate-x-0"
                            x-transition:leave-end="opacity-0 -translate-x-full"
                            class="absolute inset-0 w-full h-full"
                    >
                        <a :href="slide[1]">
                            <img :src="slide[0]" alt="" class="w-full h-full object-cover" loading="lazy">
                        </a>
                    </div>
                </template>

            </div>

            <!-- دکمه قبلی -->
            <button @click="prev()"
                    class="absolute left-4 top-1/2 -translate-y-1/2 bg-white/60 hover:bg-white text-pars-800 cursor-pointer p-1 lg:p-2 rounded-full shadow-xl transition-all hover:scale-110 ">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M15 19l-7-7 7-7"/>
                </svg>
            </button>

            <!-- دکمه بعدی -->
            <button @click="next()"
                    class="absolute right-4 top-1/2 -translate-y-1/2 bg-white/60 hover:bg-white text-pars-800 cursor-pointer p-1 lg:p-2 rounded-full shadow-xl transition-all hover:scale-110 ">
                <svg class="w-7 h-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M9 5l7 7-7 7"/>
                </svg>
            </button>

            <!-- دات‌های پایین -->
            <div class="absolute bottom-5 left-1/2 -translate-x-1/2 flex flex-row-reverse gap-3 ">
                <template x-for="(slide, index) in slides">
                    <button @click="currentIndex = index; resetInterval()"
                            :class="currentIndex === index ? 'bg-white w-12 h-3 ' : 'bg-white/60 hover:bg-white/90 w-3 h-3'"
                            class="rounded-full transition-all duration-300 shadow-lg cursor-pointer">
                    </button>
                </template>
            </div>
        </div>
    </div>
</div>

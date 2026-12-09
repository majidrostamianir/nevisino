@push('editor')
    <style>
        [x-cloak] {
            display: none !important;
        }
    </style>
@endpush

<div>
    {{-- دکمه‌های قبلی و بعدی --}}
    <div class="flex justify-between items-center gap-2 w-full mb-4">
        @php
            $prevId = $product->id - 1;
            $nextId = $product->id + 1;
            $prevProduct = \App\Models\Product::find($prevId);
            $nextProduct = \App\Models\Product::find($nextId);
        @endphp

        <div class="bg-gray-400 rounded-2xl px-2 py-1 text-white min-w-0 max-w-[45%]">
            <a href="{{ $prevProduct ? route('admin.product.save', $prevProduct->id) : '#' }}"
               class="inline-flex items-center gap-2 w-full px-3 py-1 text-white no-underline transition-all duration-300 min-w-0
                      {{ $prevProduct ? 'hover:bg-white/20 hover:rounded-xl' : 'opacity-50 cursor-not-allowed' }}"
               title="محصول قبلی">
                <span class="text-lg leading-none flex-shrink-0">→</span>
                <span class="overflow-hidden text-ellipsis whitespace-nowrap min-w-0">{{ $prevProduct ? $prevProduct->title : 'محصول قبلی' }}</span>
            </a>
        </div>

        <div class="bg-gray-400 rounded-2xl px-2 py-1 text-white min-w-0 max-w-[45%]">
            <a href="{{ $nextProduct ? route('admin.product.save', $nextProduct->id) : '#' }}"
               class="inline-flex items-center gap-2 w-full px-3 py-1 text-white no-underline transition-all duration-300 min-w-0
                      {{ $nextProduct ? 'hover:bg-white/20 hover:rounded-xl' : 'opacity-50 cursor-not-allowed' }}"
               title="محصول بعدی">
                <span class="overflow-hidden text-ellipsis whitespace-nowrap min-w-0">{{ $nextProduct ? $nextProduct->title : 'محصول بعدی' }}</span>
                <span class="text-lg leading-none flex-shrink-0">←</span>
            </a>
        </div>
    </div>

    <div class="sm:flex sm:flex-wrap justify-between">
        {{-- دسته بندی با جستجو --}}
        <div class="sm:w-3/12 p-1">
            <small class="pr-2">دسته بندی</small>
            <div class="relative w-full" x-data="{
                open: false,
                search: '',
                selected: @entangle('categoryId'),
                options: @js(\App\Models\Category::whereNotNull('parent_id')->pluck('title', 'id')->prepend('دسته بندی', '')->toArray()),
                get filteredOptions() {
                    if (!this.search) return this.options;
                    const q = this.search.toLowerCase();
                    return Object.fromEntries(
                        Object.entries(this.options).filter(([k, v]) => v.toLowerCase().includes(q))
                    );
                },
                selectOption(key) {
                    this.open = false;
                    this.search = '';
                    this.selected = key;
                    $wire.set('categoryId', key === '' ? null : Number(key));
                }
            }">
                <div @click="open = !open"
                     class="w-full min-h-[42px] flex items-center justify-between gap-2 rounded-xl border bg-white px-4 py-2 text-sm text-right cursor-pointer transition
                            focus:outline-none focus:ring-2 focus:ring-pars-400/30"
                     :class="open ? 'border-pars-400 ring-2 ring-pars-400/30' : 'border-gray-300 hover:border-pars-300'">
                    <span x-text="options[selected] || 'انتخاب کنید'"
                          :class="selected ? 'text-gray-800' : 'text-gray-400'"></span>
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200"
                         :class="open ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                <div x-show="open" x-cloak @click.away="open = false"
                     x-transition.opacity.duration.150ms
                     class="absolute z-[9999] left-0 right-0 mt-1.5 bg-white border border-gray-300 rounded-xl shadow-2xl overflow-hidden">
                    <div class="p-2 border-b border-gray-100 bg-gray-50">
                        <input type="text" x-model="search" @click.stop
                               placeholder="جستجوی دسته بندی..."
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none
                                      focus:border-pars-400 focus:ring-2 focus:ring-pars-400/20">
                    </div>
                    <div class="max-h-56 overflow-y-auto">
                        <template x-for="[key, label] in Object.entries(filteredOptions)" :key="key">
                            <div @click="selectOption(key)"
                                 class="px-4 py-2.5 text-sm cursor-pointer transition-colors border-b border-gray-50 last:border-b-0"
                                 :class="String(selected) === String(key)
                                         ? 'bg-pars-50 text-pars-700 font-semibold'
                                         : 'text-gray-700 hover:bg-gray-50'"
                                 x-text="label"></div>
                        </template>
                        <div x-show="Object.keys(filteredOptions).length === 0"
                             class="px-4 py-3 text-sm text-gray-400 text-center">
                            موردی یافت نشد
                        </div>
                    </div>
                </div>
            </div>
            @error('categoryId')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- برند با جستجو --}}
        <div class="sm:w-3/12 p-1">
            <small class="pr-2">برند</small>
            <div class="relative w-full" x-data="{
                open: false,
                search: '',
                selected: @entangle('brandId'),
                options: @js(\App\Models\Brand::where('status', true)->orderBy('order')->pluck('name', 'id')->prepend('انتخاب برند', '')->toArray()),
                get filteredOptions() {
                    if (!this.search) return this.options;
                    const q = this.search.toLowerCase();
                    return Object.fromEntries(
                        Object.entries(this.options).filter(([k, v]) => v.toLowerCase().includes(q))
                    );
                },
                selectOption(key) {
                    this.open = false;
                    this.search = '';
                    this.selected = key;
                    $wire.set('brandId', key === '' ? null : Number(key));
                }
            }">
                <div @click="open = !open"
                     class="w-full min-h-[42px] flex items-center justify-between gap-2 rounded-xl border bg-white px-4 py-2 text-sm text-right cursor-pointer transition
                            focus:outline-none focus:ring-2 focus:ring-pars-400/30"
                     :class="open ? 'border-pars-400 ring-2 ring-pars-400/30' : 'border-gray-300 hover:border-pars-300'">
                    <span x-text="options[selected] || 'انتخاب کنید'"
                          :class="selected ? 'text-gray-800' : 'text-gray-400'"></span>
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200"
                         :class="open ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                <div x-show="open" x-cloak @click.away="open = false"
                     x-transition.opacity.duration.150ms
                     class="absolute z-[9999] left-0 right-0 mt-1.5 bg-white border border-gray-300 rounded-xl shadow-2xl overflow-hidden">
                    <div class="p-2 border-b border-gray-100 bg-gray-50">
                        <input type="text" x-model="search" @click.stop
                               placeholder="جستجوی برند..."
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none
                                      focus:border-pars-400 focus:ring-2 focus:ring-pars-400/20">
                    </div>
                    <div class="max-h-56 overflow-y-auto">
                        <template x-for="[key, label] in Object.entries(filteredOptions)" :key="key">
                            <div @click="selectOption(key)"
                                 class="px-4 py-2.5 text-sm cursor-pointer transition-colors border-b border-gray-50 last:border-b-0"
                                 :class="String(selected) === String(key)
                                         ? 'bg-pars-50 text-pars-700 font-semibold'
                                         : 'text-gray-700 hover:bg-gray-50'"
                                 x-text="label"></div>
                        </template>
                        <div x-show="Object.keys(filteredOptions).length === 0"
                             class="px-4 py-3 text-sm text-gray-400 text-center">
                            موردی یافت نشد
                        </div>
                    </div>
                </div>
            </div>
            @error('brandId')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- تنوع --}}
        <div class="sm:w-3/12 p-1">
            <small class="pr-2">تنوع</small>
            <input type="text" class="w-full rounded-2xl bg-white pr-2 border border-gray-300" placeholder="تنوع"
                   wire:model.blur="variant">
            @error('variant')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- کد کالا --}}
        <div class="sm:w-3/12 p-1">
            <small class="pr-2">کد کالا</small>
            <input type="text" class="w-full rounded-2xl bg-white pr-2 border border-gray-300" placeholder="کد کالا"
                   wire:model="code">
            @error('code')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- عنوان و آدرس --}}
        <div class="sm:w-full p-1">
            <small class="pr-2">عنوان و آدرس</small>
            <input type="text" class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="عنوان و آدرس" wire:model="title">
            @error('title')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- لینک ترب --}}
        <div class="sm:w-full p-1">
            <small class="pr-2">لینک ترب</small>
            <input type="url" class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="https://torob.com/..." wire:model="torob_url">
            @error('torob_url')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- توضیحات --}}
        <div class="sm:w-full p-4 bg-white rounded-2xl my-4">
            <div class="flex items-center justify-between mb-2">
                <small class="mr-2 text-gray-700 font-medium">توضیحات</small>
                <span class="text-xs text-gray-400">HTML</span>
            </div>

            <div class="flex flex-wrap gap-2 mb-3 p-2 bg-gray-100 border border-gray-300 rounded-xl">
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'p')">P
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'h1')">H1
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'h2')">H2
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'h3')">H3
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'h4')">H4
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertImageTag('description')">IMG
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'strong')">B
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertHtmlTag('description', 'span')">SPAN
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertBrTag('description')">BR
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertTableTag('description')">TABLE
                </button>
                <button type="button"
                        class="inline-flex items-center justify-center min-w-[42px] h-[34px] px-2.5 border border-gray-300 rounded-lg bg-white text-gray-700 text-xs font-bold cursor-pointer transition-all hover:bg-gray-100 hover:border-gray-400 active:scale-95"
                        onclick="insertUlTag('description')">UL
                </button>
            </div>

            <textarea
                    id="description"
                    wire:model.live="description"
                    rows="15"
                    spellcheck="false"
                    class="w-full min-h-[260px] p-4 border border-gray-300 rounded-xl bg-gray-50 text-gray-800 font-mono text-sm leading-relaxed resize-y outline-none transition-all
                           focus:border-transparent focus:ring-2 focus:ring-purple-300"
                    dir="rtl"
                    placeholder="توضیحات را به صورت HTML اینجا بنویسید..."
            >{{ $description }}</textarea>

            @error('description')
            <span class="text-xs text-red-500 mt-1">{{ $message }}</span>
            @enderror
        </div>
    </div>

    {{-- بخش قیمت‌ها --}}
    <div class="flex flex-wrap items-center gap-3 sm:gap-4 mt-4 w-full">
        <h3 class="text-lg font-bold text-gray-700 pr-2">💰 قیمت‌ها</h3>
        <div class="flex items-center gap-2">
            <label class="text-sm font-medium text-gray-700 whitespace-nowrap">درصد سود:</label>
            <input type="number"
                   wire:model.live.debounce.1000ms="profitPercent"
                   class="w-16 rounded-lg border border-gray-300 px-2 text-sm focus:border-pars-500 focus:ring-1 focus:ring-pars-500"
                   min="0" max="1000">
            <span class="text-xs text-gray-500">%</span>
        </div>
        <div class="flex items-center gap-2">
            <label class="text-sm font-medium text-gray-700 whitespace-nowrap">
                کارمزد درگاه قسطی:
            </label>
            <input
                    type="number"
                    wire:model.live.debounce.1000ms="gatewayFeePercent"
                    class="w-16 rounded-lg border border-gray-300 px-2 text-sm"
                    min="0"
                    max="100">
            <span class="text-xs text-gray-500">%</span>
        </div>
    </div>

    <div class="sm:flex sm:flex-wrap justify-between mt-4 border-t border-gray-200 pt-4">

        {{-- قیمت عمده --}}
        <div class="sm:w-4/12 p-1">
            <small class="pr-2">قیمت عمده</small>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="قیمت عمده به تومان" wire:model="prices.bulk_price">
            @error('prices.bulk_price')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
            @if($product->exists && $product->bulk_price)
                <div class="text-[0.7rem] text-gray-500 mt-0.5 pr-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">قبلی: {{ english_to_persian_num(number_format($product->bulk_price_previous ?? 0)) }} تومان</span>
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">بروزرسانی: {{ english_to_persian_num(verta($product->bulk_price_updated_at)->format('H:i - Y/m/d')) }}</span>
                </div>
            @endif
        </div>
        {{-- قیمت اصلی --}}
        <div class="sm:w-4/12 p-1">
            <div class="flex gap-2">
                <small class="pr-2">قیمت اصلی <span class="text-red-500">*</span></small>
                @if($price_for_show > 0)
                    <small class="block text-blue-400 mb-1">
                        {{ english_to_persian_num(number_format($price_for_show)) }}
                    </small>
                @endif
            </div>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="قیمت اصلی به تومان" wire:model="prices.price">
            @error('prices.price')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
            @if($product->exists && $product->price)
                <div class="text-[0.7rem] text-gray-500 mt-0.5 pr-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">قبلی: {{ english_to_persian_num(number_format($product->price_previous ?? 0)) }} تومان</span>
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">بروزرسانی: {{ english_to_persian_num(verta($product->price_updated_at)->format('H:i - Y/m/d')) }}</span>
                </div>
            @endif
        </div>
        {{-- قیمت اقساطی --}}
        <div class="sm:w-4/12 p-1">
            <div class="flex gap-2">
                <small class="pr-2">قیمت اقساطی</small>
                @if($installment_price_for_show > 0)
                    <small class="block text-blue-400 mb-1">
                        {{ english_to_persian_num(number_format($installment_price_for_show)) }}
                    </small>
                @endif
            </div>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="قیمت اقساطی به تومان" wire:model="prices.installment_price">
            @error('prices.installment_price')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
            @if($product->exists && $product->installment_price)
                <div class="text-[0.7rem] text-gray-500 mt-0.5 pr-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">قبلی: {{ english_to_persian_num(number_format($product->installment_price_previous ?? 0)) }} تومان</span>
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">بروزرسانی: {{ english_to_persian_num(verta($product->installment_price_updated_at)->format('H:i - Y/m/d')) }}</span>
                </div>
            @endif
        </div>

        {{-- قیمت تخفیف‌خورده --}}
        <div class="sm:w-4/12 p-1">
            <small class="pr-2">قیمت تخفیف‌خورده</small>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="قیمت تخفیف‌خورده به تومان" wire:model="prices.discounted_price">
            @error('prices.discounted_price')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
            @if($product->exists && $product->discounted_price)
                <div class="text-[0.7rem] text-gray-500 mt-0.5 pr-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">قبلی: {{ english_to_persian_num(number_format($product->discounted_price_previous ?? 0)) }} تومان</span>
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">بروزرسانی: {{ english_to_persian_num(verta($product->discounted_price_updated_at)->format('H:i - Y/m/d')) }}</span>
                </div>
            @endif
        </div>

        {{-- قیمت اقساطی تخفیف‌خورده --}}
        <div class="sm:w-4/12 p-1">
            <small class="pr-2">قیمت اقساطی تخفیف‌خورده</small>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="قیمت اقساطی تخفیف‌خورده به تومان" wire:model="prices.discounted_installment_price">
            @error('prices.discounted_installment_price')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
            @if($product->exists && $product->discounted_installment_price)
                <div class="text-[0.7rem] text-gray-500 mt-0.5 pr-2 flex flex-wrap gap-x-2 gap-y-1">
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">قبلی: {{ english_to_persian_num(number_format($product->discounted_installment_price_previous ?? 0)) }} تومان</span>
                    <span class="bg-gray-100 px-2 py-0.5 rounded-xl">بروزرسانی: {{ english_to_persian_num(verta($product->discounted_installment_price_updated_at)->format('H:i - Y/m/d')) }}</span>
                </div>
            @endif
        </div>

        {{-- موجودی --}}
        <div class="sm:w-4/12 p-1">
            <small class="pr-2">موجودی</small>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="موجودی" wire:model="stock" @if($variant) disabled @endif>
            @error('stock')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>
    </div>

    {{-- بخش اندازه و وزن --}}
    <div class="sm:flex sm:flex-wrap justify-between mt-4 border-t border-gray-200 pt-4">
        <h3 class="w-full text-lg font-bold text-gray-700 mb-3 pr-2">📦 ابعاد و وزن</h3>

        {{-- اندازه کارتن با جستجو --}}
        <div class="sm:w-6/12 p-1">
            <small class="pr-2">حداقل اندازه کارتن پستی</small>
            <div class="relative w-full" x-data="{
                open: false,
                search: '',
                selected: @entangle('size').defer,
                options: {
                    '0': 'انتخاب کنید',
                    '1': 'کارتن پستی سایز 1',
                    '2': 'کارتن پستی سایز 2',
                    '3': 'کارتن پستی سایز 3',
                    '4': 'کارتن پستی سایز 4',
                    '5': 'کارتن پستی سایز 5',
                    '6': 'کارتن پستی سایز 6',
                    '7': 'کارتن پستی سایز 7',
                    '8': 'کارتن پستی سایز 8',
                    '9': 'کارتن پستی سایز 9'
                },
                get filteredOptions() {
                    if (!this.search) return this.options;
                    const q = this.search.toLowerCase();
                    return Object.fromEntries(
                        Object.entries(this.options).filter(([k, v]) => v.toLowerCase().includes(q))
                    );
                },
                selectOption(key) {
                    this.open = false;
                    this.search = '';
                    this.selected = key;
                    $wire.set('size', key);
                }
            }">
                <div @click="open = !open"
                     class="w-full min-h-[42px] flex items-center justify-between gap-2 rounded-xl border bg-white px-4 py-2 text-sm text-right cursor-pointer transition
                            focus:outline-none focus:ring-2 focus:ring-pars-400/30"
                     :class="open ? 'border-pars-400 ring-2 ring-pars-400/30' : 'border-gray-300 hover:border-pars-300'">
                    <span x-text="options[selected] || 'انتخاب کنید'"
                          :class="selected ? 'text-gray-800' : 'text-gray-400'"></span>
                    <svg class="w-4 h-4 text-gray-400 flex-shrink-0 transition-transform duration-200"
                         :class="open ? 'rotate-180' : ''"
                         fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                    </svg>
                </div>

                <div x-show="open" x-cloak @click.away="open = false"
                     x-transition.opacity.duration.150ms
                     class="absolute z-[9999] left-0 right-0 mt-1.5 bg-white border border-gray-300 rounded-xl shadow-2xl overflow-hidden">
                    <div class="p-2 border-b border-gray-100 bg-gray-50">
                        <input type="text" x-model="search" @click.stop
                               placeholder="جستجوی سایز کارتن..."
                               class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2 text-sm outline-none
                                      focus:border-pars-400 focus:ring-2 focus:ring-pars-400/20">
                    </div>
                    <div class="max-h-56 overflow-y-auto">
                        <template x-for="[key, label] in Object.entries(filteredOptions)" :key="key">
                            <div @click="selectOption(key)"
                                 class="px-4 py-2.5 text-sm cursor-pointer transition-colors border-b border-gray-50 last:border-b-0"
                                 :class="String(selected) === String(key)
                                         ? 'bg-pars-50 text-pars-700 font-semibold'
                                         : 'text-gray-700 hover:bg-gray-50'"
                                 x-text="label"></div>
                        </template>
                        <div x-show="Object.keys(filteredOptions).length === 0"
                             class="px-4 py-3 text-sm text-gray-400 text-center">
                            موردی یافت نشد
                        </div>
                    </div>
                </div>
            </div>
            @error('size')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>

        {{-- وزن --}}
        <div class="sm:w-6/12 p-1">
            <small class="pr-2">وزن به گرم <span class="text-red-500">*</span></small>
            <input type="number" x-on:wheel.prevent class="w-full rounded-2xl bg-white pr-2 border border-gray-300"
                   placeholder="وزن به گرم" wire:model="weight">
            @error('weight')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>
    </div>

    {{-- ویژگی‌ها و صفحات --}}
    <div class="sm:flex sm:flex-wrap justify-between mt-4 border-t border-gray-200 pt-4">
        <h3 class="w-full text-lg font-bold text-gray-700 mb-3 pr-2">🏷️ ویژگی‌ها و صفحات</h3>

        {{-- ویژگی های محصول --}}
        <div class="relative sm:w-1/2 p-1">
            <small class="pr-2">ویژگی های محصول</small>
            <div class="w-full relative rounded-2xl bg-white border border-gray-300">
                <div class="px-2 flex flex-wrap items-center gap-1 min-h-[42px]">
                    @foreach ($selectedAttrs as $attributeId => $data)
                        <div class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-medium bg-pars-100 text-pars-700">
                            <span>{{ $data['attribute_name'] }} : {{ $data['value'] }}</span>
                            <button wire:click="removeAttr({{ $attributeId }})" class="text-red-600 hover:text-red-800"
                                    title="حذف">🗑️
                            </button>
                        </div>
                    @endforeach
                    <input class="flex-1 min-w-[100px] outline-none py-2" type="text"
                           wire:model.live.debounce.300ms="queryAttr" wire:focus="focusAttr" wire:click.away="blurAttr"
                           placeholder="جستجوی ویژگی ها...">
                </div>
                @if ($isFocusedAttr && !empty($attrs))
                    <ul class="absolute z-10 bg-white mt-1 rounded shadow w-full max-h-60 overflow-y-auto">
                        @foreach ($attrs as $item)
                            <li wire:click="selectAttr({{ $item['attribute_id'] }}, {{ $item['value_id'] }}, '{{ $item['attribute_name'] }}', '{{ $item['value'] }}')"
                                class="px-2 py-1 cursor-pointer hover:bg-pars-400 hover:text-pars-500">
                                {{ $item['attribute_name'] }} : {{ $item['value'] }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>

        {{-- صفحات نمایش دهنده --}}
        <div class="relative sm:w-1/2 p-1">
            <small class="pr-2">صفحات نمایش دهنده این محصول <span class="text-red-500">*</span></small>
            <div class="w-full relative rounded-2xl bg-white border border-gray-300">
                <div class="px-2 flex flex-wrap items-center gap-1 min-h-[42px]">
                    @foreach ($selectedUrls as $key => $value)
                        <div class="inline-flex items-center gap-1 px-2 py-1 rounded-lg text-xs font-medium bg-pars-100 text-pars-700">
                            <span>{{ $value }}</span>
                            <button wire:click="removeUrl({{ $key }})" class="text-red-600 hover:text-red-800"
                                    title="حذف">🗑️
                            </button>
                        </div>
                    @endforeach
                    <input class="flex-1 min-w-[100px] outline-none py-2" type="text" wire:focus="focus"
                           wire:click.away="blur" wire:model.live.debounce.300ms="query"
                           placeholder="جستجوی سردسته ها...">
                </div>
                @if ($isFocused && !empty($urls))
                    <ul class="absolute z-10 bg-white mt-1 rounded shadow w-full max-h-60 overflow-y-auto">
                        @foreach ($urls as $key => $value)
                            <li wire:click="selectUrl({{ $key }})"
                                class="px-2 py-1 cursor-pointer hover:bg-pars-400 hover:text-pars-500">
                                {{ $value }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
            @error('selectedUrls')
            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
            @enderror
        </div>
    </div>

    {{-- ویژگی‌های تنوع --}}
    @if($variant)
        <div class="w-full rounded-2xl p-2 sm:p-3 mt-4 border border-gray-200">
            <h3 class="font-bold text-gray-700 mb-3">🔹 ویژگی‌های تنوع</h3>

            @foreach($variants as $i => $variantItem)
                <div class="mb-4 pb-4 border-b border-gray-100 last:border-b-0 last:mb-0 last:pb-0">
                    <div class="flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-start">

                        {{-- نام ویژگی --}}
                        <div class="flex items-start gap-2 w-full sm:flex-1 sm:min-w-[200px]">
                            <span class="w-6 flex-shrink-0 text-gray-500 text-sm pt-2 sm:pt-1">{{ $i+1 }}.</span>
                            <div class="flex-1 min-w-0">
                                <small class="pr-2 text-gray-500 sm:hidden">نام ویژگی</small>
                                <input type="text"
                                       class="w-full rounded-2xl pr-2 border border-gray-300"
                                       placeholder="نام ویژگی (مثلاً قرمز، بتمن)"
                                       wire:model="variants.{{ $i }}.name">
                                @error('variants.' . $i . '.name')
                                <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>

                        {{-- موجودی --}}
                        <div class="w-full sm:w-32 sm:flex-shrink-0">
                            <small class="pr-2 text-gray-500 sm:hidden">موجودی</small>
                            <input type="number" x-on:wheel.prevent
                                   class="w-full rounded-2xl pr-2 border border-gray-300"
                                   placeholder="موجودی"
                                   wire:model="variants.{{ $i }}.stock">
                            @error('variants.' . $i . '.stock')
                            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- لینک ترب --}}
                        <div class="w-full sm:flex-1 sm:min-w-[220px]">
                            <small class="pr-2 text-gray-500 sm:hidden">لینک ترب</small>
                            <input type="url"
                                   class="w-full rounded-2xl pr-2 border border-gray-300"
                                   placeholder="لینک ترب (https://torob.com/...)"
                                   wire:model="variants.{{ $i }}.torob_url">
                            @error('variants.' . $i . '.torob_url')
                            <span class="text-xs text-red-500 font-semibold">{{ $message }}</span>
                            @enderror
                        </div>

                        {{-- دکمه حذف --}}
                        <div class="w-full sm:w-auto">
                            <button type="button"
                                    class="w-full sm:w-auto text-red-500 font-bold px-3 py-2 cursor-pointer hover:text-red-700 rounded-2xl border border-red-200 hover:bg-red-50 text-sm"
                                    wire:click="removeVariant({{ $i }})">
                                🗑️ حذف
                            </button>
                        </div>
                    </div>
                </div>
            @endforeach

            <button type="button"
                    class="w-full sm:w-auto mt-2 bg-gradient-to-r from-pars-500 to-pars-800 hover:from-pars-600 hover:to-pars-900 text-white text-sm px-4 py-2 rounded-2xl cursor-pointer"
                    wire:click="addVariant">
                + افزودن ویژگی
            </button>
        </div>
    @endif

    {{-- دکمه ذخیره --}}
    <div class="w-full text-center my-4">
        <button class="w-full sm:w-1/2 rounded-2xl p-2 cursor-pointer bg-gradient-to-r from-pars-500 to-pars-800 hover:from-pars-600 hover:to-pars-900 text-white transition-all font-bold shadow-lg"
                wire:click="save()">
            💾 ذخیره و آپلود عکس ها
        </button>
    </div>

    {{-- آپلود عکس --}}
    @if($product->id)
        <div class="sm:flex sm:flex-wrap gap-2">
            @foreach($product->variants as $value)
                <livewire:admin.product.upload :product="$product" :variant="$value"/>
            @endforeach
            <livewire:admin.product.upload :product="$product"/>
        </div>
    @endif

    {{-- اسکریپت ویرایشگر HTML --}}
    <script>
        function getHtmlEditor(editorId) {
            return document.getElementById(editorId);
        }

        function notifyHtmlEditor(editor) {
            editor.dispatchEvent(new Event('input', {bubbles: true}));
            editor.focus();
        }

        function insertHtmlTag(editorId, tag) {
            const editor = getHtmlEditor(editorId);
            if (!editor) return;

            const start = editor.selectionStart;
            const end = editor.selectionEnd;
            const selectedText = editor.value.substring(start, end);
            const html = selectedText.length > 0
                ? '<' + tag + '>' + selectedText + '</' + tag + '>'
                : '<' + tag + '></' + tag + '>';

            editor.setRangeText(html, start, end, 'end');
            notifyHtmlEditor(editor);
        }

        function insertImageTag(editorId) {
            const editor = getHtmlEditor(editorId);
            if (!editor) return;

            const start = editor.selectionStart;
            const end = editor.selectionEnd;
            const selectedText = editor.value.substring(start, end);
            const html = selectedText.length > 0
                ? '<img src="' + selectedText + '" alt="" class="article-image">'
                : '<img src="" alt="" class="article-image">';

            editor.setRangeText(html, start, end, 'end');
            notifyHtmlEditor(editor);
        }

        function insertBrTag(editorId) {
            const editor = getHtmlEditor(editorId);
            if (!editor) return;

            const start = editor.selectionStart;
            const end = editor.selectionEnd;
            editor.setRangeText('<br>', start, end, 'end');
            notifyHtmlEditor(editor);
        }

        function insertUlTag(editorId) {
            const editor = getHtmlEditor(editorId);
            if (!editor) return;

            const start = editor.selectionStart;
            const end = editor.selectionEnd;
            const selectedText = editor.value.substring(start, end);

            const html = selectedText.length > 0
                ? `<ul>
    <li>${selectedText}</li>
    <li>مورد دوم</li>
    <li>مورد سوم</li>
</ul>`
                : `<ul>
    <li>مورد اول</li>
    <li>مورد دوم</li>
    <li>مورد سوم</li>
</ul>`;

            editor.setRangeText(html, start, end, 'end');
            notifyHtmlEditor(editor);
        }

        function insertTableTag(editorId) {
            const editor = getHtmlEditor(editorId);
            if (!editor) return;

            const start = editor.selectionStart;
            const end = editor.selectionEnd;
            const selectedText = editor.value.substring(start, end);

            const html = selectedText.length > 0
                ? `<table>
                <thead>
                    <tr>
                        <th>${selectedText}</th>
                        <th>عنوان</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>مقدار</td>
                        <td>مقدار</td>
                    </tr>
                    <tr>
                        <td>مقدار</td>
                        <td>مقدار</td>
                    </tr>
                </tbody>
                </table>`
                            : `<table>
                <thead>
                    <tr>
                        <th>عنوان ۱</th>
                        <th>عنوان ۲</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>مقدار</td>
                        <td>مقدار</td>
                    </tr>
                    <tr>
                        <td>مقدار</td>
                        <td>مقدار</td>
                    </tr>
                </tbody>
            </table>`;

            editor.setRangeText(html, start, end, 'end');
            notifyHtmlEditor(editor);
        }
    </script>
</div>
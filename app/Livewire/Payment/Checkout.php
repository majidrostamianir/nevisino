<?php

namespace App\Livewire\Payment;

use App\Models\Address;
use App\Models\Order;
use App\Models\Setting;
use App\Models\Transaction;
use App\Models\User;
use App\Services\TorobpayService;
use App\Helpers\PriceHelper;
use App\Helpers\Site;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Livewire\Component;
use Shetabit\Multipay\Invoice;
use Shetabit\Payment\Facade\Payment;

class Checkout extends Component
{
    public $recipient_name, $recipient_mobile, $province_id, $city_id, $postal_address, $zipcode, $description;
    public User $user;
    public Address|null $selectedAddress = null;
    public Collection $addresses;
    public $cities = [];
    public $showPopup = false;
    public string $shipping_method = 'post_cod';
    public string $payment_method = 'gateway';

    public int $shipping_price = 0;
    public int $free_shipping_threshold = 0;
    public int $sum = 0, $amount = 0;

    public bool $torobpayEligible = false;
    public string $torobpayTitle = 'پرداخت اقساطی با ترب پی';
    public string $torobpayDescription = '';

    protected $rules = [
        'recipient_name' => 'required|min:3|string',
        'recipient_mobile' => 'required|digits:11|regex:/^09\d{9}$/',
        'province_id' => 'required|string|min:1|max:3',
        'city_id' => 'required|string|min:1|max:5',
        'postal_address' => 'required|string|min:10|max:200',
        'zipcode' => 'required|digits:10',
        'description' => 'nullable|string|max:200',
    ];

    // ─────────────────────────────────────────────
    // Lifecycle
    // ─────────────────────────────────────────────

    public function mount()
    {
        $this->user = Auth::user();
        $this->addresses = $this->user->addresses()->get();
        $this->selectedAddress = $this->addresses[0] ?? null;

        $cart = $this->freshCart();

        if ($cart === false) {
            return;
        }

        $this->checkTorobpayEligibility();
        $this->setDefaultPaymentMethod();
    }

    public function render()
    {
        return view('livewire.payment.checkout');
    }

    // ─────────────────────────────────────────────
    // Public actions (Livewire bindings)
    // ─────────────────────────────────────────────

    public function updateShippingMethod($method)
    {
        $allowed = ['post_cod', 'post_cash', 'post_free', 'tipax_cod', 'tipax_cash', 'tipax_free'];
        if (!in_array($method, $allowed, true)) {
            abort(403);
        }
        $this->shipping_method = $method;

        $cart = $this->freshCart();
        if ($cart === false) {
            return;
        }

        $this->checkTorobpayEligibility();
    }

    public function selectAddress($value)
    {
        $this->dispatch('close-popup');
        $this->selectedAddress = Address::query()
            ->where('user_id', Auth::id())
            ->findOrFail($value);
    }

    public function changeAddress()
    {
        $this->dispatch('close-popup');
        $this->selectedAddress = null;
        $this->recipient_mobile = $this->user->mobile;
    }

    public function updatedProvinceId($provinceId)
    {
        $this->cities = \App\Models\City::where('province_id', $provinceId)->get();
        $this->city_id = null;
    }

    private function calculateAmount()
    {
        $this->amount = $this->sum + $this->shipping_price;
    }

    public function pay()
    {
        $this->normalizeInputs();

        $this->validateOnly('description');

        if ($this->selectedAddress === null) {
            $this->validate();
            $this->selectedAddress = $this->createAddressFromInputs();
        }

        $cart = $this->freshCart();

        if ($cart === false) {
            return;
        }

        $this->cancelPendingOrders();
        $this->guardPaymentMethod();

        $orderParams = $this->getOrderParams();

        return match ($this->payment_method) {
            'gateway' => $this->payWithGateway($cart, $orderParams),
            'card' => $this->payWithCard($cart, $orderParams),
            'torobpay' => $this->payWithTorobpay($cart, $orderParams),
        };
    }

    // ─────────────────────────────────────────────
    // Calculation
    // ─────────────────────────────────────────────

    /**
     * سبد را تازه می‌گیرد، اعتبارش را چک می‌کند، و محاسبات را انجام می‌دهد.
     * در صورت مشکل: پیام نمایش می‌دهد و false برمی‌گرداند.
     *
     * @return \App\Models\Cart|false
     */
    private function freshCart()
    {
        $cart = $this->getUserCart();

        if (!$cart || $cart->items->isEmpty()) {
            $this->dispatch(
                'showNotification',
                message: 'سبد خرید شما خالی است.',
                type: 'error'
            );
            return false;
        }

        $hasValidItem = $cart->items->contains(fn($item) => $item->product !== null);
        if (!$hasValidItem) {
            $this->dispatch(
                'showNotification',
                message: 'محصولات سبد خرید شما دیگر در دسترس نیستند.',
                type: 'error'
            );
            return false;
        }

        $outOfStock = $this->getOutOfStockItems($cart);
        if (!empty($outOfStock)) {
            $this->dispatch(
                'showNotification',
                message: 'موجودی این محصولات کافی نیست: ' . implode('، ', $outOfStock),
                type: 'error'
            );
            return false;
        }

        // محاسبه‌ی مجموع از همان سبد تازه
        $this->sum = $cart->items->sum(
            fn($item) => PriceHelper::getProductPrice($item->product) * $item->quantity
        );

        $this->calculateShipping();
        $this->calculateAmount();

        return $cart;
    }


    private function calculateShipping(): void
    {
        $this->free_shipping_threshold = Setting::get('free_shipping_threshold');

        if ($this->sum < $this->free_shipping_threshold && in_array($this->shipping_method, ['post_free', 'tipax_free'])) {
            $this->shipping_method = 'post_cod';
        }

        if ($this->sum >= $this->free_shipping_threshold && in_array($this->shipping_method, ['post_cash', 'tipax_cash', 'post_cod', 'tipax_cod'])) {
            $this->shipping_method = 'post_free';
        }

        if ($this->sum < $this->free_shipping_threshold) {
            $this->shipping_price = match ($this->shipping_method) {
                'post_cash' => Setting::get('post_price'),
                'tipax_cash' => Setting::get('tipax_price'),
                'post_cod', 'post_free', 'tipax_cod', 'tipax_free' => 0,
                default => 0,
            };
        } else {
            $this->shipping_price = 0;
        }
    }



    // ─────────────────────────────────────────────
    // Torobpay eligibility
    // ─────────────────────────────────────────────

    private function checkTorobpayEligibility(): void
    {
        $this->torobpayEligible = false;

        // در سایت اصلی اصلاً ترب‌پی وجود ندارد
        if (Site::isMain()) {
            return;
        }

        if ($this->amount <= 0) {
            return;
        }

        try {
            $result = app(TorobpayService::class)->checkEligible($this->amount);
            $this->torobpayEligible = $result['eligible'];

            if ($result['eligible']) {
                $this->torobpayTitle = $result['message_title'] ?? 'پرداخت اقساطی با ترب پی';
                $this->torobpayDescription = $result['description'] ?? '';
            }
        } catch (\Exception $e) {
            $this->torobpayEligible = false;
        }
    }

    private function setDefaultPaymentMethod(): void
    {
        $this->payment_method = Site::isGhesti() ? 'torobpay' : 'gateway';
    }

    // ─────────────────────────────────────────────
    // Stock checking
    // ─────────────────────────────────────────────

    private function getOutOfStockItems(\App\Models\Cart $cart): array
    {
        $items = [];

        foreach ($cart->items as $item) {
            if (!$item->product) {
                continue; // محصول حذف‌شده — convertToOrder هم نادیده می‌گیرد
            }

            $stock = $item->variant_id
                ? $item->variant?->stock
                : $item->product->stock;

            // variant_id ست است ولی رکورد variant وجود ندارد → ناموجود در نظر بگیر
            if ($stock === null || $stock < $item->quantity) {
                $items[] = $item->product->title
                    . ($item->variant ? ' (' . $item->variant->name . ')' : '')
                    . ' — موجودی: ' . english_to_persian_num(($stock ?? 0));
            }
        }

        return $items;
    }


    // ─────────────────────────────────────────────
    // Pay helpers
    // ─────────────────────────────────────────────
    private function assertSiteAllows(string $method, string $message): void
    {
        $forbidden = match ($method) {
            'gateway', 'card' => Site::isGhesti(),
            'torobpay' => Site::isMain(),
            default => false,
        };

        if ($forbidden) {
            abort(403, $message);
        }
    }

    private function normalizeInputs(): void
    {
        $this->description = str_replace(["\r\n", "\r", "\n"], ' ', $this->description);
        $this->postal_address = str_replace(["\r\n", "\r", "\n"], ' ', $this->postal_address);
    }

    private function createAddressFromInputs(): Address
    {
        $address = $this->user->addresses()->create([
            'recipient_name' => $this->recipient_name,
            'recipient_mobile' => $this->recipient_mobile,
            'province_id' => $this->province_id,
            'city_id' => $this->city_id,
            'postal_address' => $this->postal_address,
            'zipcode' => $this->zipcode,
        ]);

        if ($this->user->name === null) {
            $this->user->update(['name' => $this->recipient_name]);
        }

        return $address;
    }

    private function getUserCart()
    {
        return $this->user->cart()
            ->with('items.product', 'items.variant')
            ->first();
    }

    private function cancelPendingOrders(): void
    {
        Auth::user()->orders()
            ->where('status', 'pending')
            ->update(['status' => 'canceled']);
    }

    private function guardPaymentMethod(): void
    {
        $allowedMethods = Site::isGhesti()
            ? ['torobpay']
            : ['gateway', 'card'];

        if (!in_array($this->payment_method, $allowedMethods, true)) {
            abort(403, 'روش پرداخت انتخاب‌شده در این سایت مجاز نیست.');
        }
    }

    private function getOrderParams(): array
    {
        return [
            'province_id' => $this->selectedAddress->province->id,
            'city_id' => $this->selectedAddress->city->id,
            'recipient_name' => $this->selectedAddress->recipient_name,
            'recipient_mobile' => $this->selectedAddress->recipient_mobile,
            'postal_address' => $this->selectedAddress->postal_address,
            'zipcode' => $this->selectedAddress->zipcode,
            'description' => $this->description,
            'shipping_method' => $this->shipping_method,
            'shipping_price' => $this->shipping_price,
            'torob_clid' => request()->cookie('torob_clid') ?: null,
            'torob_shop_domain' => request()->cookie('torob_shop_domain') ?: null,
            'payment_type' => in_array($this->payment_method, ['torobpay', 'digipay', 'snappay'], true)
                ? Order::PAYMENT_TYPE_INSTALLMENT
                : Order::PAYMENT_TYPE_CASH,
        ];
    }

    // ─────────────────────────────────────────────
    // Payment branches
    // ─────────────────────────────────────────────

    private function payWithGateway($cart, array $orderParams)
    {
        $this->assertSiteAllows('gateway', 'پرداخت با رمز دوم در سایت قسطی غیرفعال است.');


        $order = $cart->convertToOrder($orderParams);
        $invoice = (new Invoice)->amount($order->amount);

        $payment = Payment::purchase($invoice, function ($driver, $transactionId) use ($order) {
            Transaction::query()->create([
                'order_id' => $order->id,
                'amount' => $order->amount,
                'status' => 'pending',
                'payment_gateway' => 'zibal',
                'authority' => (string)$transactionId,
            ]);
        });

        return redirect()->away($payment->pay()->getAction());
    }

    private function payWithCard($cart, array $orderParams)
    {
        $this->assertSiteAllows('card', 'پرداخت کارت به کارت فقط در سایت نقدی در دسترس است.');

        $order = $cart->convertToOrder($orderParams);

        Transaction::query()->create([
            'order_id' => $order->id,
            'amount' => $order->amount,
            'status' => 'pending',
            'payment_gateway' => 'card',
            'authority' => '5022291533610273',
        ]);

        return $this->redirect('/dashboard/order?open=' . $order->order_number, navigate: true);
    }

    private function payWithTorobpay($cart, array $orderParams)
    {
        $this->assertSiteAllows('torobpay', 'پرداخت اقساطی فقط در سایت قسطی در دسترس است.');


        if (!$this->torobpayEligible) {
            abort(403, 'پرداخت اقساطی ترب پی در حال حاضر در دسترس نیست.');
        }

        $order = $cart->convertToOrder($orderParams);

        $transaction = Transaction::query()->create([
            'order_id' => $order->id,
            'amount' => $order->amount,
            'status' => 'pending',
            'payment_gateway' => 'torobpay',
            'authority' => '',
        ]);

        try {
            $result = app(TorobpayService::class)->createPaymentToken($transaction, $orderParams);
            $transaction->update(['payment_token' => $result['paymentToken']]);

            return redirect()->away($result['paymentPageUrl']);
        } catch (\Exception $e) {
            $transaction->update(['status' => 'failed']);
            Log::error($e->getMessage());
            abort(403, 'خطا در اتصال به درگاه ترب‌پی. لطفاً مجدداً تلاش کنید.');
        }
    }
}
<?php

namespace App\Http\Controllers;

use Basalam\BasalamClient;
use Basalam\Auth\PersonalToken;
use Basalam\OrderProcessing\Models\OrderParcelFilter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BasalamWebhookController extends Controller
{
    private const MAPPING_TABLE = 'basalam_products';

    public function __invoke(Request $request)
    {
        // ۱. احراز هویت
        $expected = config('services.basalam.webhook_token');
        $received = $request->header('Authorization', '');
        if (!hash_equals((string) $expected, (string) $received)) {
            abort(403, 'Unauthorized');
        }

        // ۲. invoice_id
        $invoiceId = $request->input('invoice_id');
        if (!$invoiceId) {
            return response()->json(['status' => 'ok']);
        }
        $invoiceId = (string) $invoiceId;

        // ۳. Idempotency
        if (DB::table('transactions')->where('authority', $invoiceId)->exists()) {
            return response()->json(['status' => 'ok']);
        }

        // ۴. دریافت از باسلام
        $client = new BasalamClient(
            auth: new PersonalToken(
                token: config('services.basalam.access_token'),
                refreshToken: config('services.basalam.refresh_token')
            )
        );

        try {
            $parcels = $client->orderProcessing
                ->getVendorOrdersParcels(new OrderParcelFilter(
                    itemsOrderIds: $invoiceId,
                    perPage: 30
                ))
                ->toArray();
        } catch (\Throwable $e) {
            return response()->json(['status' => 'ok']);
        }

        $parcel = $parcels['data'][0] ?? null;
        if (!$parcel) {
            return response()->json(['status' => 'ok']);
        }

        // ۵. استخراج داده‌ها
        $customer  = $parcel['order']['customer'];
        $recipient = $customer['recipient'];
        $city      = $customer['city'];
        $province  = $city['parent'] ?? [];
        $mobile    = $recipient['mobile'];

        // ۶. قیمت‌ها (باسلام به ریال می‌فرسته، ما به تومان ذخیره می‌کنیم)
        $totalPrice = 0;
        foreach ($parcel['items'] as $item) {
            $totalPrice += intdiv((int) $item['price'], 10) * (int) $item['quantity'];
        }
        $shippingPrice = 0; // فعلاً صفر (اگه بعداً پر شد، این هم باید تقسیم بر ۱۰ بشه)
        $amount        = $totalPrice + $shippingPrice;

        // ۷. تطبیق استان/شهر با جدول‌های محلی (بر اساس نام)
        $localProvinceId = DB::table('provinces')
            ->where('name', $province['title'] ?? '')
            ->value('id');

        $localCityId = null;
        if ($localProvinceId) {
            $localCityId = DB::table('cities')
                ->where('name', $city['title'] ?? '')
                ->where('province_id', $localProvinceId)
                ->value('id');
        }
        $localProvinceId = $localProvinceId ?? 0;
        $localCityId     = $localCityId ?? 0;

        // ۸. ذخیره در دیتابیس
        DB::transaction(function () use (
            $parcel, $invoiceId, $recipient, $customer,
            $city, $province, $mobile,
            $totalPrice, $shippingPrice, $amount,
            $localProvinceId, $localCityId
        ) {
            // ---------- ۸.۱ کاربر (بر اساس موبایل) ----------
            $userId = DB::table('users')->where('mobile', $mobile)->value('id');

            if (!$userId) {
                $userId = DB::table('users')->insertGetId([
                    'name'       => $recipient['name'] ?: ($customer['user']['name'] ?? ''),
                    'mobile'     => $mobile,
                    'type'       => 'client',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            // ---------- ۸.۲ آدرس ----------
            $addressExists = DB::table('addresses')
                ->where('user_id', $userId)
                ->where('postal_address', $recipient['postal_address'])
                ->where('zipcode', $recipient['postal_code'])
                ->exists();

            if (!$addressExists) {
                DB::table('addresses')->insert([
                    'user_id'          => $userId,
                    'recipient_name'   => $recipient['name'],
                    'recipient_mobile' => $mobile,
                    'province_id'      => $localProvinceId,
                    'city_id'          => $localCityId,
                    'postal_address'   => $recipient['postal_address'],
                    'zipcode'          => $recipient['postal_code'],
                    'created_at'       => now(),
                    'updated_at'       => now(),
                ]);
            }

            // ---------- ۸.۳ شماره سفارش ----------
            do {
                $lastOrderNumber = DB::table('orders')->max('order_number');
                $newOrderNumber  = $lastOrderNumber
                    ? $lastOrderNumber + rand(1, 20)
                    : 2145180;
            } while (DB::table('orders')->where('order_number', $newOrderNumber)->exists());

            // ---------- ۸.۴ سفارش ----------
            $orderId = DB::table('orders')->insertGetId([
                'order_number'     => $newOrderNumber,
                'user_id'          => $userId,
                'status'           => 'pending',
                'payment_type'     => 'cash',
                'shipping_status'  => 'pending',
                'total_price'      => $totalPrice,
                'shipping_price'   => $shippingPrice,
                'shipping_method'  => 'post_cod',
                'amount'           => $amount,
                'recipient_name'   => $recipient['name'],
                'recipient_mobile' => $mobile,
                'postal_address'   => $recipient['postal_address'],
                'zipcode'          => $recipient['postal_code'],
                'province'         => $province['title'] ?? '',
                'city'             => $city['title'] ?? '',
                'created_at'       => now(),
                'updated_at'       => now(),
            ]);

            // ---------- ۸.۵ اقلام سفارش (با lookup از mapping) ----------
            $items = [];
            foreach ($parcel['items'] as $item) {
                $basalamProductId = $item['product']['id'];
                $basalamVariantId = $item['variation']['id'] ?? null;

                $mapping = DB::table(self::MAPPING_TABLE)
                    ->where('basalam_product_id', $basalamProductId)
                    ->when($basalamVariantId !== null, function ($q) use ($basalamVariantId) {
                        return $q->where('basalam_variant_id', $basalamVariantId);
                    })
                    ->first();

                if (!$mapping) {
                    throw new \RuntimeException(
                        "Basalam product {$basalamProductId} (variant " . ($basalamVariantId ?? 'null') .
                        ") not found in " . self::MAPPING_TABLE
                    );
                }

                $items[] = [
                    'order_id'       => $orderId,
                    'product_id'     => $mapping->product_id,
                    'variant_id'     => $mapping->product_variant_id,
                    'quantity'       => $item['quantity'],
                    'price_snapshot' => intdiv((int) $item['price'], 10), // ← ریال به تومان
                    'created_at'     => now(),
                    'updated_at'     => now(),
                ];
            }
            DB::table('order_items')->insert($items);

            // ---------- ۸.۶ تراکنش (در انتظار تایید) ----------
            DB::table('transactions')->insert([
                'order_id'        => $orderId,
                'status'          => 'pending',
                'amount'          => $amount,
                'payment_gateway' => 'basalam',
                'authority'       => $invoiceId,
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        });

        return response()->json(['status' => 'ok']);
    }
}
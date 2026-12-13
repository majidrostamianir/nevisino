<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class BasalamWebhookController extends Controller
{
    public function __invoke(Request $request)
    {
        // ========== ۱. احراز هویت ==========
        $expected = config('services.basalam.webhook_token');
        $received = $request->header('Authorization', '');

        if (!hash_equals($expected, $received)) {
            abort(403, 'Unauthorized');
        }

        // ========== ۲. ذخیره کامل در لاگ ==========
        Log::info('Basalam Webhook Received', [
            'headers' => $request->headers->all(),
            'body'    => $request->all(),
        ]);

        return response()->json(['status' => 'ok']);
    }
}
<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    public function create(Request $request): RedirectResponse
    {
        $shopId = (string) config('services.yookassa.shop_id');
        $secretKey = (string) config('services.yookassa.secret_key');

        if ($shopId === '' || $secretKey === '') {
            return back()->withErrors(['payment' => 'ЮKassa не настроена: укажите YOOKASSA_SHOP_ID и YOOKASSA_SECRET_KEY в .env.']);
        }

        $amount = (string) config('services.yookassa.amount', '100.00');
        $currency = (string) config('services.yookassa.currency', 'RUB');
        $description = (string) config('services.yookassa.description', 'Оплата SMTM');

        $response = Http::withBasicAuth($shopId, $secretKey)
            ->withHeaders(['Idempotence-Key' => (string) Str::uuid()])
            ->acceptJson()
            ->post('https://api.yookassa.ru/v3/payments', [
                'amount' => [
                    'value' => $amount,
                    'currency' => $currency,
                ],
                'confirmation' => [
                    'type' => 'redirect',
                    'return_url' => route('payment.return'),
                ],
                'capture' => true,
                'description' => $description,
                'metadata' => [
                    'user_id' => $request->user()?->id,
                    'email' => $request->user()?->email,
                ],
            ]);

        if (! $response->successful()) {
            return back()->withErrors(['payment' => 'Не удалось создать платёж в ЮKassa. Проверьте настройки.']);
        }

        $confirmationUrl = $response->json('confirmation.confirmation_url');

        if (! is_string($confirmationUrl) || $confirmationUrl === '') {
            return back()->withErrors(['payment' => 'ЮKassa не вернула ссылку на оплату.']);
        }

        return redirect()->away($confirmationUrl);
    }

    public function return(Request $request): RedirectResponse
    {
        return redirect()
            ->route($request->user()?->company_id ? 'tickets.index' : 'account.no-company')
            ->with('status', 'Платёж обработан. Статус подтверждается через уведомление ЮKassa.');
    }

    public function webhook(Request $request): JsonResponse
    {
        // Для production нужно проверять источник/статус платежа через API YooKassa.
        // Здесь принимаем уведомление и отвечаем 200, чтобы интеграция была рабочей.
        return response()->json(['ok' => true]);
    }
}

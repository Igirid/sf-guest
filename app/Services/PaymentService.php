<?php

namespace App\Services;

use App\Models\User;
use App\Models\Hotel;
use App\Models\Listing;
use App\Models\PaymentLog;
use Illuminate\Support\Str;
use App\Models\HotelBooking;
use App\Payment\PaymentInfo;
use App\Models\HotelPaymentLog;
use App\Payment\PaymentProviderEnum;
use App\Payment\PaymentProviderFactory;

class PaymentService
{
    public function createPayment(User $user, Listing $listing, int $numberOfNight, float $totalAmount, PaymentProviderEnum $providerName): array
    {
        $provider = PaymentProviderFactory::getProvider($providerName->value);

        $paymentInfo = new PaymentInfo([
            'userId' => $user->id,
            'userEmail' => $user->email,
            'userMobile'
            => $user->mobile,
            'userName' => $user->name,
            'productList' => [
                [
                    'name' => $listing->name,
                    'quantity' => $numberOfNight,
                    'price' => $listing->getPrice(),
                    'description' => "Payment for {$numberOfNight} night(s) stay at {$listing->name}"
                ]
            ]
        ]);

        $currency = 'NGN';

        $result = $provider->createPayment($paymentInfo, $totalAmount, $currency);

        $paymentLog = PaymentLog::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'listing_id' => $listing->id,
            'payment_provider' => $providerName->value,
            'payment_reference' => $result['reference'],
            'order_no' => $result['orderNo'],
            'amount' => $totalAmount,
            'currency' => $currency,
            'status' => 'pending',
        ]);

        return [
            'paymentProvider' => $providerName->value,
            ...$result,
            'paymentLog' => $paymentLog
        ];
    }
    public function createHotelPayment(User $user, HotelBooking $hotelBooking, int $numberOfNight, float $totalAmount, PaymentProviderEnum $providerName): array
    {
        $provider = PaymentProviderFactory::getProvider($providerName->value);

        $paymentInfo = new PaymentInfo([
            'userId' => $user->id,
            'userEmail' => $user->email,
            'userMobile'
            => $user->mobile,
            'userName' => $user->name,
            'productList' => [
                [
                    'name' => $hotelBooking->id,
                    'quantity' => $numberOfNight,
                    'price' => $hotelBooking->total_price,
                    'description' => "Payment for {$numberOfNight} night(s) stay at {$hotelBooking->hotel_id}"
                ]
            ]
        ]);

        $currency = 'NGN';

        $result = $provider->createPayment($paymentInfo, $totalAmount, $currency);

        $paymentLog = HotelPaymentLog::create([
            'id' => (string) Str::ulid(),
            'user_id' => $user->id,
            'hotel_id' => $hotelBooking->hotel_id,
            'payment_provider' => $providerName->value,
            'payment_reference' => $result['reference'],
            'order_no' => $result['orderNo'],
            'amount' => $totalAmount,
            'currency' => $currency,
            'status' => 'pending',
        ]);

        return [
            'paymentProvider' => $providerName->value,
            ...$result,
            'paymentLog' => $paymentLog
        ];
    }

    public function verifyPayment(string $reference): PaymentLog|HotelPaymentLog
    {
        $paymentLog = PaymentLog::firstWhere('payment_reference', $reference);
        if (!$paymentLog) {
            HotelPaymentLog::firstWhere('payment_reference', $reference);
        }
        $providerName = $paymentLog->payment_provider;

        $provider = PaymentProviderFactory::getProvider($providerName);

        $result = $provider->getPaymentInfo($reference, 'NG');

        $paymentLog->update([
            'status' => strtolower($result['status']),
        ]);

        return $paymentLog;
    }

    public function refund(PaymentLog $paymentLog, float $amount)
    {
        $provider = PaymentProviderFactory::getProvider($paymentLog->payment_provider);
        $provider->refundPayment(
            $amount,
            $paymentLog->currency,
            'NG',
            $paymentLog->payment_reference,
            $paymentLog->payment_reference
        );
    }

    public function handleWebhookRequest(array $data, PaymentProviderEnum $providerName): array
    {
        $provider = PaymentProviderFactory::getProvider($providerName->value);

        $result = $provider->verifyWebhookPayload($data);

        $paymentLog = PaymentLog::where('payment_reference', $result['reference'])
            ->where('payment_provider', $providerName->value)
            ->first();
        if (!$paymentLog) {
            $paymentLog = HotelPaymentLog::where('payment_reference', $result['reference'])
                ->where('payment_provider', $providerName->value)
                ->first();
        }

        $paymentLog->update([
            'status' => $result['status']
        ]);

        return $result;
    }
}

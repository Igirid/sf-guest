<?php

namespace App\Payment;

use App\Exceptions\CreatePaymentException;
use App\Exceptions\PaymentInfoException;
use Exception;
use Illuminate\Support\Facades\Http;
use Throwable;

class PaystackPaymentProvider implements PaymentProvider
{
    public function charge(array $data): array
    {
        return [];
    }

    public function createPayment(PaymentInfo $paymentInfo, float $amount, string $currency = 'NGN'): array
    {
        $payload = [
            'email' => $paymentInfo->getUserEmail(),
            'amount' => $amount * 100,
        ];

        $baseUrl = config('paystack.baseUrl');
        $secretKey = config('paystack.secretKey');
        $url = "{$baseUrl}/transaction/initialize";
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$secretKey}",
            'Cache-Control' => 'no-cache'
        ];

        try {
            $response = Http::withHeaders($headers)
                ->post($url, $payload);
            $response->throwUnlessStatus(200);
            $result = $response->json();
            
            if ($result['status'] === false) {
                throw new CreatePaymentException($result['message']);
            }

            return [
                'reference' => $result['data']['reference'],
                'orderNo' => $result['data']['access_code'],
                'authorizationUrl' => $result['data']['authorization_url']
            ];
        } catch (Throwable $e) {
            throw new CreatePaymentException($e->getMessage());
        }
    }

    public function getPaymentInfo(string $reference, string $country = 'NG'): array
    {
        $baseUrl = config('paystack.baseUrl');
        $secretKey = config('paystack.secretKey');
        $url = "{$baseUrl}/transaction/verify/{$reference}";
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$secretKey}",
        ];

        try {
            $response = Http::withHeaders($headers)
                ->get($url);
            $response->throwUnlessStatus(200);
            $result = $response->json();
            
            if ($result['status'] === false) {
                throw new PaymentInfoException($result['message']);
            }

            return [
                'status' => $result['data']['status'],
                'amount' => $result['data']['amount'] / 100,
                'currency' => $result['data']['currency'],
                'reference' => $result['data']['reference'],
            ];
        } catch (Throwable $e) {
            throw new PaymentInfoException($e->getMessage());
        }
    }

    public function verifyWebhookPayload(array $data): array
    {
        $requestIp = request()->ip();
        $opayIpConfig = config('paystack.ipWhitelist');
        $ipAddresses = explode(',', $opayIpConfig);
        if (!in_array($requestIp, $ipAddresses)) {
            throw new Exception("Invalid IP address");
        }
        $secretKey = config('paystack.secretKey');
        $hash = $data['hash'];
        $payload = $data['payload'];

        $signature = hash_hmac('sha512', $payload, $secretKey);

        if ($signature === $hash) {
            return $payload;
        }
        
        throw new Exception("Invalid payload signature");
    }

    public function refundPayment(
        float $amount,
        string $currency,
        string $country,
        string $reference,
        string $originalReference = '',
    ): array {
        $payload = [
            'transaction' => $reference,
            'amount' => $amount,
        ];

        $baseUrl = config('paystack.baseUrl');
        $secretKey = config('paystack.secretKey');
        $url = "{$baseUrl}/refund";
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$secretKey}",
            'Cache-Control' => 'no-cache'
        ];

        try {
            $response = Http::withHeaders($headers)
                ->post($url, $payload);
            $response->throwUnlessStatus(200);
            $result = $response->json();
            
            if ($result['status'] === false) {
                throw new CreatePaymentException($result['message']);
            }

            return $result['data'];
        } catch (Throwable $e) {
            throw new CreatePaymentException($e->getMessage());
        }
    }

}
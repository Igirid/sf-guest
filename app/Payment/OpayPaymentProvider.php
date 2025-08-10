<?php

namespace App\Payment;

use App\Exceptions\CreatePaymentException;
use App\Exceptions\PaymentInfoException;
use Exception;
use Illuminate\Support\Facades\Http;

class OpayPaymentProvider implements PaymentProvider
{

    public function charge(array $data): array
    {
        return [];
    }

    public function createPayment(PaymentInfo $paymentInfo, float $amount, string $currency = 'NGN'): array
    {
        $payload = [
            'country' => 'NG',
            'reference' => 'opay-'.uniqid(),
            'amount' => [
                'total' => $amount,
                'currency' => $currency
            ],
            'returnUrl' => config('opay.returnUrl'),
            'cancelUrl' => config('opay.cancelUrl'),
            'callbackUrl' => config('opay.callbackUrl'),
            'userInfo' => [
                'userId' => $paymentInfo->getUserId(),
                'userEmail' => $paymentInfo->getUserEmail(),
                'userMobile' => $paymentInfo->getUserMobile(),
                'userName' => $paymentInfo->getUserName(),
            ],
            'productList' => $paymentInfo->getProductList()
        ];

        $publicKey = config('opay.publicKey');
        $merchantId = config('opay.merchantId');
        $baseUrl = config('opay.baseUrl');
        $url = "{$baseUrl}/api/v1/international/cashier/create";
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$publicKey}",
            'MerchantId' => $merchantId
        ];

        try {
            $response = Http::withHeaders($headers)
                ->post($url, $payload);
            $response->throwUnlessStatus(200);

            $result = $response->json();
            
            if ($result['code'] !== '00000') {
                throw new CreatePaymentException($result['message']);
            }

            return [
                'reference' => $result['data']['reference'],
                'orderNo' => $result['data']['orderNo'],
                'authorizationUrl' => $result['data']['cashierUrl']
            ];
        } catch (\Exception $e) {
            throw new CreatePaymentException($e->getMessage());
        }
    }

    private function signPayload(array $payload): string
    {
        $secretKey = config('opay.secretKey');
        return hash_hmac('sha512', json_encode($payload), $secretKey);
    }

    public function getPaymentInfo(string $reference, string $country): array
    {
        $baseUrl = config('opay.baseUrl');
        $payload = [
            'reference' => $reference,
            'country' => $country
        ];
        $signature = $this->signPayload($payload);
        $url = "{$baseUrl}/api/v1/international/cashier/status";
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$signature}"
        ];

        try {
            $response = Http::withHeaders($headers)
                ->post($url, $payload);
            $response->throwUnlessStatus(200);

            $result = $response->json();
            
            if ($result['code'] !== '00000') {
                throw new PaymentInfoException($result['message']);
            }

            return [
                'status' => $result['data']['status'],
                'amount' => $result['data']['amount']['total'],
                'currency' => $result['data']['amount']['currency'],
                'reference' => $result['data']['reference'],
            ];
        } catch (\Exception $e) {
            throw new PaymentInfoException($e->getMessage());
        }
    }

    public function verifyWebhookPayload(array $data): array
    {
        $requestIp = request()->ip();
        $opayIpConfig = config('opay.ipWhitelist');
        $ipAddresses = explode(',', $opayIpConfig);
        if (!in_array($requestIp, $ipAddresses)) {
            throw new Exception("Invalid IP address");
        }

        $payload = $data['payload'];
        $hash = $data['sha512'];
        $signature = $this->signPayload($payload);

        if ($hash !== $signature) {
            throw new \Exception('Invalid signature');
        }
        return $payload;
    }

    public function refundPayment(
        float $amount,
        string $currency,
        string $country,
        string $reference,
        string $originalReference,
    ): array {
        $baseUrl = config('opay.baseUrl');
        $merchantId = config('opay.merchantId');
        $payload = [
            'amount' => [
                'total' => $amount,
                'currency' => $currency
            ],
            'callbackUrl' => config('opay.callbackUrl'),
            'country' => $country,
            'reference' => $reference,
            'originalReference' => $originalReference
        ];
        $signature = $this->signPayload($payload);
        $url = "{$baseUrl}/api/v1/international/payment/refund/create";
        $headers = [
            'Content-Type' => 'application/json',
            'Authorization' => "Bearer {$signature}",
            'MerchantId' => $merchantId
        ];

        try {
            $response = Http::withHeaders($headers)
                ->post($url, $payload);
            $response->throwUnlessStatus(200);

            $result = $response->json();
            
            if ($result['code'] !== '00000') {
                throw new Exception($result['message']);
            }

            return $result['data'];
        } catch (Exception $e) {
            throw new Exception($e->getMessage());
        }
    }
}
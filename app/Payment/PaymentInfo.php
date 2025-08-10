<?php

namespace App\Payment;

class PaymentInfo
{
    private string $userId;
    private string $userName;
    private string $userEmail = '';
    private string $userMobile = '';
    private array $productList = []; 

    public function __construct(array $data)
    {
        if (isset($data['userId'])) {
            $this->userId = $data['userId'];
        }
        if (isset($data['userName'])) {
            $this->userName = $data['userName'];
        }
        if (isset($data['userEmail'])) {
            $this->userEmail = $data['userEmail'];
        }
        if (isset($data['userMobile'])) {
            $this->userMobile = $data['userMobile'];
        }
        if (isset($data['productList'])) {
            $this->productList = $data['productList'];
        }
    }

    public function getUserId(): string
    {
        return $this->userId;
    }

    public function getUserName(): string
    {
        return $this->userName;
    }

    public function getUserEmail(): string
    {
        return $this->userEmail;
    }

    public function getUserMobile(): string
    {
        return $this->userMobile;
    }

    public function getProductList(): array
    {
        return $this->productList;
    }

}
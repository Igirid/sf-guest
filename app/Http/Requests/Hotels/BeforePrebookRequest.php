<?php

namespace App\Http\Requests\Hotels;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class BeforePrebookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'hash' => ['required', 'string'],
            'price_increase_percent' => ['sometimes', 'required', 'integer'],
            'hid' => ['required', 'numeric'],
            'hotel_id' => ['required', 'string'],
            'checkInDate' => ['required', 'date', Rule::date()->afterOrEqual(today()),],
            'checkOutDate' => ['required', 'date', 'after:checkInDate'],
            'total_price' => ['required', 'numeric'],
            'daily_price' => ['required', 'numeric'],
            // 'discount'
            // 'service_charge',
            // 'status',
            'total_guests' =>  ['required', 'numeric'],
            'book_hash' => ['required', 'string'],
            'pre_book_hash' => ['required', 'string'],

            // User information - optional if user is logged in
            'user' => ['array', Rule::requiredIf(fn() => !Auth::check())],
            'user.firstName' => [Rule::requiredIf(fn() => !Auth::check()), 'string'],
            'user.lastName' => [Rule::requiredIf(fn() => !Auth::check()), 'string'],
            'user.email' => [Rule::requiredIf(fn() => !Auth::check()), 'email'],
            'user.phone' => [Rule::requiredIf(fn() => !Auth::check()), 'string'],
        ];
    }
}

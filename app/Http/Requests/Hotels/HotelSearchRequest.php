<?php

namespace App\Http\Requests\Hotels;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class HotelSearchRequest extends FormRequest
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
            'checkInDate' => ['required', 'date', Rule::date()->afterOrEqual(today()),],
            'checkOutDate' => ['required', 'date', 'after:checkInDate'],
            'guests' => ['required', 'array'],
            'guests.*.adults' => ['required', 'integer'],
            'guests.*.children' => ['required'],

            'language' => ['nullable', 'string'],
            'residency' => ['required', 'string'],
            'ids' => ['required', 'array'],
            'hid' => ['required', 'array'],
            'currency' => ['required', 'string'],
        ];
    }
}

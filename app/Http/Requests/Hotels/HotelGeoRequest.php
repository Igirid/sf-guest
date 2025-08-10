<?php

namespace App\Http\Requests\Hotels;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class HotelGeoRequest extends FormRequest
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
            // 'guests.*.adults' => ['required', 'integer'],
            'guests.*.adults' => ['required', 'integer', 'min:1'],
            'guests.*.children' => ['nullable', 'array'],
            // 'guests.*.children.*' => ['sometimes', 'required', 'integer', 'min:1'],
            'language' => ['nullable', 'string'],
            'residency' => ['required', 'string'],
            'radius' => ['required', 'numeric'],
            'longitude' => ['required', 'numeric'],
            'latitude' => ['required', 'numeric'],
            // 'hid' => ['required', 'array'],
            // 'currency' => ['required', 'string'],
        ];
    }
}

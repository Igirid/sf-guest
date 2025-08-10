<?php

namespace App\Http\Requests\Hotels;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class HotelRegionRequest extends FormRequest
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
            'guests' => ['nullable', 'array'],
            'guests.*.adults' => ['nullable', 'integer'],
            'guests.*.children' => ['nullable'],

            'language' => ['nullable', 'string'],
            'residency' => ['required', 'string'],
            // 'radius' => ['required', 'numeric'],
            'region_id' => ['required', 'numeric'],
            // 'latitude' => ['required', 'numeric'],
            // 'hid' => ['required', 'array'],
            'currency' => ['required', 'string'],
        ];
    }
}

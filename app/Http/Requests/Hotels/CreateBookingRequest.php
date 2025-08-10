<?php

namespace App\Http\Requests\Hotels;

use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class CreateBookingRequest extends FormRequest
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

            'partner_order_id' => ['nullable', 'string'],
            'book_hash' => ['required', 'string'],
            // 'language' => ['nullable', 'string', 'in:en'],
            'user_ip' => ['nullable', 'string'],
        ];
    }
}

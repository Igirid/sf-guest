<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SearchPropertiesRequest extends FormRequest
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
            'search' => 'required|string|max:255',
            'propertyType' => 'string|max:255',
            'spaceType' => 'string|max:255',
            'rating' => 'integer|min:0|max:5',
            'minPrice' => 'numeric|min:0',
            'maxPrice' => 'numeric|min:0',
            'city' => 'string|max:255',
            'state' => 'string|max:255',
            'country' => 'string|max:255',
            'facilities' => 'array',
            'facilities.*' => 'string|max:255',
            'page' => 'integer|min:1',
            'size' => [
                'integer',
                'min:1',
                Rule::in([10, 20, 50, 100]),
            ],
            'orderBy' => [
                'string',
                Rule::in(['price', 'rating']),
            ],
            'sortOrder' => [
                'string',
                Rule::in(['asc', 'desc']),
            ],
        ];
    }
}
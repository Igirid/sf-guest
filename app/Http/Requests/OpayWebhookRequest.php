<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class OpayWebhookRequest extends FormRequest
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
            'payload' => ['required', 'array'],
            'payload.amount' => ['required', 'numeric'],
            'payload.channel' => ['required', 'string'],
            'payload.country' => ['required', 'string'],
            'payload.currency' => ['required', 'string'],
            'payload.displayedFailure' => ['nullable', 'string'],
            'payload.fee' => ['required', 'numeric'],
            'payload.feeCurrency' => ['required', 'string'],
            'payload.instrumentType' => ['required', 'string'],
            'payload.reference' => ['required', 'string'],
            'payload.refunded' => ['nullable', 'boolean'],
            'payload.status' => ['required', 'string'],
            'payload.timestamp' => ['required', 'date'],
            'payload.transactionId' => ['required', 'string'],
            'payload.updated_at' => ['required', 'date'],
            'sha512' => ['required', 'string'],
            'type' => ['required', 'string'],
        ];
    }
}

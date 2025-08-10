<?php

namespace App\Http\Requests\Hotels;

use Illuminate\Foundation\Http\FormRequest;

class StartBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // Required fields
            'language'                  => ['required', 'string'],
            'partner.partner_order_id' => ['required', 'string'],
            'payment_type.type'        => ['required', 'string'],
            'payment_type.amount'      => ['required', 'numeric'],
            'payment_type.currency_code' => ['required', 'string'],
            'upsell_data'              => ['nullable', 'array'],
            'rooms'                    => ['required', 'array'],
            'rooms.*.guests'           => ['required', 'array'],
            'user.email'               => ['required', 'email'],
            'user.phone'               => ['required', 'string'],

            // Optional or nested fields
            'arrival_datetime'         => ['sometimes', 'required', 'date'],
            'partner.comment'          => ['nullable', 'string'],
            'partner.amount_sell_b2b2c' => ['nullable', 'string'],

            'payment_type.init_uuid'   => ['nullable', 'string'],
            'payment_type.pay_uuid'    => ['nullable', 'string'],

            'upsell_data.attributes'   => ['nullable', 'string'],
            'upsell_data.name'         => ['nullable', 'string'],
            'upsell_data.rule_id'      => ['nullable', 'integer'],
            'upsell_data.uid'          => ['nullable', 'string'],

            'return_path'              => ['nullable', 'url'],

            // guests inside rooms
            'rooms.*.guests.*.first_name' => ['nullable', 'string'],
            'rooms.*.guests.*.last_name'  => ['nullable', 'string'],
            'rooms.*.guests.*.is_child'   => ['nullable', 'boolean'],
            'rooms.*.guests.*.age'        => ['nullable', 'integer'],
            'rooms.*.guests.*.gender'     => ['nullable', 'string'],

            // user meta
            'user.comment'             => ['nullable', 'string'],

            // supplier_data can be required or optional depending on business rules
            'supplier_data'            => ['sometimes', 'array'],
        ];
    }
}

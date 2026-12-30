<?php

namespace App\Http\Requests\Admin;

use App\Enums\ShippingZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Wilayah yang tarif dan estimasinya sama-sama kosong berarti tidak dilayani.
     */
    protected function prepareForValidation(): void
    {
        $rates = $this->input('rates');

        if (is_array($rates)) {
            $this->merge(['rates' => array_filter($rates, fn (mixed $rate) => ! is_array($rate) || filled($rate['cost'] ?? null) || filled($rate['estimate'] ?? null))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('couriers')->ignore($this->route('courier'))],
            'service' => ['required', 'string', 'max:50'],
            'rates' => ['required', 'array:'.implode(',', array_column(ShippingZone::cases(), 'value'))],
            'rates.*' => ['array:cost,estimate'],
            'rates.*.cost' => ['required', 'integer', 'min:0', 'max:1000000'],
            'rates.*.estimate' => ['required', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return ['rates.required' => 'Isi tarif dan estimasi untuk minimal satu wilayah.'];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return ['rates.*.cost' => 'tarif', 'rates.*.estimate' => 'estimasi'];
    }
}

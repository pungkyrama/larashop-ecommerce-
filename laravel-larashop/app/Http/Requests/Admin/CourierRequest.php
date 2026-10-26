<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CourierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'code' => ['required', 'alpha_dash', 'max:50', Rule::unique('couriers')->ignore($this->route('courier'))],
            'service' => ['required', 'string', 'max:50'],
            'cost' => ['required', 'integer', 'min:0'],
            'estimate' => ['required', 'string', 'max:50'],
            'is_active' => ['boolean'],
        ];
    }
}

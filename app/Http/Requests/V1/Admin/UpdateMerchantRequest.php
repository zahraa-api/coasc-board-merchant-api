<?php

namespace App\Http\Requests\V1\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateMerchantRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone_prefix' => ['sometimes', 'required', 'string', 'max:10'],
            'phone' => [
                'sometimes',
                'required',
                'string',
                Rule::unique('merchants', 'phone')->ignore($this->route('merchant')),
            ],
            'email' => [
                'nullable',
                'email',
                Rule::unique('merchants', 'email')->ignore($this->route('merchant')),
            ],
            'province_id' => ['nullable', 'exists:provinces,id'],
            'district_id' => [
                'nullable',
                Rule::exists('districts', 'id')->where(function ($query) {
                    return $query->where('province_id', $this->province_id);
                }),
            ],
            'address_details' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}

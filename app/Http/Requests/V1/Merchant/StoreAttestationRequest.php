<?php

namespace App\Http\Requests\V1\Merchant;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreAttestationRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'company_id' => 'required|integer|exists:companies,id', // مطلوب، رقم، وموجود بجدول الشركات
            'status_id' => 'required|integer|exists:statuses,id',
            'country_id' => 'required|integer',
            'currency_id' => 'required|integer',
            'certificate_no' => 'required|string|max:255',
            'certificate_of_origin_file' => 'required|file|mimes:pdf,jpg,png|max:5120', // مطلوب، نوعه ملف، وحجمه ما يعبر 5 ميكا
            'invoice_file' => 'required|file|mimes:pdf,jpg,png|max:5120',
        ];
    }
}

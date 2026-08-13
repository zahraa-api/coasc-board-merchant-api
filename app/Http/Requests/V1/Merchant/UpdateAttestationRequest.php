<?php

namespace App\Http\Requests\V1\Merchant;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateAttestationRequest extends FormRequest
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
            'certificate_no' => 'sometimes|required|string|max:255',
            'invoice_amount' => 'sometimes|required|numeric',
            // الملفات هنا سويناها nullable لأن التاجر ممكن يعدل بس الرقم وما يرفع ملف جديد
            'certificate_of_origin_file' => 'nullable|file|mimes:pdf,jpg,png|max:5120',
            'invoice_file' => 'nullable|file|mimes:pdf,jpg,png|max:5120',
        ];
        
    }
}

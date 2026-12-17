<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyReceiptRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** Accept receipts pasted with spaces or in uppercase. */
    protected function prepareForValidation(): void
    {
        $this->merge(['receipt' => strtolower(preg_replace('/[^A-Fa-f0-9]/', '', (string) $this->input('receipt')))]);
    }

    public function rules(): array
    {
        return ['receipt' => ['required', 'string', 'size:64', 'regex:/^[a-f0-9]{64}$/']];
    }

    public function messages(): array
    {
        return [
            'receipt.required' => 'Enter the code from your saved receipt.',
            'receipt.size' => 'Copy all 64 characters from your receipt and try again.',
            'receipt.regex' => 'Use the numbers 0–9 and letters a–f from your receipt.',
        ];
    }
}

<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Enterprise Donation Request Validation
 */
class DonationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'blood_group' => ['required', 'string', 'in:A+,A-,B+,B-,AB+,AB-,O+,O-'],
            'date_collected' => ['required', 'date'],
            'quantity' => ['nullable', 'numeric', 'gt:0'],
            'hospital_id' => ['nullable', 'integer', 'exists:hospitals,id'],
            'blood_bank_id' => ['nullable', 'integer', 'exists:blood_banks,id'],
        ];
    }
}

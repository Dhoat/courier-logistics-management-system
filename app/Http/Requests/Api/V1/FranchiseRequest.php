<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use App\Rules\ReCaptcha;

class FranchiseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'applicant_name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:20',
            'city' => 'required|string|max:100',
            'state' => 'required|string|max:100',
            'investment_budget' => 'nullable|numeric',
            'additional_info' => 'nullable|string',
            'recaptcha_token' => [env('RECAPTCHA_SECRET_KEY') ? 'required' : 'nullable', new ReCaptcha],
        ];
    }
}

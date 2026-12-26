<?php

namespace App\Http\Requests\Auth;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Buyer and seller registration share fields; sellers additionally require a pincode. */
class RegisterRequest extends FormRequest
{
    public const MOBILE_REGEX = '/^[6-9]\d{9}$/';

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'mobile' => preg_replace('/\D+/', '', (string) $this->input('mobile')),
            'email' => strtolower(trim((string) $this->input('email'))),
            'name' => trim((string) $this->input('name')),
        ]);
    }

    public function rules(): array
    {
        $isSeller = $this->routeIs('*seller*') || $this->input('account_type') === 'seller';

        return [
            'name' => ['required', 'string', 'min:3', 'max:150'],
            'mobile' => ['required', 'regex:'.self::MOBILE_REGEX, Rule::unique('users', 'mobile')],
            'email' => ['required', 'email:rfc', 'max:191', Rule::unique('users', 'email')],
            'password' => ['required', 'confirmed', Password::defaults()],
            'address' => ['nullable', 'string', 'max:500'],
            'city' => ['required', 'string', 'max:100'],
            'state_id' => ['required', Rule::exists('locations', 'id')->where('type', Location::STATE)],
            'pincode' => [$isSeller ? 'required' : 'nullable', 'digits:6'],
            'otp_token' => ['required', 'string', 'size:64'],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'mobile.regex' => 'Enter a valid 10-digit Indian mobile number.',
            'mobile.unique' => 'This mobile number is already registered.',
            'email.unique' => 'This email is already registered.',
            'otp_token.required' => 'Please verify your OTP before registering.',
            'otp_token.size' => 'Please verify your OTP before registering.',
            'terms.accepted' => 'You must accept the terms and conditions.',
            'state_id.required' => 'Please select a state.',
        ];
    }
}

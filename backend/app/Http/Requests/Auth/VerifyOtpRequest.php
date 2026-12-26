<?php

namespace App\Http\Requests\Auth;

use App\Enums\OtpPurpose;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VerifyOtpRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:191'],
            'purpose' => ['required', Rule::in([OtpPurpose::REGISTRATION->value, OtpPurpose::PASSWORD_RESET->value])],
            'otp' => ['required', 'digits:'.config('realestate.otp.length')],
        ];
    }
}

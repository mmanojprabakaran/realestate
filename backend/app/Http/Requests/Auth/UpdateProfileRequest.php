<?php

namespace App\Http\Requests\Auth;

use App\Models\Location;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Name and address details only; mobile/email changes need re-verification and go through support. */
class UpdateProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $user = $this->user();
        $rules = ['name' => ['required', 'string', 'min:3', 'max:150']];

        if ($user->isBuyer() || $user->isSeller()) {
            $rules += [
                'address' => ['nullable', 'string', 'max:500'],
                'city' => ['required', 'string', 'max:100'],
                'state_id' => ['required', Rule::exists('locations', 'id')->where('type', Location::STATE)],
                'pincode' => [$user->isSeller() ? 'required' : 'nullable', 'digits:6'],
            ];
        }

        if ($user->isStaff()) {
            $rules['address'] = ['nullable', 'string', 'max:500'];
        }

        return $rules;
    }
}

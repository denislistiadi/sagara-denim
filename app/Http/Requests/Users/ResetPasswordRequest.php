<?php

namespace App\Http\Requests\Users;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use App\Rules\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ResetPasswordRequest extends FormRequest
{
    use RejectsUnknownFields;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'new_password' => [
                'required',
                'string',
                'max:'.PasswordPolicy::MAX_LENGTH,
                new PasswordPolicy,
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->rejectUnknownFields($validator, ['new_password']);
            },
        ];
    }
}

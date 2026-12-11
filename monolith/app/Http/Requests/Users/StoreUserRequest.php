<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Http\Requests\Concerns\RejectsUnknownFields;
use App\Rules\PasswordPolicy;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreUserRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const ALLOWED_FIELDS = ['email', 'name', 'role', 'password', 'is_active'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $changes = [];

        if (is_string($this->input('email'))) {
            $changes['email'] = Str::lower(trim($this->input('email')));
        }

        if (is_string($this->input('name'))) {
            $changes['name'] = trim($this->input('name'));
        }

        if ($changes !== []) {
            $this->merge($changes);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'name' => ['required', 'string', 'max:120'],
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            'password' => ['required', 'string', 'max:'.PasswordPolicy::MAX_LENGTH, new PasswordPolicy],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->rejectUnknownFields($validator, self::ALLOWED_FIELDS);
            },
        ];
    }
}

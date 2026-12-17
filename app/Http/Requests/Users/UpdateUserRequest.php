<?php

namespace App\Http\Requests\Users;

use App\Enums\UserRole;
use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const EDITABLE_FIELDS = ['email', 'name', 'role', 'is_active'];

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
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255'],
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'role' => ['sometimes', 'required', Rule::enum(UserRole::class)],
            'is_active' => ['sometimes', 'required', 'boolean'],
        ];
    }

    /**
     * Pastikan payload perubahan tidak kosong.
     *
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $this->rejectUnknownFields($validator, self::EDITABLE_FIELDS);

                $hasChange = collect(self::EDITABLE_FIELDS)
                    ->contains(fn (string $field): bool => array_key_exists($field, $this->all()));

                if (! $hasChange) {
                    $validator->errors()->add('name', 'Minimal satu field harus diisi.');
                }
            },
        ];
    }
}

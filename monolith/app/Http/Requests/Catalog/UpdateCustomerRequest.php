<?php

namespace App\Http\Requests\Catalog;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateCustomerRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const EDITABLE_FIELDS = ['code', 'name', 'phone', 'email', 'address', 'is_active'];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge($this->normalizedInput());
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'code' => ['sometimes', 'required', 'string', 'max:32'],
            'name' => ['sometimes', 'required', 'string', 'max:160'],
            'phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'string', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:500'],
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
                $this->rejectUnknownFields($validator, self::EDITABLE_FIELDS);

                $hasChange = collect(self::EDITABLE_FIELDS)
                    ->contains(fn (string $field): bool => array_key_exists($field, $this->all()));

                if (! $hasChange) {
                    $validator->errors()->add('name', 'Minimal satu field harus diisi.');
                }
            },
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function normalizedInput(): array
    {
        $changes = [];

        if (is_string($this->input('code'))) {
            $changes['code'] = Str::upper(trim($this->input('code')));
        }

        if (is_string($this->input('name'))) {
            $changes['name'] = trim($this->input('name'));
        }

        foreach (['phone', 'email', 'address'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $changes[$field] = $value === '' ? null : $value;
            }
        }

        return $changes;
    }
}

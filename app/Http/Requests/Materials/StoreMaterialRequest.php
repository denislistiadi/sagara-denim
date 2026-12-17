<?php

namespace App\Http\Requests\Materials;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class StoreMaterialRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const ALLOWED_FIELDS = [
        'sku',
        'name',
        'category',
        'unit',
        'minimum_stock',
        'initial_stock',
        'is_active',
    ];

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
            'sku' => ['required', 'string', 'max:32'],
            'name' => ['required', 'string', 'max:160'],
            'category' => ['required', 'string', 'max:80'],
            'unit' => ['required', 'string', 'max:16'],
            'minimum_stock' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'decimal:0,2',
            ],
            'initial_stock' => [
                'sometimes',
                'required',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'decimal:0,2',
            ],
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

    /**
     * @return array<string, mixed>
     */
    private function normalizedInput(): array
    {
        $changes = [];

        if (is_string($this->input('sku'))) {
            $changes['sku'] = Str::upper(trim($this->input('sku')));
        }

        foreach (['name', 'category', 'unit'] as $field) {
            if (is_string($this->input($field))) {
                $changes[$field] = trim($this->input($field));
            }
        }

        foreach (['minimum_stock', 'initial_stock'] as $field) {
            if (is_string($this->input($field))) {
                $changes[$field] = str_replace(',', '.', trim($this->input($field)));
            }
        }

        return $changes;
    }
}

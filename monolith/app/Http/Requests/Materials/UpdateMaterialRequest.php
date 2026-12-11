<?php

namespace App\Http\Requests\Materials;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Validator;

class UpdateMaterialRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const EDITABLE_FIELDS = [
        'sku',
        'name',
        'category',
        'unit',
        'minimum_stock',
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
            'sku' => ['sometimes', 'nullable', 'string', 'min:1', 'max:32'],
            'name' => ['sometimes', 'nullable', 'string', 'min:1', 'max:160'],
            'category' => ['sometimes', 'nullable', 'string', 'min:1', 'max:80'],
            'unit' => ['sometimes', 'nullable', 'string', 'min:1', 'max:16'],
            'minimum_stock' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'decimal:0,2',
            ],
            'is_active' => ['sometimes', 'nullable', 'boolean'],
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

                $present = array_values(array_intersect(
                    self::EDITABLE_FIELDS,
                    array_keys($this->all()),
                ));

                if ($present === []) {
                    $validator->errors()->add(
                        'name',
                        'Minimal satu field harus diisi.',
                    );
                }

                foreach ($present as $field) {
                    if ($this->input($field) === null) {
                        $validator->errors()->add(
                            $field,
                            'Field yang diubah tidak boleh bernilai null.',
                        );
                    }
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

        if (is_string($this->input('sku'))) {
            $changes['sku'] = Str::upper(trim($this->input('sku')));
        }

        foreach (['name', 'category', 'unit'] as $field) {
            if (is_string($this->input($field))) {
                $changes[$field] = trim($this->input($field));
            }
        }

        if (is_string($this->input('minimum_stock'))) {
            $changes['minimum_stock'] = str_replace(
                ',',
                '.',
                trim($this->input('minimum_stock')),
            );
        }

        return $changes;
    }
}

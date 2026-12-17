<?php

namespace App\Http\Requests\Orders;

use App\Enums\Priority;
use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateProductionOrderRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const EDITABLE_FIELDS = [
        'customer_id',
        'pic_id',
        'priority',
        'deadline',
        'notes',
        'items',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $changes = [];

        foreach (['customer_id', 'pic_id'] as $field) {
            $value = $this->input($field);

            if (is_string($value) && trim($value) !== '') {
                $changes[$field] = Str::lower(trim($value));
            }
        }

        $items = $this->input('items');

        if (is_array($items)) {
            $changes['items'] = array_map(function (mixed $item): mixed {
                if (! is_array($item)) {
                    return $item;
                }

                if (isset($item['product_id']) && is_string($item['product_id'])) {
                    $item['product_id'] = Str::lower(trim($item['product_id']));
                }

                return $item;
            }, $items);
        }

        if (is_string($this->input('notes'))) {
            $notes = trim($this->input('notes'));
            $changes['notes'] = $notes === '' ? null : $notes;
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
            'customer_id' => ['sometimes', 'nullable', 'uuid'],
            'pic_id' => ['sometimes', 'nullable', 'uuid'],
            'priority' => ['sometimes', 'nullable', Rule::enum(Priority::class)],
            'deadline' => ['sometimes', 'nullable', 'date'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'items' => ['sometimes', 'nullable', 'array', 'min:1', 'max:50'],
            'items.*' => ['required', 'array'],
            'items.*.product_id' => ['required', 'uuid'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'items.*.notes' => ['sometimes', 'nullable', 'string', 'max:500'],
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
                        'order',
                        'Tidak ada perubahan yang dikirim.',
                    );
                }
            },
        ];
    }
}

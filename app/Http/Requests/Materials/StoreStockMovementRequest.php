<?php

namespace App\Http\Requests\Materials;

use App\Enums\StockMovementType;
use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreStockMovementRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const ALLOWED_FIELDS = [
        'movement_type',
        'quantity',
        'target_stock',
        'note',
        'production_order_id',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $changes = [];

        foreach (['quantity', 'target_stock'] as $field) {
            if (is_string($this->input($field))) {
                $changes[$field] = str_replace(',', '.', trim($this->input($field)));
            }
        }

        if (is_string($this->input('note'))) {
            $note = trim($this->input('note'));
            $changes['note'] = $note === '' ? null : $note;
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
            'movement_type' => ['required', Rule::enum(StockMovementType::class)],
            'quantity' => [
                'sometimes',
                'nullable',
                'numeric',
                'max:9999999999.99',
                'decimal:0,2',
            ],
            'target_stock' => [
                'sometimes',
                'nullable',
                'numeric',
                'min:0',
                'max:9999999999.99',
                'decimal:0,2',
            ],
            'note' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'production_order_id' => ['sometimes', 'nullable', 'uuid'],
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

                $movementType = $this->input('movement_type');
                $type = is_string($movementType)
                    ? StockMovementType::tryFrom($movementType)
                    : null;

                if ($type === null) {
                    return;
                }

                $quantity = $this->input('quantity');
                $targetStock = $this->input('target_stock');
                $productionOrderId = $this->input('production_order_id');

                if (in_array($type, [StockMovementType::Masuk, StockMovementType::Keluar], true)) {
                    if ($quantity === null || $quantity === '') {
                        $validator->errors()->add(
                            'quantity',
                            'Jumlah wajib diisi untuk mutasi masuk atau keluar.',
                        );
                    } elseif (
                        ! $validator->errors()->has('quantity')
                        && is_numeric($quantity)
                        && (float) $quantity <= 0
                    ) {
                        $validator->errors()->add(
                            'quantity',
                            'Jumlah harus lebih dari nol.',
                        );
                    }

                    if ($targetStock !== null) {
                        $validator->errors()->add(
                            'target_stock',
                            'Target stok hanya untuk penyesuaian.',
                        );
                    }

                    if (
                        $type === StockMovementType::Masuk
                        && $productionOrderId !== null
                    ) {
                        $validator->errors()->add(
                            'production_order_id',
                            'Perintah produksi hanya dapat dikaitkan dengan stok keluar.',
                        );
                    }

                    return;
                }

                $note = $this->input('note');

                if (! is_string($note) || mb_strlen($note) < 3) {
                    $validator->errors()->add(
                        'note',
                        'Alasan penyesuaian wajib diisi minimal 3 karakter.',
                    );
                }

                if ($targetStock === null) {
                    $validator->errors()->add(
                        'target_stock',
                        'Target stok wajib diisi untuk penyesuaian.',
                    );
                }

                if ($quantity !== null) {
                    $validator->errors()->add(
                        'quantity',
                        'Jumlah tidak digunakan untuk penyesuaian.',
                    );
                }

                if ($productionOrderId !== null) {
                    $validator->errors()->add(
                        'production_order_id',
                        'Perintah produksi hanya dapat dikaitkan dengan stok keluar.',
                    );
                }
            },
        ];
    }
}

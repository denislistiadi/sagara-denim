<?php

namespace App\Http\Requests\Orders;

use App\Http\Requests\Concerns\RejectsUnknownFields;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class StoreProductionLogRequest extends FormRequest
{
    use RejectsUnknownFields;

    private const ALLOWED_FIELDS = [
        'log_date',
        'output_qty',
        'reject_qty',
        'scrap_qty',
        'notes',
    ];

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('notes'))) {
            $notes = trim($this->input('notes'));

            $this->merge(['notes' => $notes === '' ? null : $notes]);
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'log_date' => ['sometimes', 'nullable', 'date'],
            'output_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reject_qty' => ['required', 'integer', 'min:0', 'max:1000000'],
            'scrap_qty' => ['sometimes', 'integer', 'min:0', 'max:1000000'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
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

                if (
                    $validator->errors()->has('output_qty')
                    || $validator->errors()->has('reject_qty')
                    || $validator->errors()->has('scrap_qty')
                ) {
                    return;
                }

                $output = (int) $this->input('output_qty', 0);
                $reject = (int) $this->input('reject_qty', 0);
                $scrap = (int) $this->input('scrap_qty', 0);

                if ($output + $reject + $scrap <= 0) {
                    $validator->errors()->add(
                        'output_qty',
                        'Output, reject, dan scrap tidak boleh sama-sama nol.',
                    );
                }
            },
        ];
    }
}

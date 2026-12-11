<?php

namespace App\Http\Requests\Concerns;

use Illuminate\Validation\Validator;

/**
 * Tolak field yang tidak dikenal agar payload tetap ketat seperti backend.
 */
trait RejectsUnknownFields
{
    /**
     * @param  array<int, string>  $allowed
     */
    protected function rejectUnknownFields(Validator $validator, array $allowed): void
    {
        $unknown = array_diff(array_keys($this->all()), $allowed);

        foreach ($unknown as $field) {
            $validator->errors()->add((string) $field, 'Field tidak dikenal.');
        }
    }
}

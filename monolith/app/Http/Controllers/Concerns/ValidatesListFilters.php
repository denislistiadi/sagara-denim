<?php

namespace App\Http\Controllers\Concerns;

use App\Enums\ActiveFilter;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Validasi filter daftar yang dipakai halaman data master.
 */
trait ValidatesListFilters
{
    /**
     * @return array{active: ActiveFilter, search: string|null, page: int, page_size: int}
     */
    protected function listFilters(Request $request): array
    {
        $validated = $request->validate([
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_size' => ['sometimes', 'integer', 'min:1', 'max:100'],
            'search' => ['sometimes', 'nullable', 'string', 'max:160'],
            'active' => ['sometimes', 'nullable', Rule::enum(ActiveFilter::class)],
        ]);

        $active = $validated['active'] ?? null;

        return [
            'active' => $active === null || $active === ''
                ? ActiveFilter::Aktif
                : ActiveFilter::from((string) $active),
            'search' => $validated['search'] ?? null,
            'page' => (int) ($validated['page'] ?? 1),
            'page_size' => (int) ($validated['page_size'] ?? 10),
        ];
    }
}

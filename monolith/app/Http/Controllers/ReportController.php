<?php

namespace App\Http\Controllers;

use App\Services\ReportService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(
        Request $request,
        ReportService $service,
    ): InertiaResponse|JsonResponse {
        $filters = $this->validateFilters($request);

        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        $report = $service->build(
            Carbon::parse($filters['start_date'], 'Asia/Jakarta'),
            Carbon::parse($filters['end_date'], 'Asia/Jakarta'),
            $filters['stage'],
            $filters['order_id'],
            $filters['page'],
            $filters['page_size'],
        );

        if ($request->expectsJson() && ! $request->header('X-Inertia')) {
            return response()->json($report, options: JSON_PRESERVE_ZERO_FRACTION);
        }

        return Inertia::render('Reports/Index', [
            'report' => $report,
            'filters' => [
                ...$report['filters'],
                'order_code' => $this->orderCode($request),
                'page' => $filters['page'],
                'page_size' => $filters['page_size'],
            ],
        ]);
    }

    public function export(
        Request $request,
        ReportService $service,
    ): StreamedResponse|JsonResponse {
        $filters = $this->validateFilters($request);

        if ($filters instanceof JsonResponse) {
            return $filters;
        }

        $startDate = Carbon::parse($filters['start_date'], 'Asia/Jakarta');
        $endDate = Carbon::parse($filters['end_date'], 'Asia/Jakarta');
        $filename = $service->csvFilename($startDate, $endDate, $filters['stage']);

        $response = response()->streamDownload(
            function () use ($service, $startDate, $endDate, $filters): void {
                $output = fopen('php://output', 'wb');

                if ($output === false) {
                    return;
                }

                $service->writeCsv(
                    $output,
                    $startDate,
                    $endDate,
                    $filters['stage'],
                    $filters['order_id'],
                );

                fclose($output);
            },
            $filename,
            [
                'Content-Type' => 'text/csv; charset=utf-8',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
            ],
        );

        // Samakan format header dengan backend: nama file selalu di dalam
        // tanda kutip agar klien dan pengujian membaca nama yang sama.
        $response->headers->set(
            'Content-Disposition',
            'attachment; filename="'.$filename.'"',
        );

        return $response;
    }

    /**
     * @return array{start_date: string, end_date: string, stage: ?string, order_id: ?string, page: int, page_size: int}|JsonResponse
     */
    private function validateFilters(Request $request): array|JsonResponse
    {
        $today = Carbon::today('Asia/Jakarta');
        $data = $request->query();

        if (! isset($data['start_date']) || $data['start_date'] === '') {
            $data['start_date'] = $today->copy()->subDays(6)->toDateString();
        }

        if (! isset($data['end_date']) || $data['end_date'] === '') {
            $data['end_date'] = $today->toDateString();
        }

        $validator = Validator::make($data, [
            'start_date' => ['required', 'date_format:Y-m-d'],
            'end_date' => ['required', 'date_format:Y-m-d'],
            'stage' => ['sometimes', 'nullable', Rule::in(['cutting', 'jahit', 'finishing', 'qc'])],
            'order_id' => ['sometimes', 'nullable', 'uuid'],
            'page' => ['sometimes', 'integer', 'min:1'],
            'page_size' => ['sometimes', 'integer', 'min:1', 'max:'.ReportService::MAX_PAGE_SIZE],
        ]);

        $validator->after(function ($validator) use ($data): void {
            $start = (string) ($data['start_date'] ?? '');
            $end = (string) ($data['end_date'] ?? '');

            if ($start !== '' && $end !== '' && $start > $end) {
                $validator->errors()->add(
                    'end_date',
                    'Tanggal awal tidak boleh melebihi tanggal akhir.',
                );
            }
        });

        if ($validator->fails()) {
            if ($request->expectsJson() && ! $request->header('X-Inertia')) {
                return response()->json([
                    'detail' => $validator->errors()->first(),
                    'errors' => $validator->errors(),
                ], 422);
            }

            throw new ValidationException($validator);
        }

        $validated = $validator->validated();

        return [
            'start_date' => (string) $validated['start_date'],
            'end_date' => (string) $validated['end_date'],
            'stage' => $this->nullableString($validated['stage'] ?? null),
            'order_id' => $this->nullableString($validated['order_id'] ?? null),
            'page' => (int) ($validated['page'] ?? 1),
            'page_size' => (int) ($validated['page_size'] ?? ReportService::DEFAULT_PAGE_SIZE),
        ];
    }

    private function nullableString(mixed $value): ?string
    {
        return $value === null || $value === '' ? null : (string) $value;
    }

    private function orderCode(Request $request): ?string
    {
        $value = $request->query('order_code');

        return is_string($value) && $value !== '' ? $value : null;
    }
}

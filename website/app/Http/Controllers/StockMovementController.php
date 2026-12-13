<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class StockMovementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters);

        $kpiRow = (clone $query)
            ->toBase()
            ->selectRaw('COUNT(*) as total_movements')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity_delta > 0 THEN quantity_delta ELSE 0 END), 0) as units_in')
            ->selectRaw('COALESCE(SUM(CASE WHEN quantity_delta < 0 THEN -quantity_delta ELSE 0 END), 0) as units_out')
            ->first();

        $todayCount = (clone $query)
            ->whereBetween('created_at', [today()->startOfDay(), today()->endOfDay()])
            ->count();

        $movements = $query
            ->with('product:id')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('stock-movements.index', [
            'movements' => $movements,
            'products' => Product::query()->orderBy('name')->get(['id', 'name']),
            'filters' => $filters,
            'movementTypes' => StockMovement::translatedTypeLabels(),
            'movementKpis' => [
                'total_movements' => (int) ($kpiRow->total_movements ?? 0),
                'units_in' => (int) ($kpiRow->units_in ?? 0),
                'units_out' => (int) ($kpiRow->units_out ?? 0),
                'today_count' => $todayCount,
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $query = $this->filteredQuery($filters)->orderByDesc('created_at')->orderByDesc('id');
        $typeLabels = StockMovement::translatedTypeLabels();
        $filename = 'stock-movements-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $typeLabels): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new RuntimeException('Unable to open the stock movement export stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            $this->writeCsvRow($stream, [
                'Date',
                'Product',
                'Movement type',
                'Reference',
                'Change',
                'Stock before',
                'Stock after',
                'Reason',
                'Recorded by',
            ]);

            foreach ($query->lazy(500) as $movement) {
                $reference = $movement->reference_type && $movement->reference_id
                    ? ucfirst((string) $movement->reference_type).' #'.$movement->reference_id
                    : '';

                $this->writeCsvRow($stream, [
                    $movement->created_at?->format('Y-m-d H:i:s') ?? '',
                    $this->spreadsheetText($movement->product_name),
                    $typeLabels[$movement->movement_type] ?? (string) $movement->movement_type,
                    $reference,
                    (int) $movement->quantity_delta,
                    (int) $movement->stock_before,
                    (int) $movement->stock_after,
                    $this->spreadsheetText($movement->reason),
                    $this->spreadsheetText($movement->user_name),
                ]);
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{product_id?: int|string, movement_type?: string, date_from?: string, date_to?: string}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'movement_type' => ['nullable', Rule::in(array_keys(StockMovement::TYPE_LABELS))],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
        ]);
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return Builder<StockMovement>
     */
    private function filteredQuery(array $filters): Builder
    {
        return StockMovement::query()
            ->when(
                filled($filters['product_id'] ?? null),
                fn (Builder $query) => $query->where('product_id', $filters['product_id'])
            )
            ->when(
                filled($filters['movement_type'] ?? null),
                fn (Builder $query) => $query->where('movement_type', $filters['movement_type'])
            )
            ->when(
                filled($filters['date_from'] ?? null),
                fn (Builder $query) => $query->where('created_at', '>=', Carbon::parse($filters['date_from'])->startOfDay())
            )
            ->when(
                filled($filters['date_to'] ?? null),
                fn (Builder $query) => $query->where('created_at', '<=', Carbon::parse($filters['date_to'])->endOfDay())
            );
    }

    /**
     * @param  resource  $stream
     * @param  list<string|int|float>  $fields
     */
    private function writeCsvRow(mixed $stream, array $fields): void
    {
        if (fputcsv($stream, $fields, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('Unable to write the stock movement export.');
        }
    }

    private function spreadsheetText(?string $value): string
    {
        $value ??= '';
        $firstCharacter = ltrim($value, " \t\r\n")[0] ?? '';

        if (in_array($firstCharacter, ['=', '+', '-', '@'], true)) {
            return "'".$value;
        }

        return $value;
    }
}

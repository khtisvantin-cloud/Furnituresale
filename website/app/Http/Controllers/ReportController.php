<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    public function index(): View
    {
        $summary = Product::query()
            ->selectRaw(
                'COUNT(*) as total_products, COALESCE(SUM(stock), 0) as inventory_units, COALESCE(SUM(price * stock), 0) as inventory_value'
            )
            ->firstOrFail();
        $summary->setAttribute('low_stock_count', Product::lowStock()->count());

        $categories = Category::query()
            ->withCount('products')
            ->withSum('products', 'stock')
            ->orderBy('name')
            ->get();

        $lowStockProducts = Product::lowStock()
            ->with('category')
            ->orderBy('stock')
            ->orderBy('name')
            ->paginate(10);

        return view('showroom.reports', [
            'categories' => $categories,
            'hasReorderLevel' => Schema::hasColumn((new Product)->getTable(), 'reorder_level'),
            'lowStockProducts' => $lowStockProducts,
            'summary' => $summary,
        ]);
    }

    public function sales(Request $request): View
    {
        $dateRange = $this->salesDateRange($request);
        $schema = $this->salesReportSchema();
        $paidAmountExpression = $this->paidAmountExpression($schema['hasPaidAmount']);
        $returnedAmountExpression = $this->returnedAmountExpression($schema['hasOrderReturns']);
        $netTotalExpression = $this->netTotalExpression($schema['hasOrderReturns']);
        $balanceDueExpression = $this->balanceDueExpression($netTotalExpression, $paidAmountExpression);
        $summary = $this->ordersWithin($dateRange)
            ->selectRaw(
                "COUNT(*) as total_orders, COALESCE(SUM({$netTotalExpression}), 0) as net_sales, COALESCE(SUM({$returnedAmountExpression}), 0) as returned_amount, COALESCE(SUM({$paidAmountExpression}), 0) as amount_collected, COALESCE(SUM({$balanceDueExpression}), 0) as balance_due"
            )
            ->firstOrFail();
        $ordersQuery = $this->ordersWithin($dateRange)
            ->select('orders.*')
            ->selectRaw("{$paidAmountExpression} as report_amount_paid")
            ->selectRaw("{$returnedAmountExpression} as report_returned_amount")
            ->selectRaw("{$netTotalExpression} as report_net_total")
            ->selectRaw("{$balanceDueExpression} as report_balance_due")
            ->with($this->salesReportRelations($schema));

        if ($schema['hasOrderItems']) {
            $ordersQuery->withCount('items');
        } else {
            $ordersQuery->selectRaw('0 as items_count');
        }

        $orders = $ordersQuery
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        return view('showroom.sales-report', [
            'canViewInvoices' => $schema['canViewInvoices'],
            'dateRange' => $dateRange,
            'hasCashierRelation' => $schema['hasCashierRelation'],
            'hasCustomerRelation' => $schema['hasCustomerRelation'],
            'hasPaidAmount' => $schema['hasPaidAmount'],
            'orders' => $orders,
            'summary' => $summary,
        ]);
    }

    public function exportSales(Request $request): StreamedResponse
    {
        $dateRange = $this->salesDateRange($request);
        $schema = $this->salesReportSchema();
        $paidAmountExpression = $this->paidAmountExpression($schema['hasPaidAmount']);
        $returnedAmountExpression = $this->returnedAmountExpression($schema['hasOrderReturns']);
        $netTotalExpression = $this->netTotalExpression($schema['hasOrderReturns']);
        $balanceDueExpression = $this->balanceDueExpression($netTotalExpression, $paidAmountExpression);

        return response()->streamDownload(function () use (
            $dateRange,
            $paidAmountExpression,
            $returnedAmountExpression,
            $netTotalExpression,
            $balanceDueExpression,
            $schema
        ): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new RuntimeException('Unable to open the report export stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            $this->writeCsvRow($stream, [
                'Invoice',
                'Date',
                'Customer',
                'Cashier',
                'Net total (USD)',
                'Returned (USD)',
                'Net paid (USD)',
                'Balance (USD)',
                'Payment method',
                'Status',
            ]);

            foreach ($this->ordersWithin($dateRange)
                ->select('orders.*')
                ->selectRaw("{$paidAmountExpression} as report_amount_paid")
                ->selectRaw("{$returnedAmountExpression} as report_returned_amount")
                ->selectRaw("{$netTotalExpression} as report_net_total")
                ->selectRaw("{$balanceDueExpression} as report_balance_due")
                ->with($this->salesReportRelations($schema))
                ->orderBy('id')
                ->lazy(500) as $order) {
                $total = (float) $order->report_net_total;
                $returned = (float) $order->report_returned_amount;
                $paid = (float) $order->report_amount_paid;
                $balance = (float) $order->report_balance_due;
                $customerName = $schema['hasCustomerRelation']
                    ? ($order->customer?->name ?? $order->customer_name)
                    : $order->customer_name;
                $cashierName = $schema['hasCashierRelation'] ? $order->cashier?->name : '';

                $this->writeCsvRow($stream, [
                    'INV-'.str_pad((string) $order->id, 6, '0', STR_PAD_LEFT),
                    $order->created_at?->format('Y-m-d H:i:s') ?? '',
                    $this->spreadsheetText($customerName),
                    $this->spreadsheetText($cashierName),
                    number_format($total, 2, '.', ''),
                    number_format($returned, 2, '.', ''),
                    number_format($paid, 2, '.', ''),
                    number_format($balance, 2, '.', ''),
                    $this->spreadsheetText($order->payment_method),
                    $this->spreadsheetText($order->status),
                ]);
            }

            fclose($stream);
        }, 'furniture-sales-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{
     *     hasPaidAmount: bool,
     *     hasCustomerRelation: bool,
     *     hasCashierRelation: bool,
     *     hasOrderItems: bool,
     *     hasOrderReturns: bool,
     *     canViewInvoices: bool
     * }
     */
    private function salesReportSchema(): array
    {
        $ordersTable = (new Order)->getTable();
        $hasPaidAmount = Schema::hasColumn($ordersTable, 'amount_paid');
        $hasCustomerRelation = Schema::hasTable('customers')
            && Schema::hasColumn($ordersTable, 'customer_id');
        $hasCashierRelation = Schema::hasTable('users')
            && Schema::hasColumn($ordersTable, 'user_id');
        $hasOrderItems = Schema::hasTable('order_items')
            && Schema::hasColumn('order_items', 'order_id');
        $hasOrderReturns = Schema::hasTable('order_returns')
            && Schema::hasColumn('order_returns', 'order_id');
        $canViewInvoices = $hasPaidAmount
            && $hasCustomerRelation
            && $hasCashierRelation
            && $hasOrderItems
            && Schema::hasTable('order_payments');

        return compact(
            'hasPaidAmount',
            'hasCustomerRelation',
            'hasCashierRelation',
            'hasOrderItems',
            'hasOrderReturns',
            'canViewInvoices',
        );
    }

    /**
     * @param  array{
     *     hasCustomerRelation: bool,
     *     hasCashierRelation: bool,
     *     hasOrderItems: bool,
     *     hasOrderReturns: bool,
     *     hasPaidAmount: bool,
     *     canViewInvoices: bool
     * }  $schema
     * @return list<string>
     */
    private function salesReportRelations(array $schema): array
    {
        $relations = [];

        if ($schema['hasCustomerRelation']) {
            $relations[] = 'customer';
        }

        if ($schema['hasCashierRelation']) {
            $relations[] = 'cashier';
        }

        return $relations;
    }

    private function paidAmountExpression(bool $hasPaidAmount): string
    {
        return $hasPaidAmount
            ? 'COALESCE(amount_paid, 0)'
            : "CASE WHEN status = 'paid' THEN total_amount ELSE 0 END";
    }

    private function returnedAmountExpression(bool $hasOrderReturns): string
    {
        return $hasOrderReturns
            ? '(SELECT COALESCE(SUM(order_returns.returned_amount), 0) FROM order_returns WHERE order_returns.order_id = orders.id)'
            : '0';
    }

    private function netTotalExpression(bool $hasOrderReturns): string
    {
        return 'orders.total_amount - '.$this->returnedAmountExpression($hasOrderReturns);
    }

    private function balanceDueExpression(string $netTotalExpression, string $paidAmountExpression): string
    {
        $balance = "({$netTotalExpression}) - ({$paidAmountExpression})";

        return "CASE WHEN {$balance} > 0 THEN {$balance} ELSE 0 END";
    }

    public function export(): StreamedResponse
    {
        return response()->streamDownload(function (): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new RuntimeException('Unable to open the report export stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");
            $this->writeCsvRow($stream, [
                'Product',
                'Category',
                'Price (USD)',
                'Stock',
                'Inventory value (USD)',
                'Description',
            ]);

            foreach (Product::with('category')->orderBy('id')->lazy(500) as $product) {
                $price = (float) $product->price;
                $stock = (int) $product->stock;

                $this->writeCsvRow($stream, [
                    $this->spreadsheetText($product->name),
                    $this->spreadsheetText($product->category?->name ?? 'Uncategorized'),
                    number_format($price, 2, '.', ''),
                    $stock,
                    number_format($price * $stock, 2, '.', ''),
                    $this->spreadsheetText($product->description),
                ]);
            }

            fclose($stream);
        }, 'furniture-inventory-report.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * @return array{from: string, to: string}
     */
    private function salesDateRange(Request $request): array
    {
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $to = $filters['to'] ?? now()->toDateString();
        $from = $filters['from'] ?? CarbonImmutable::parse($to)->subDays(29)->toDateString();

        if ($from > $to) {
            throw ValidationException::withMessages([
                'from' => 'The start date must be on or before the end date.',
            ]);
        }

        return compact('from', 'to');
    }

    /**
     * @param  array{from: string, to: string}  $dateRange
     * @return Builder<Order>
     */
    private function ordersWithin(array $dateRange): Builder
    {
        return Order::query()
            ->where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [
                CarbonImmutable::parse($dateRange['from'])->startOfDay(),
                CarbonImmutable::parse($dateRange['to'])->endOfDay(),
            ]);
    }

    /**
     * @param  resource  $stream
     * @param  list<string|int|float>  $fields
     */
    private function writeCsvRow(mixed $stream, array $fields): void
    {
        if (fputcsv($stream, $fields, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('Unable to write the report export.');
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

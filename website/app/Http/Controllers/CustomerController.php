<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Support\Money;
use Closure;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public const PAYMENT_STATUS_HAS_BALANCE_DUE = 'has_balance_due';

    public function index(Request $request): View|JsonResponse
    {
        $viewData = $this->directoryViewData($request);

        if ($request->ajax() || $request->boolean('partial')) {
            $exportParams = array_filter([
                'search' => $viewData['search'],
                'customer_type' => $viewData['selectedType'],
                'payment_status' => $viewData['selectedPaymentStatus'],
            ], static fn (string $value): bool => $value !== '');

            return response()->json([
                'table_html' => view('customers.partials.directory-table', $viewData)->render(),
                'total' => $viewData['customers']->total(),
                'total_label' => __('dashboard.items_count', ['count' => number_format($viewData['customers']->total())]),
                'export_url' => route('customers.export', $exportParams),
            ]);
        }

        return view('customers.index', $viewData);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateCustomer($request);

        Customer::create($data);

        return redirect()->route('customers.index')->with('success', __('dashboard.customer_saved_success'));
    }

    public function edit(Request $request, Customer $customer): View
    {
        return view('customers.index', [
            ...$this->directoryViewData($request),
            'customer' => $customer,
        ]);
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $this->validateCustomer($request);

        $customer->update($data);

        return redirect()->route('customers.index')->with('success', __('dashboard.customer_updated_success'));
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        DB::transaction(function () use ($customer): void {
            if (Schema::hasTable('orders') && Schema::hasColumn('orders', 'customer_id')) {
                $customer->orders()->update(['customer_id' => null]);
            }

            $customer->delete();
        });

        return redirect()->route('customers.index')->with('success', __('dashboard.customer_deleted_success'));
    }

    public function export(Request $request): StreamedResponse
    {
        $filtered = $this->filteredCustomersQuery($request);
        $hasCustomerType = $filtered['hasCustomerType'];
        $hasMapOrTelegram = $filtered['hasMapOrTelegram'];

        /** @var Builder<Customer> $query */
        $query = $filtered['query'];

        $filename = 'customers-directory-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query, $hasCustomerType, $hasMapOrTelegram): void {
            $stream = fopen('php://output', 'wb');
            if ($stream === false) {
                throw new RuntimeException('Unable to open the customer export stream.');
            }

            fwrite($stream, "\xEF\xBB\xBF");

            $this->writeCsvRow($stream, [
                'Name',
                'Customer Type',
                'Phone',
                'Email',
                'Address',
                'Map / Telegram',
                'Orders',
                'Total Spent (USD)',
                'Balance Due (USD)',
                'Notes',
            ]);

            foreach ($query->orderBy('name')->lazy(500) as $customer) {
                $this->writeCsvRow($stream, [
                    $this->spreadsheetText($customer->name),
                    $this->spreadsheetText($hasCustomerType ? ($customer->customerTypeLabel() ?? '') : ''),
                    $this->spreadsheetText($customer->phone),
                    $this->spreadsheetText($customer->email),
                    $this->spreadsheetText($customer->address),
                    $this->spreadsheetText($hasMapOrTelegram ? ($customer->safeExternalLink() ?? $customer->map_or_telegram_link) : ''),
                    (int) ($customer->orders_count ?? 0),
                    number_format((float) ($customer->total_spent ?? 0), 2, '.', ''),
                    number_format((float) ($customer->balance_due ?? 0), 2, '.', ''),
                    $this->spreadsheetText($customer->notes),
                ]);
            }

            fclose($stream);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function history(Customer $customer): JsonResponse
    {
        $hasOrderItems = Schema::hasTable('order_items');
        $hasOrderReturns = Schema::hasTable('order_returns');

        $ordersQuery = $customer->orders()->orderByDesc('created_at')->orderByDesc('id');

        if ($hasOrderItems) {
            $ordersQuery->withCount('items');
        }

        if ($hasOrderReturns) {
            $ordersQuery->withSum('returns', 'returned_amount');
        }

        $orders = $ordersQuery->get();

        $totalSpentCents = 0;
        $totalBalanceDueCents = 0;

        $formattedOrders = $orders->map(function (Order $order) use (&$totalSpentCents, &$totalBalanceDueCents): array {
            $isCancelled = strtolower((string) $order->status) === 'cancelled';
            $netTotalCents = $isCancelled ? 0 : $order->netTotalCents();
            $amountPaidCents = Money::toCents($order->amount_paid ?? 0);
            $balanceDueCents = $isCancelled ? 0 : $order->balanceDueCents();

            if (! $isCancelled) {
                $totalSpentCents += $netTotalCents;
                $totalBalanceDueCents += $balanceDueCents;
            }

            if ($isCancelled) {
                $paymentStatus = 'cancelled';
                $paymentStatusLabel = __('dashboard.status_cancelled');
            } elseif ($balanceDueCents === 0) {
                $paymentStatus = 'paid';
                $paymentStatusLabel = __('dashboard.status_paid');
            } elseif ($amountPaidCents > 0) {
                $paymentStatus = 'partial';
                $paymentStatusLabel = __('dashboard.status_partial');
            } else {
                $paymentStatus = 'unpaid';
                $paymentStatusLabel = __('dashboard.status_unpaid');
            }

            return [
                'id' => $order->id,
                'invoice_number' => '#'.str_pad((string) $order->id, 5, '0', STR_PAD_LEFT),
                'created_at' => $order->created_at?->format('Y-m-d H:i') ?? '—',
                'items_count' => (int) ($order->items_count ?? 0),
                'net_total' => Money::fromCents($netTotalCents),
                'amount_paid' => Money::fromCents($amountPaidCents),
                'balance_due' => Money::fromCents($balanceDueCents),
                'balance_due_cents' => $balanceDueCents,
                'status' => (string) $order->status,
                'payment_status' => $paymentStatus,
                'payment_status_label' => $paymentStatusLabel,
                'url' => route('sales.show', $order),
            ];
        })->values();

        return response()->json([
            'customer' => [
                'id' => $customer->id,
                'name' => $customer->name,
                'phone' => $customer->phone,
                'email' => $customer->email,
                'type_label' => Schema::hasColumn('customers', 'customer_type') ? $customer->customerTypeLabel() : null,
                'type_badge_class' => $customer->customerTypeBadgeClass(),
                'orders_count' => $orders->count(),
                'total_spent' => Money::fromCents($totalSpentCents),
                'balance_due' => Money::fromCents($totalBalanceDueCents),
                'balance_due_cents' => $totalBalanceDueCents,
            ],
            'orders' => $formattedOrders,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function directoryViewData(Request $request): array
    {
        $filtered = $this->filteredCustomersQuery($request);

        /** @var Builder<Customer> $query */
        $query = $filtered['query'];

        return [
            'customers' => $query->orderBy('name')->paginate(10)->withQueryString(),
            'kpiSummary' => $this->customerKpiSummary($filtered['balanceDueSql']),
            'customerRevenueSummary' => $this->customerRevenueSummary($filtered['totalSpentSql'], $filtered['hasCustomerType']),
            'search' => $filtered['search'],
            'selectedType' => $filtered['selectedType'],
            'selectedPaymentStatus' => $filtered['selectedPaymentStatus'],
            'hasCustomerType' => $filtered['hasCustomerType'],
            'hasMapOrTelegram' => $filtered['hasMapOrTelegram'],
            'customerTypes' => Customer::TYPES,
        ];
    }

    /**
     * @return array{
     *     total_customers: int,
     *     new_this_month: int,
     *     outstanding_customers_count: int,
     *     total_balance_due: float
     * }
     */
    private function customerKpiSummary(string $balanceDueSql): array
    {
        $totalCustomers = Customer::query()->count();

        $newThisMonth = Schema::hasColumn('customers', 'created_at')
            ? Customer::query()->where('created_at', '>=', now()->startOfMonth())->count()
            : 0;

        $balancesSubquery = Customer::query()
            ->selectRaw("({$balanceDueSql}) as balance_due");

        $outstandingRow = DB::query()
            ->fromSub($balancesSubquery, 'customer_balances')
            ->selectRaw('COALESCE(SUM(CASE WHEN balance_due > 0 THEN 1 ELSE 0 END), 0) as outstanding_customers_count')
            ->selectRaw('COALESCE(SUM(balance_due), 0) as total_balance_due')
            ->first();

        return [
            'total_customers' => $totalCustomers,
            'new_this_month' => $newThisMonth,
            'outstanding_customers_count' => (int) ($outstandingRow->outstanding_customers_count ?? 0),
            'total_balance_due' => (float) ($outstandingRow->total_balance_due ?? 0),
        ];
    }

    /**
     * @return array{
     *     total_revenue: float,
     *     vip_customers_count: int
     * }
     */
    private function customerRevenueSummary(string $totalSpentSql, bool $hasCustomerType): array
    {
        $spentSubquery = Customer::query()
            ->selectRaw("({$totalSpentSql}) as total_spent");

        $totalRevenue = (float) (DB::query()
            ->fromSub($spentSubquery, 'customer_spending')
            ->selectRaw('COALESCE(SUM(total_spent), 0) as total_revenue')
            ->value('total_revenue') ?? 0);

        $vipCustomersCount = $hasCustomerType
            ? Customer::query()->where('customer_type', Customer::TYPE_VIP)->count()
            : 0;

        return [
            'total_revenue' => $totalRevenue,
            'vip_customers_count' => $vipCustomersCount,
        ];
    }

    /**
     * @return array{
     *     query: Builder<Customer>,
     *     totalSpentSql: string,
     *     balanceDueSql: string,
     *     search: string,
     *     selectedType: string,
     *     selectedPaymentStatus: string,
     *     hasCustomerType: bool,
     *     hasMapOrTelegram: bool
     * }
     */
    private function filteredCustomersQuery(Request $request): array
    {
        $hasCustomerType = Schema::hasColumn('customers', 'customer_type');
        $hasMapOrTelegram = Schema::hasColumn('customers', 'map_or_telegram_link');

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'customer_type' => ['nullable', 'string', Rule::in(Customer::TYPES)],
            'payment_status' => ['nullable', 'string', Rule::in([self::PAYMENT_STATUS_HAS_BALANCE_DUE])],
        ]);

        $search = trim((string) ($filters['search'] ?? ''));
        $selectedType = (string) ($filters['customer_type'] ?? '');
        $selectedPaymentStatus = (string) ($filters['payment_status'] ?? '');

        $financialSql = $this->customerFinancialExpressions();

        $query = Customer::query()
            ->select('customers.*')
            ->selectRaw("{$financialSql['total_spent']} as total_spent")
            ->selectRaw("{$financialSql['balance_due']} as balance_due")
            ->withCount('orders');

        if ($search !== '') {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('customers.name', 'like', "%{$search}%")
                    ->orWhere('customers.phone', 'like', "%{$search}%")
                    ->orWhere('customers.email', 'like', "%{$search}%")
                    ->orWhere('customers.address', 'like', "%{$search}%");
            });
        }

        if ($hasCustomerType && $selectedType !== '') {
            $query->where('customers.customer_type', $selectedType);
        }

        if ($selectedPaymentStatus === self::PAYMENT_STATUS_HAS_BALANCE_DUE) {
            $query->whereRaw("({$financialSql['balance_due']}) > 0");
        }

        return [
            'query' => $query,
            'totalSpentSql' => $financialSql['total_spent'],
            'balanceDueSql' => $financialSql['balance_due'],
            'search' => $search,
            'selectedType' => $selectedType,
            'selectedPaymentStatus' => $selectedPaymentStatus,
            'hasCustomerType' => $hasCustomerType,
            'hasMapOrTelegram' => $hasMapOrTelegram,
        ];
    }

    /**
     * @return array{total_spent: string, balance_due: string}
     */
    private function customerFinancialExpressions(): array
    {
        if (! Schema::hasTable('orders') || ! Schema::hasColumn('orders', 'customer_id')) {
            return [
                'total_spent' => '0',
                'balance_due' => '0',
            ];
        }

        $hasOrderReturns = Schema::hasTable('order_returns');
        $hasAmountPaid = Schema::hasColumn('orders', 'amount_paid');

        $netOrderTotal = $hasOrderReturns
            ? 'orders.total_amount - COALESCE((SELECT SUM(order_returns.returned_amount) FROM order_returns WHERE order_returns.order_id = orders.id), 0)'
            : 'orders.total_amount';

        $paidAmount = $hasAmountPaid
            ? 'COALESCE(orders.amount_paid, 0)'
            : "CASE WHEN orders.status = 'completed' THEN orders.total_amount ELSE 0 END";

        $orderBalance = "(({$netOrderTotal}) - ({$paidAmount}))";

        $totalSpent = "COALESCE((SELECT SUM({$netOrderTotal}) FROM orders WHERE orders.customer_id = customers.id AND orders.status != 'cancelled'), 0)";
        $balanceDue = "COALESCE((SELECT SUM(CASE WHEN {$orderBalance} > 0 THEN {$orderBalance} ELSE 0 END) FROM orders WHERE orders.customer_id = customers.id AND orders.status != 'cancelled'), 0)";

        return [
            'total_spent' => $totalSpent,
            'balance_due' => $balanceDue,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function validateCustomer(Request $request): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];

        if (Schema::hasColumn('customers', 'customer_type')) {
            $rules['customer_type'] = ['nullable', 'string', Rule::in(Customer::TYPES)];
        }

        if (Schema::hasColumn('customers', 'map_or_telegram_link')) {
            $rules['map_or_telegram_link'] = [
                'nullable',
                'string',
                'max:500',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! is_string($value) || trim($value) === '') {
                        return;
                    }

                    $trimmed = trim($value);

                    if (preg_match('/^@[A-Za-z0-9_]{3,64}$/', $trimmed)) {
                        return;
                    }

                    $scheme = strtolower((string) parse_url($trimmed, PHP_URL_SCHEME));
                    if (filter_var($trimmed, FILTER_VALIDATE_URL) !== false && in_array($scheme, ['http', 'https'], true)) {
                        return;
                    }

                    $fail(__('dashboard.customer_map_telegram_invalid'));
                },
            ];
        }

        $data = $request->validate($rules);

        if (array_key_exists('map_or_telegram_link', $data) && is_string($data['map_or_telegram_link'])) {
            $trimmed = trim($data['map_or_telegram_link']);
            $data['map_or_telegram_link'] = $trimmed === '' ? null : $trimmed;
        }

        if (array_key_exists('customer_type', $data) && $data['customer_type'] === '') {
            $data['customer_type'] = null;
        }

        return $data;
    }

    /**
     * @param  resource  $stream
     * @param  list<string|int|float>  $fields
     */
    private function writeCsvRow(mixed $stream, array $fields): void
    {
        if (fputcsv($stream, $fields, ',', '"', '', "\r\n") === false) {
            throw new RuntimeException('Unable to write the customer export.');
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

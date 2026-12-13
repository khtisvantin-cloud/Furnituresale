<?php

namespace App\Http\Controllers;

use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Order;
use App\Models\OrderPayment;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\RecordStockMovement;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use RuntimeException;

class ShowroomController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'stock_status' => ['nullable', Rule::in(['in_stock', 'low_stock', 'out_of_stock'])],
            'price_min' => ['nullable', 'numeric', 'min:0'],
            'price_max' => ['nullable', 'numeric', 'min:0'],
            'per_page' => ['nullable', 'integer', Rule::in([10, 25, 50])],
        ]);
        if (
            isset($filters['price_min'], $filters['price_max'])
            && (float) $filters['price_max'] < (float) $filters['price_min']
        ) {
            throw ValidationException::withMessages([
                'price_max' => 'The maximum price must be greater than or equal to the minimum price.',
            ]);
        }

        $search = trim($filters['search'] ?? '');
        $stockStatus = $filters['stock_status'] ?? '';
        $perPage = (int) ($filters['per_page'] ?? 10);
        $hasBarcodeColumn = $this->hasBarcodeColumn();
        $hasSkuColumn = $this->hasSkuColumn();
        $hasDiscountColumn = $this->hasDiscountColumn();
        $hasReorderLevel = $this->hasReorderLevelColumn();
        $productsQuery = Product::with('category');

        $this->applySearchAndStatusFilters(
            $productsQuery,
            $search,
            $stockStatus,
            $hasBarcodeColumn,
            $hasSkuColumn,
            $hasReorderLevel
        );

        if (isset($filters['category_id'])) {
            $productsQuery->where('category_id', $filters['category_id']);
        }
        if (isset($filters['price_min'])) {
            $productsQuery->where('price', '>=', $filters['price_min']);
        }
        if (isset($filters['price_max'])) {
            $productsQuery->where('price', '<=', $filters['price_max']);
        }

        $products = $productsQuery
            ->orderByDesc('id')
            ->paginate($perPage)
            ->withQueryString();

        $user = $request->user();
        if ($user instanceof User && $user->hasRole(User::ROLE_CASHIER)) {
            return $this->cashierDashboard(
                $user,
                $products,
                $search,
                $hasReorderLevel,
                $hasBarcodeColumn,
                $hasSkuColumn,
                $hasDiscountColumn,
                $filters
            );
        }

        $defaultThreshold = Product::DEFAULT_REORDER_LEVEL;
        $thresholdSql = $hasReorderLevel
            ? "COALESCE(reorder_level, {$defaultThreshold})"
            : (string) $defaultThreshold;

        $stockRow = Product::query()
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(stock), 0) as total_units')
            ->selectRaw("COALESCE(SUM(CASE WHEN stock > {$thresholdSql} THEN 1 ELSE 0 END), 0) as in_stock_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN stock > 0 AND stock <= {$thresholdSql} THEN 1 ELSE 0 END), 0) as low_stock_only_count")
            ->selectRaw('COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->first();

        $stockBreakdown = [
            'in_stock' => (int) ($stockRow->in_stock_count ?? 0),
            'low_stock' => (int) ($stockRow->low_stock_only_count ?? 0),
            'out_of_stock' => (int) ($stockRow->out_of_stock_count ?? 0),
        ];

        $categoryStockBreakdown = Category::query()
            ->withCount('products')
            ->withSum('products', 'stock')
            ->orderByDesc('products_sum_stock')
            ->limit(5)
            ->get();

        return view('showroom.index', [
            'products' => $products,
            'search' => $search,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'hasReorderLevel' => $hasReorderLevel,
            'hasBarcodeColumn' => $hasBarcodeColumn,
            'hasSkuColumn' => $hasSkuColumn,
            'hasDiscountColumn' => $hasDiscountColumn,
            'totalProducts' => (int) ($stockRow->total_products ?? 0),
            'totalCategories' => Category::count(),
            'inventoryUnits' => (int) ($stockRow->total_units ?? 0),
            'lowStockCount' => Product::lowStock()->count(),
            'lowStockProducts' => Product::lowStock()->orderBy('stock')->limit(4)->get(),
            'stockBreakdown' => $stockBreakdown,
            'categoryStockBreakdown' => $categoryStockBreakdown,
            'salesTrend' => $this->buildSevenDaySalesTrend(),
        ]);
    }

    public function show(int $id): View
    {
        $product = Product::with('category')->findOrFail($id);
        $recentMovements = Schema::hasTable('stock_movements')
            ? StockMovement::query()
                ->where('product_id', $product->id)
                ->orderByDesc('id')
                ->limit(10)
                ->get()
            : collect();

        return view('showroom.show', [
            'product' => $product,
            'recentMovements' => $recentMovements,
            'hasReorderLevel' => $this->hasReorderLevelColumn(),
            'hasBarcodeColumn' => $this->hasBarcodeColumn(),
            'hasSkuColumn' => $this->hasSkuColumn(),
            'hasDiscountColumn' => $this->hasDiscountColumn(),
        ]);
    }

    /**
     * @param  LengthAwarePaginator<int, Product>  $products
     * @param  array<string, mixed>  $filters
     */
    private function cashierDashboard(
        User $cashier,
        LengthAwarePaginator $products,
        string $search,
        bool $hasReorderLevel,
        bool $hasBarcodeColumn,
        bool $hasSkuColumn,
        bool $hasDiscountColumn,
        array $filters
    ): View {
        $cashierSales = Order::query()->where('user_id', $cashier->id);
        $todaySales = (clone $cashierSales)->whereDate('created_at', today());
        $monthSales = (clone $cashierSales)->whereMonth('created_at', today()->month)
            ->whereYear('created_at', today()->year);
        $pendingPayments = (clone $cashierSales)->whereIn('status', ['partial', 'unpaid']);
        $netSalesExpression = 'total_amount - COALESCE((SELECT SUM(order_returns.returned_amount) FROM order_returns WHERE order_returns.order_id = orders.id), 0)';
        $netBalanceExpression = "CASE WHEN {$netSalesExpression} - amount_paid > 0 THEN {$netSalesExpression} - amount_paid ELSE 0 END";

        $todaySalesTotal = (float) ((clone $todaySales)
            ->selectRaw("COALESCE(SUM({$netSalesExpression}), 0) as net_total")
            ->value('net_total') ?? 0);
        $yesterdaySalesTotal = (float) ((clone $cashierSales)
            ->whereDate('created_at', today()->subDay())
            ->selectRaw("COALESCE(SUM({$netSalesExpression}), 0) as net_total")
            ->value('net_total') ?? 0);
        $todaySalesTrendPercent = $yesterdaySalesTotal > 0
            ? round((($todaySalesTotal - $yesterdaySalesTotal) / $yesterdaySalesTotal) * 100, 1)
            : ($todaySalesTotal > 0 ? 100.0 : 0.0);

        return view('cashier.dashboard', [
            'activeShift' => CashierShift::query()
                ->where('user_id', $cashier->id)
                ->whereNull('closed_at')
                ->first(),
            'todaySalesCount' => (clone $todaySales)->count(),
            'todaySalesTotal' => number_format($todaySalesTotal, 2, '.', ''),
            'todaySalesTrendPercent' => $todaySalesTrendPercent,
            'todayPaymentsReceived' => (float) OrderPayment::query()
                ->where('received_by', $cashier->id)
                ->whereDate('paid_at', today())
                ->sum('amount'),
            'monthSalesCount' => (clone $monthSales)->count(),
            'monthSalesTotal' => (clone $monthSales)
                ->selectRaw("COALESCE(SUM({$netSalesExpression}), 0) as net_total")
                ->value('net_total'),
            'monthPaymentsReceived' => (float) OrderPayment::query()
                ->where('received_by', $cashier->id)
                ->whereMonth('paid_at', today()->month)
                ->whereYear('paid_at', today()->year)
                ->sum('amount'),
            'pendingPaymentsCount' => (clone $pendingPayments)->count(),
            'pendingBalance' => (float) (clone $pendingPayments)
                ->selectRaw("COALESCE(SUM({$netBalanceExpression}), 0) as balance_due")
                ->value('balance_due'),
            'recentSales' => (clone $cashierSales)
                ->withSum('returns', 'returned_amount')
                ->orderByDesc('id')
                ->limit(6)
                ->get(),
            'pendingPayments' => (clone $pendingPayments)
                ->withSum('returns', 'returned_amount')
                ->orderByDesc('id')
                ->limit(5)
                ->get(),
            'products' => $products,
            'search' => $search,
            'filters' => $filters,
            'categories' => Category::orderBy('name')->get(),
            'hasReorderLevel' => $hasReorderLevel,
            'hasBarcodeColumn' => $hasBarcodeColumn,
            'hasSkuColumn' => $hasSkuColumn,
            'hasDiscountColumn' => $hasDiscountColumn,
            'lowStockCount' => Product::lowStock()->count(),
            'lowStockProducts' => Product::lowStock()->orderBy('stock')->limit(5)->get(),
            'salesTrend' => $this->buildSevenDaySalesTrend(),
        ]);
    }

    public function create(): View
    {
        return view('showroom.create', [
            'categories' => Category::orderBy('name')->get(),
            'hasReorderLevel' => $this->hasReorderLevelColumn(),
            'hasBarcodeColumn' => $this->hasBarcodeColumn(),
            'hasSkuColumn' => $this->hasSkuColumn(),
            'hasDiscountColumn' => $this->hasDiscountColumn(),
        ]);
    }

    public function store(Request $request, RecordStockMovement $recordStockMovement): RedirectResponse
    {
        $this->normalizeOptionalProductCodes($request);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ];

        if ($this->hasReorderLevelColumn()) {
            $rules['reorder_level'] = ['required', 'integer', 'min:0', 'max:100000'];
        }
        if ($this->hasBarcodeColumn()) {
            $rules['barcode'] = ['nullable', 'string', 'max:100', 'unique:products,barcode'];
        }
        if ($this->hasSkuColumn()) {
            $rules['sku'] = ['nullable', 'string', 'max:100', 'unique:products,sku'];
        }
        if ($this->hasDiscountColumn()) {
            $rules['discount_percent'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $data = $request->validate($rules);

        if ($this->hasDiscountColumn()) {
            $data['discount_percent'] = $data['discount_percent'] ?? 0;
        }

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request->file('image'));
        }

        DB::transaction(function () use ($data, $request, $recordStockMovement): void {
            $product = Product::create($data);
            if ($product->stock > 0) {
                $recordStockMovement->handle(
                    $product,
                    $request->user(),
                    StockMovement::TYPE_INITIAL_STOCK,
                    $product->stock,
                    0,
                    'Initial stock when product was created.',
                    'product',
                    $product->id
                );
            }
        });

        return redirect()->route('showroom.index')->with('success', 'Product added successfully.');
    }

    public function edit(int $id): View
    {
        $product = Product::findOrFail($id);

        return view('showroom.edit', [
            'product' => $product,
            'categories' => Category::orderBy('name')->get(),
            'hasReorderLevel' => $this->hasReorderLevelColumn(),
            'hasBarcodeColumn' => $this->hasBarcodeColumn(),
            'hasSkuColumn' => $this->hasSkuColumn(),
            'hasDiscountColumn' => $this->hasDiscountColumn(),
        ]);
    }

    public function update(Request $request, int $id, RecordStockMovement $recordStockMovement): RedirectResponse
    {
        $product = Product::findOrFail($id);
        $this->normalizeOptionalProductCodes($request);

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,webp', 'max:2048'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'stock_adjustment_reason' => ['nullable', 'string', 'max:500'],
            'description' => ['nullable', 'string'],
        ];

        if ($this->hasReorderLevelColumn()) {
            $rules['reorder_level'] = ['required', 'integer', 'min:0', 'max:100000'];
        }
        if ($this->hasBarcodeColumn()) {
            $rules['barcode'] = [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'barcode')->ignore($product->id),
            ];
        }
        if ($this->hasSkuColumn()) {
            $rules['sku'] = [
                'nullable',
                'string',
                'max:100',
                Rule::unique('products', 'sku')->ignore($product->id),
            ];
        }
        if ($this->hasDiscountColumn()) {
            $rules['discount_percent'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $data = $request->validate($rules);
        $stockAdjustmentReason = $data['stock_adjustment_reason'] ?? null;
        unset($data['stock_adjustment_reason']);

        if ($this->hasDiscountColumn()) {
            $data['discount_percent'] = $data['discount_percent'] ?? 0;
        }

        if ($request->hasFile('image')) {
            $data['image'] = $this->storeImage($request->file('image'));
        }

        $oldImage = DB::transaction(function () use (
            $product,
            $data,
            $stockAdjustmentReason,
            $request,
            $recordStockMovement
        ): ?string {
            $lockedProduct = Product::query()->lockForUpdate()->findOrFail($product->id);
            $stockBefore = (int) $lockedProduct->stock;
            $stockAfter = (int) $data['stock'];
            $quantityDelta = $stockAfter - $stockBefore;
            if ($quantityDelta !== 0 && blank($stockAdjustmentReason)) {
                throw ValidationException::withMessages([
                    'stock_adjustment_reason' => 'Please explain why the stock quantity is changing.',
                ]);
            }

            $previousImage = $lockedProduct->image;
            $lockedProduct->update($data);
            if ($quantityDelta !== 0) {
                $recordStockMovement->handle(
                    $lockedProduct,
                    $request->user(),
                    StockMovement::TYPE_ADJUSTMENT,
                    $quantityDelta,
                    $stockBefore,
                    trim((string) $stockAdjustmentReason),
                    'product',
                    $lockedProduct->id
                );
            }

            return $previousImage;
        });

        if (isset($data['image']) && $oldImage !== $data['image']) {
            $this->deleteStoredImage($oldImage);
        }

        return redirect()->route('showroom.show', $product->id)->with('success', 'បានកែប្រែទំនិញដោយជោគជ័យ!');
    }

    public function inventory(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category_id' => ['nullable', 'integer', 'exists:categories,id'],
            'stock_status' => ['nullable', Rule::in(['in_stock', 'low_stock', 'out_of_stock'])],
            'per_page' => ['nullable', 'integer', Rule::in([10, 20, 50])],
        ]);

        $search = trim($filters['search'] ?? '');
        $categoryId = isset($filters['category_id']) ? (int) $filters['category_id'] : null;
        $stockStatus = $filters['stock_status'] ?? '';
        $perPage = (int) ($filters['per_page'] ?? 20);
        $hasReorderLevel = $this->hasReorderLevelColumn();
        $hasBarcodeColumn = $this->hasBarcodeColumn();
        $hasSkuColumn = $this->hasSkuColumn();
        $hasDiscountColumn = $this->hasDiscountColumn();

        $query = Product::with('category');
        if ($categoryId !== null) {
            $query->where('category_id', $categoryId);
        }
        $this->applySearchAndStatusFilters(
            $query,
            $search,
            $stockStatus,
            $hasBarcodeColumn,
            $hasSkuColumn,
            $hasReorderLevel
        );

        $defaultThreshold = Product::DEFAULT_REORDER_LEVEL;
        $thresholdSql = $hasReorderLevel
            ? "COALESCE(reorder_level, {$defaultThreshold})"
            : (string) $defaultThreshold;

        $kpiRow = Product::query()
            ->selectRaw('COUNT(*) as total_products')
            ->selectRaw('COALESCE(SUM(stock), 0) as total_units')
            ->selectRaw("COALESCE(SUM(CASE WHEN stock > {$thresholdSql} THEN 1 ELSE 0 END), 0) as in_stock_count")
            ->selectRaw("COALESCE(SUM(CASE WHEN stock > 0 AND stock <= {$thresholdSql} THEN 1 ELSE 0 END), 0) as low_stock_count")
            ->selectRaw('COALESCE(SUM(CASE WHEN stock <= 0 THEN 1 ELSE 0 END), 0) as out_of_stock_count')
            ->first();

        $inventoryKpis = [
            'total_products' => (int) ($kpiRow->total_products ?? 0),
            'total_units' => (int) ($kpiRow->total_units ?? 0),
            'in_stock_count' => (int) ($kpiRow->in_stock_count ?? 0),
            'low_stock_count' => (int) ($kpiRow->low_stock_count ?? 0),
            'out_of_stock_count' => (int) ($kpiRow->out_of_stock_count ?? 0),
        ];

        $categories = Schema::hasTable('categories')
            ? Category::query()->orderBy('name')->get(['id', 'name'])
            : collect();

        return view('showroom.inventory', [
            'products' => $query->orderBy('stock')->paginate($perPage)->withQueryString(),
            'categories' => $categories,
            'inventoryKpis' => $inventoryKpis,
            'search' => $search,
            'filters' => $filters,
            'hasReorderLevel' => $hasReorderLevel,
            'hasBarcodeColumn' => $hasBarcodeColumn,
            'hasSkuColumn' => $hasSkuColumn,
            'hasDiscountColumn' => $hasDiscountColumn,
        ]);
    }

    public function destroy(Request $request, int $id, RecordStockMovement $recordStockMovement): RedirectResponse
    {
        $image = DB::transaction(function () use ($id, $request, $recordStockMovement): ?string {
            $product = Product::query()->lockForUpdate()->findOrFail($id);
            $image = $product->image;
            $stockBefore = (int) $product->stock;

            if ($stockBefore > 0) {
                $product->stock = 0;
                $product->save();
                $recordStockMovement->handle(
                    $product,
                    $request->user(),
                    StockMovement::TYPE_PRODUCT_DELETED,
                    -$stockBefore,
                    $stockBefore,
                    'Product removed from the inventory catalog.',
                    'product',
                    $product->id
                );
            }

            $product->delete();

            return $image;
        });
        $this->deleteStoredImage($image);

        return redirect()->route('showroom.index')->with('success', 'បានលុបទំនិញដោយជោគជ័យ!');
    }

    /**
     * @param  Builder<Product>  $productsQuery
     */
    private function applySearchAndStatusFilters(
        Builder $productsQuery,
        string $search,
        string $stockStatus,
        bool $hasBarcodeColumn,
        bool $hasSkuColumn,
        bool $hasReorderLevel
    ): void {
        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search, $hasBarcodeColumn, $hasSkuColumn): void {
                $query->where('name', 'like', "%{$search}%");
                if ($hasBarcodeColumn) {
                    $query->orWhere('barcode', 'like', "%{$search}%");
                }
                if ($hasSkuColumn) {
                    $query->orWhere('sku', 'like', "%{$search}%");
                }
                if (preg_match('/^SKU-0*(\d+)$/i', $search, $matches)) {
                    $query->orWhere('id', (int) $matches[1]);
                }
            });
        }

        if ($stockStatus === 'low_stock') {
            $productsQuery->where('stock', '>', 0)->lowStock();
        } elseif ($stockStatus === 'out_of_stock') {
            $productsQuery->where('stock', 0);
        } elseif ($stockStatus === 'in_stock') {
            if ($hasReorderLevel) {
                $productsQuery->whereColumn('stock', '>', 'reorder_level');
            } else {
                $productsQuery->where('stock', '>', Product::DEFAULT_REORDER_LEVEL);
            }
        }
    }

    private function normalizeOptionalProductCodes(Request $request): void
    {
        foreach (['barcode', 'sku'] as $field) {
            if ($request->has($field)) {
                $trimmed = trim((string) $request->input($field));
                $request->merge([
                    $field => $trimmed === '' ? null : $trimmed,
                ]);
            }
        }
    }

    private function storeImage(UploadedFile $image): string
    {
        $path = $image->store('products', 'public');
        if ($path === false) {
            throw new RuntimeException('Unable to store the uploaded product image.');
        }

        return $path;
    }

    private function deleteStoredImage(?string $path): void
    {
        if (! $path || str_starts_with($path, '/')) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path) && ! $disk->delete($path)) {
            throw new RuntimeException('Unable to delete the stored product image.');
        }
    }

    private function hasReorderLevelColumn(): bool
    {
        return Schema::hasColumn((new Product)->getTable(), 'reorder_level');
    }

    private function hasBarcodeColumn(): bool
    {
        return Schema::hasColumn((new Product)->getTable(), 'barcode');
    }

    private function hasSkuColumn(): bool
    {
        return Schema::hasColumn((new Product)->getTable(), 'sku');
    }

    private function hasDiscountColumn(): bool
    {
        return Schema::hasColumn((new Product)->getTable(), 'discount_percent');
    }

    /**
     * Build a 7-day daily sales & payments trend array for dashboard charts.
     *
     * @return list<array{day: string, date: string, sales: float, collected: float}>
     */
    private function buildSevenDaySalesTrend(?int $cashierId = null): array
    {
        $start = today()->subDays(6)->startOfDay();
        $end = today()->endOfDay();

        $salesByDate = [];
        $collectedByDate = [];

        if (Schema::hasTable('orders')) {
            $ordersQuery = Order::query()
                ->where('status', '!=', 'cancelled')
                ->whereBetween('created_at', [$start, $end]);

            if ($cashierId !== null) {
                $ordersQuery->where('user_id', $cashierId);
            }

            if (Schema::hasTable('order_returns')) {
                $ordersQuery->withSum('returns', 'returned_amount');
            }

            foreach ($ordersQuery->get() as $order) {
                $dateKey = $order->created_at?->toDateString();
                if ($dateKey !== null) {
                    $salesByDate[$dateKey] = ($salesByDate[$dateKey] ?? 0.0) + (float) $order->netTotal();
                }
            }
        }

        if (Schema::hasTable('order_payments')) {
            $paymentsQuery = OrderPayment::query()->whereBetween('paid_at', [$start, $end]);

            if ($cashierId !== null) {
                $paymentsQuery->where('received_by', $cashierId);
            }

            foreach ($paymentsQuery->get() as $payment) {
                $dateKey = $payment->paid_at?->toDateString();
                if ($dateKey !== null) {
                    $collectedByDate[$dateKey] = ($collectedByDate[$dateKey] ?? 0.0) + (float) $payment->amount;
                }
            }
        }

        $points = [];
        for ($offset = 6; $offset >= 0; $offset--) {
            $day = today()->subDays($offset);
            $dateKey = $day->toDateString();
            $points[] = [
                'day' => $day->format('D'),
                'date' => $day->format('M j'),
                'sales' => round($salesByDate[$dateKey] ?? 0.0, 2),
                'collected' => round($collectedByDate[$dateKey] ?? 0.0, 2),
            ];
        }

        return $points;
    }
}

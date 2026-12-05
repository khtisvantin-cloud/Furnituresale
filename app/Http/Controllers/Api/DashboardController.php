<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CashierShift;
use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class DashboardController extends Controller
{
    public function summary(): JsonResponse
    {
        $lowStockCount = Schema::hasColumn('products', 'reorder_level')
            ? Product::query()->whereColumn('stock', '<=', 'reorder_level')->count()
            : Product::query()->where('stock', '<=', 5)->count();

        $totalSales = (float) Order::query()
            ->whereNotIn('status', ['cancelled', 'returned'])
            ->sum('total_amount');

        $totalCollected = (float) Order::query()
            ->whereNotIn('status', ['cancelled'])
            ->sum('amount_paid');

        $totalPurchases = (float) Purchase::query()->sum('total_amount');

        $recentOrders = Order::with(['customer:id,name,phone', 'cashier:id,name'])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Dashboard summary',
            'data' => [
                'counts' => [
                    'products' => Product::query()->count(),
                    'low_stock_products' => $lowStockCount,
                    'categories' => Category::query()->count(),
                    'customers' => Customer::query()->count(),
                    'suppliers' => Supplier::query()->count(),
                    'orders' => Order::query()->count(),
                    'open_shifts' => CashierShift::query()->whereNull('closed_at')->count(),
                ],
                'financials' => [
                    'total_sales' => round($totalSales, 2),
                    'total_collected' => round($totalCollected, 2),
                    'total_outstanding' => round(max(0, $totalSales - $totalCollected), 2),
                    'total_purchases' => round($totalPurchases, 2),
                ],
                'recent_orders' => $recentOrders,
            ],
        ]);
    }
}

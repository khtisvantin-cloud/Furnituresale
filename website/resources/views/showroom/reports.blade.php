@extends('layouts.admin')

@section('page-title', 'Reports')

@section('content')
<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h4 fw-bold mb-1">Furniture inventory report</h2>
            <p class="text-muted mb-0">Summary of current products, stock, and inventory value.</p>
        </div>
        <div class="report-actions d-flex align-items-center gap-2">
            <a href="{{ route('reports.export') }}" class="btn btn-success">
                <i class="fa-solid fa-file-excel me-1"></i> Export to Excel
            </a>
            <button type="button" class="btn btn-outline-primary" onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i> Print
            </button>
        </div>
    </div>

    <ul class="nav nav-tabs mb-4 report-actions">
        <li class="nav-item">
            <a class="nav-link active" href="{{ route('reports.index') }}" aria-current="page">Inventory report</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="{{ route('reports.sales') }}">Sales report</a>
        </li>
    </ul>

    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total products</div>
                    <div class="fs-3 fw-bold text-primary">{{ number_format($summary->total_products) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Units in stock</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($summary->inventory_units) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Inventory value</div>
                    <div class="fs-3 fw-bold text-info">${{ number_format((float) $summary->inventory_value, 2) }}</div>
                </div>
            </div>
        </div>
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Low-stock products</div>
                    <div class="fs-3 fw-bold text-danger">{{ number_format($summary->low_stock_count) }}</div>
                </div>
            </div>
        </div>
    </div>

    @php($maxCategoryStock = max(1, (int) $categories->max('products_sum_stock')))
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h3 class="h5 mb-0 fw-bold">Inventory units by category</h3>
        </div>
        <div class="card-body">
            @forelse ($categories as $category)
                @php($categoryStock = (int) ($category->products_sum_stock ?? 0))
                <div class="mb-3">
                    <div class="d-flex justify-content-between gap-3 mb-1">
                        <span class="fw-semibold text-truncate">{{ $category->name }}</span>
                        <span class="text-muted text-nowrap">{{ number_format($categoryStock) }} units</span>
                    </div>
                    <div role="progressbar"
                        aria-label="{{ $category->name }} stock"
                        aria-valuenow="{{ $categoryStock }}"
                        aria-valuemin="0"
                        aria-valuemax="{{ $maxCategoryStock }}"
                        style="height: 1.25rem; background-color: #e9ecef; border-radius: 999px; overflow: hidden">
                        <div style="width: {{ ($categoryStock / $maxCategoryStock) * 100 }}%; height: 100%; min-height: 1.25rem; background-color: #0d6efd; border-radius: 999px"></div>
                    </div>
                </div>
            @empty
                <p class="text-center text-muted mb-0 py-3">No category data to chart.</p>
            @endforelse
        </div>
    </section>

    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white py-3">
            <h3 class="h5 mb-0 fw-bold">Stock by category</h3>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Category</th>
                            <th>Products</th>
                            <th>Total units</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($categories as $category)
                            <tr>
                                <td class="fw-semibold">{{ $category->name }}</td>
                                <td>{{ number_format($category->products_count) }}</td>
                                <td>{{ number_format($category->products_sum_stock ?? 0) }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="text-center text-muted py-4">No categories found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <section class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h3 class="h5 mb-0 fw-bold">Low-stock products ({{ $hasReorderLevel ? 'at or below reorder level' : '5 or fewer' }})</h3>
        </div>
        <div class="card-body">
            @unless ($hasReorderLevel)
                <div class="alert alert-info">
                    Custom per-product alert levels are not enabled in this database; the default is {{ \App\Models\Product::DEFAULT_REORDER_LEVEL }} units.
                </div>
            @endunless
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Price</th>
                            <th>Stock</th>
                            <th>Alert at</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lowStockProducts as $product)
                            <tr>
                                <td class="fw-semibold">{{ $product->name }}</td>
                                <td>{{ $product->category?->name ?? 'Uncategorized' }}</td>
                                <td>${{ number_format((float) $product->price, 2) }}</td>
                                <td>
                                    @if ($product->stock === 0)
                                        <span class="badge bg-danger">Out of stock</span>
                                    @else
                                        {{ $product->stock }} left
                                    @endif
                                </td>
                                <td>{{ $hasReorderLevel ? $product->reorder_level : \App\Models\Product::DEFAULT_REORDER_LEVEL }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">No low-stock products.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $lowStockProducts->links() }}</div>
        </div>
    </section>
</div>
@endsection

@push('styles')
<style>
    @media print {
        @page {
            size: landscape;
            margin: 12mm;
        }

        .sidebar,
        .main-content > header,
        .report-actions,
        .pagination,
        .alert {
            display: none !important;
        }

        .app-shell {
            display: block !important;
        }

        .main-content {
            padding: 0 !important;
        }

        body {
            background: #fff !important;
            font-size: 12px;
        }

        .card {
            border: 1px solid #dee2e6 !important;
            box-shadow: none !important;
            break-inside: avoid;
        }
    }
</style>
@endpush

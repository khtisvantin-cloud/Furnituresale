<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::with('category')->orderByDesc('id');

        if ($request->filled('category_id')) {
            $query->where('category_id', (int) $request->input('category_id'));
        }

        if ($request->filled('barcode') && Schema::hasColumn('products', 'barcode')) {
            $query->where('barcode', trim((string) $request->input('barcode')));
        }

        if ($request->boolean('low_stock') && Schema::hasColumn('products', 'reorder_level')) {
            $query->whereColumn('stock', '<=', 'reorder_level');
        }

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('description', 'like', "%{$search}%");
                if (Schema::hasColumn('products', 'barcode')) {
                    $q->orWhere('barcode', 'like', "%{$search}%");
                }
                if (Schema::hasColumn('products', 'sku')) {
                    $q->orWhere('sku', 'like', "%{$search}%");
                }
            });
        }

        $products = $query->get();

        return response()->json([
            'success' => true,
            'message' => 'List of products',
            'data' => $products,
        ]);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Product details',
            'data' => $product->load('category'),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'price' => ['required', 'numeric', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ];

        if (Schema::hasColumn('products', 'sku')) {
            $rules['sku'] = ['nullable', 'string', 'max:100', 'unique:products,sku'];
        }
        if (Schema::hasColumn('products', 'barcode')) {
            $rules['barcode'] = ['nullable', 'string', 'max:100', 'unique:products,barcode'];
        }
        if (Schema::hasColumn('products', 'reorder_level')) {
            $rules['reorder_level'] = ['nullable', 'integer', 'min:0'];
        }
        if (Schema::hasColumn('products', 'discount_percent')) {
            $rules['discount_percent'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $data = $request->validate($rules);

        $product = Product::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Product created successfully',
            'data' => $product->load('category'),
        ], 201);
    }

    public function update(Request $request, Product $product): JsonResponse
    {
        $rules = [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'category_id' => ['nullable', 'exists:categories,id'],
            'price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'description' => ['nullable', 'string'],
        ];

        if (Schema::hasColumn('products', 'sku')) {
            $rules['sku'] = ['nullable', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product->id)];
        }
        if (Schema::hasColumn('products', 'barcode')) {
            $rules['barcode'] = ['nullable', 'string', 'max:100', Rule::unique('products', 'barcode')->ignore($product->id)];
        }
        if (Schema::hasColumn('products', 'reorder_level')) {
            $rules['reorder_level'] = ['nullable', 'integer', 'min:0'];
        }
        if (Schema::hasColumn('products', 'discount_percent')) {
            $rules['discount_percent'] = ['nullable', 'numeric', 'min:0', 'max:100'];
        }

        $data = $request->validate($rules);
        $product->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Product updated successfully',
            'data' => $product->fresh()->load('category'),
        ]);
    }

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);
    }
}

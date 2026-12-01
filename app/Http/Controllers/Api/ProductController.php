<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class ProductController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'List of products',
            'data' => Product::with('category')->orderByDesc('id')->get(),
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

    public function destroy(Product $product): JsonResponse
    {
        $product->delete();

        return response()->json([
            'success' => true,
            'message' => 'Product deleted successfully',
        ]);
    }
}

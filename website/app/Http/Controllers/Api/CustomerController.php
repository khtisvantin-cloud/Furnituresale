<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Customer::withCount('orders')->orderByDesc('id');

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('address', 'like', "%{$search}%");
            });
        }

        if ($request->filled('customer_type') && Schema::hasColumn('customers', 'customer_type')) {
            $query->where('customer_type', (string) $request->input('customer_type'));
        }

        return response()->json([
            'success' => true,
            'message' => 'List of customers',
            'data' => $query->paginate((int) $request->input('per_page', 20)),
        ]);
    }

    public function show(Customer $customer): JsonResponse
    {
        return response()->json([
            'success' => true,
            'message' => 'Customer details',
            'data' => $customer->load(['orders' => fn ($q) => $q->orderByDesc('id')->limit(20)]),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];

        if (Schema::hasColumn('customers', 'customer_type')) {
            $rules['customer_type'] = ['nullable', 'string', 'max:50'];
        }
        if (Schema::hasColumn('customers', 'map_or_telegram_link')) {
            $rules['map_or_telegram_link'] = ['nullable', 'string', 'max:255'];
        }

        $data = $request->validate($rules);
        $customer = Customer::create($data);

        return response()->json([
            'success' => true,
            'message' => 'Customer created successfully',
            'data' => $customer,
        ], 201);
    }

    public function update(Request $request, Customer $customer): JsonResponse
    {
        $rules = [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];

        if (Schema::hasColumn('customers', 'customer_type')) {
            $rules['customer_type'] = ['nullable', 'string', 'max:50'];
        }
        if (Schema::hasColumn('customers', 'map_or_telegram_link')) {
            $rules['map_or_telegram_link'] = ['nullable', 'string', 'max:255'];
        }

        $data = $request->validate($rules);
        $customer->update($data);

        return response()->json([
            'success' => true,
            'message' => 'Customer updated successfully',
            'data' => $customer->fresh(),
        ]);
    }

    public function destroy(Customer $customer): JsonResponse
    {
        $customer->delete();

        return response()->json([
            'success' => true,
            'message' => 'Customer deleted successfully',
        ]);
    }
}

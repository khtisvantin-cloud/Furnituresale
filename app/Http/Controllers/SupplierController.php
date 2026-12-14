<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class SupplierController extends Controller
{
    public function index(): View
    {
        return view('suppliers.index', [
            'suppliers' => Supplier::query()
                ->withCount('purchases')
                ->orderBy('name')
                ->paginate(20),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'redirect_to' => ['nullable', 'string', 'in:purchases.create'],
        ]);

        $supplier = Supplier::create([
            'name' => $data['name'],
            'contact_name' => $data['contact_name'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'address' => $data['address'] ?? null,
            'notes' => $data['notes'] ?? null,
        ]);

        if (($data['redirect_to'] ?? null) === 'purchases.create') {
            return redirect()->route('purchases.create', ['supplier_id' => $supplier->id])
                ->with('success', __('dashboard.sup_added_success'));
        }

        return redirect()->route('suppliers.index')->with('success', __('dashboard.sup_saved_success'));
    }

    public function edit(Supplier $supplier): View
    {
        return view('suppliers.index', [
            'suppliers' => Supplier::query()
                ->withCount('purchases')
                ->orderBy('name')
                ->paginate(20),
            'supplier' => $supplier,
        ]);
    }

    public function update(Request $request, Supplier $supplier): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'contact_name' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $supplier->update($data);

        return redirect()->route('suppliers.index')->with('success', __('dashboard.sup_updated_success'));
    }
}

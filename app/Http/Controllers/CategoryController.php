<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;

class CategoryController extends Controller
{
    // បង្ហាញបញ្ជី Categories ទាំងអស់
    public function index()
    {
        $categories = Category::withCount('products')->orderBy('name')->get();

        return view('categories.index', compact('categories'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $data['description'] = $data['description'] ?? '';
        $data['image'] = '';

        Category::create($data);

        return redirect()->route('categories.index')->with('success', __('dashboard.cat_created_success'));
    }

    public function edit(Category $category)
    {
        return view('categories.index', [
            'categories' => Category::withCount('products')->orderBy('name')->get(),
            'category' => $category,
        ]);
    }

    public function update(Request $request, Category $category)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:categories,name,'.$category->id],
            'description' => ['nullable', 'string', 'max:255'],
        ]);
        $data['description'] = $data['description'] ?? '';

        $category->update($data);

        return redirect()->route('categories.index')->with('success', __('dashboard.cat_updated_success'));
    }

    public function destroy(Category $category)
    {
        $category->delete();

        return redirect()->route('categories.index')->with('success', __('dashboard.cat_deleted_success'));
    }
}

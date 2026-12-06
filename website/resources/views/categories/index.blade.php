@extends('layouts.admin')

@section('page-title', 'Categories')

@section('content')
<div class="container-fluid px-0">
    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">
                    {{ isset($category) ? 'Edit category' : 'Add category' }}
                </div>
                <div class="card-body">
                    <form action="{{ isset($category) ? route('categories.update', $category) : route('categories.store') }}" method="POST">
                        @csrf
                        @if (isset($category))
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="name" class="form-label">Category name</label>
                            <input id="name" name="name" type="text" maxlength="255" required
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $category->name ?? '') }}" placeholder="e.g. Sofas">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea id="description" name="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      placeholder="Optional details">{{ old('description', $category->description ?? '') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                {{ isset($category) ? 'Update category' : 'Save category' }}
                            </button>
                            @if (isset($category))
                                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            @endif
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-8">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 fw-bold">Categories</div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Category</th>
                                    <th>Description</th>
                                    <th>Products</th>
                                    <th class="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($categories as $item)
                                    <tr>
                                        <td class="fw-semibold">{{ $item->name }}</td>
                                        <td>{{ $item->description ?: '—' }}</td>
                                        <td><span class="badge bg-info text-dark">{{ $item->products_count }}</span></td>
                                        <td class="text-end text-nowrap">
                                            <a href="{{ route('categories.edit', $item) }}" class="btn btn-sm btn-outline-primary">Edit</a>
                                            <form action="{{ route('categories.destroy', $item) }}" method="POST" class="d-inline"
                                                  onsubmit="return confirm('Delete this category? Products in it will become uncategorized.')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Delete</button>
                                            </form>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">No categories yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
@endsection

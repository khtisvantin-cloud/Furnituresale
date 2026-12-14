@extends('layouts.admin')

@section('page-title', __('dashboard.title_categories'))

@push('styles')
<style>
    .cat-card {
        background: #ffffff;
        border: 1px solid #e7e1d6 !important;
        border-radius: 16px;
        box-shadow: 0 4px 18px rgb(24 36 28 / 5%) !important;
    }

    .cat-card-header {
        background: #ffffff !important;
        border-bottom: 1px solid #f0ebe2;
        padding: 18px 22px;
        border-top-left-radius: 16px !important;
        border-top-right-radius: 16px !important;
    }

    .btn-cat-forest {
        background: #1e4433;
        color: #ffffff;
        border: 1.5px solid #1e4433;
        border-radius: 10px;
        padding: 9px 18px;
        font-weight: 600;
        font-size: 13.5px;
        transition: all .18s ease;
    }

    .btn-cat-forest:hover,
    .btn-cat-forest:focus-visible {
        background: #163527;
        border-color: #d9b574;
        color: #f9eed4;
    }

    .cat-count-pill {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        min-width: 30px;
        height: 24px;
        padding: 0 9px;
        border-radius: 999px;
        font-size: 12px;
        font-weight: 700;
        background: #eaf4ee;
        color: #1e4433;
        border: 1px solid #c7ddd0;
    }

    .btn-cat-edit {
        background: #f9f2e3;
        color: #1e4433;
        border: 1px solid #dec798;
        border-radius: 8px;
        font-weight: 600;
        font-size: 12.5px;
        padding: 4px 11px;
        text-decoration: none;
        transition: all .15s ease;
    }

    .btn-cat-edit:hover {
        background: #1e4433;
        border-color: #1e4433;
        color: #f9eed4;
    }

    .btn-cat-delete {
        background: #fff6f5;
        color: #b42318;
        border: 1px solid #f2c8c4;
        border-radius: 8px;
        font-weight: 600;
        font-size: 12.5px;
        padding: 4px 11px;
        transition: all .15s ease;
    }

    .btn-cat-delete:hover {
        background: #b42318;
        border-color: #b42318;
        color: #ffffff;
    }
</style>
@endpush

@section('content')
<div class="container-fluid px-0">
    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card cat-card border-0">
                <div class="card-header cat-card-header fw-bold d-flex align-items-center gap-2">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                          style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                          aria-hidden="true">
                        <i class="fa-solid {{ isset($category) ? 'fa-pen' : 'fa-folder-plus' }}"></i>
                    </span>
                    <span>{{ isset($category) ? __('dashboard.cat_edit_title') : __('dashboard.cat_add_title') }}</span>
                </div>
                <div class="card-body p-4">
                    <form action="{{ isset($category) ? route('categories.update', $category) : route('categories.store') }}" method="POST">
                        @csrf
                        @if (isset($category))
                            @method('PUT')
                        @endif

                        <div class="mb-3">
                            <label for="name" class="form-label small fw-semibold">{{ __('dashboard.cat_name_label') }}</label>
                            <input id="name" name="name" type="text" maxlength="255" required
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $category->name ?? '') }}" placeholder="{{ __('dashboard.cat_name_placeholder') }}">
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label small fw-semibold">{{ __('dashboard.cat_description_label') }}</label>
                            <textarea id="description" name="description" rows="3"
                                      class="form-control @error('description') is-invalid @enderror"
                                      placeholder="{{ __('dashboard.cat_description_placeholder') }}">{{ old('description', $category->description ?? '') }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-cat-forest">
                                <i class="fa-solid {{ isset($category) ? 'fa-floppy-disk' : 'fa-plus' }} me-1" aria-hidden="true"></i>
                                {{ isset($category) ? __('dashboard.cat_update_btn') : __('dashboard.cat_save_btn') }}
                            </button>
                            @if (isset($category))
                                <a href="{{ route('categories.index') }}" class="btn btn-outline-secondary" style="border-radius: 10px;">
                                    {{ __('dashboard.cancel') }}
                                </a>
                            @endif
                        </div>
                    </form>
                </div>
            </section>
        </div>

        <div class="col-lg-8">
            <section class="card cat-card border-0">
                <div class="card-header cat-card-header fw-bold d-flex justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-3"
                              style="width: 32px; height: 32px; background: #f4ead6; color: #1e4433;"
                              aria-hidden="true">
                            <i class="fa-solid fa-tags"></i>
                        </span>
                        <span>{{ __('dashboard.cat_list_title') }}</span>
                    </div>
                    <span class="badge rounded-pill bg-light text-secondary border px-3 py-1">
                        {{ __('dashboard.items_count', ['count' => number_format($categories->count())]) }}
                    </span>
                </div>
                <div class="card-body p-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('dashboard.cat_col_category') }}</th>
                                    <th>{{ __('dashboard.cat_col_description') }}</th>
                                    <th class="text-center">{{ __('dashboard.cat_col_products') }}</th>
                                    <th class="text-end">{{ __('dashboard.cat_col_actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($categories as $item)
                                    <tr>
                                        <td class="fw-semibold text-dark">{{ $item->name }}</td>
                                        <td class="text-secondary small">{{ $item->description ?: '—' }}</td>
                                        <td class="text-center">
                                            <span class="cat-count-pill">{{ $item->products_count }}</span>
                                        </td>
                                        <td class="text-end text-nowrap">
                                            <div class="d-inline-flex align-items-center gap-1">
                                                <a href="{{ route('categories.edit', $item) }}" class="btn btn-sm btn-cat-edit">
                                                    {{ __('dashboard.customer_edit') }}
                                                </a>
                                                <form action="{{ route('categories.destroy', $item) }}" method="POST" class="d-inline"
                                                      onsubmit="return confirm(@js(__('dashboard.cat_confirm_delete')))">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-cat-delete">
                                                        {{ __('dashboard.customer_delete') }}
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">{{ __('dashboard.cat_empty') }}</td>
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

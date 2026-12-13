@extends('layouts.admin')

@section('page-title', 'New Sale')

@section('content')
<form id="sale-form" action="{{ route('sales.store') }}" method="POST">
    @csrf
    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center gap-3 flex-wrap">
                    <h2 class="h5 mb-0 fw-bold">Product catalog</h2>
                    <span class="text-muted small"><span id="visible-product-count">{{ $products->count() }}</span> available product(s)</span>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <label for="product-search" class="form-label fw-semibold">Find a product</label>
                        <div class="input-group">
                            <span class="input-group-text bg-white text-muted">
                                <i class="fa-solid fa-barcode" aria-hidden="true"></i>
                            </span>
                            <input id="product-search"
                                   type="search"
                                   class="form-control"
                                   placeholder="{{ $hasBarcodeColumn ? 'Search by name, SKU, or scan barcode...' : 'Search products...' }}"
                                   autocomplete="off">
                        </div>
                        @if ($hasBarcodeColumn)
                            <div class="form-text">Scan a barcode and press Enter to add the product.</div>
                        @endif
                    </div>

                    <div id="product-catalog" class="row row-cols-1 row-cols-md-2 row-cols-xxl-3 g-3">
                        @forelse ($products as $product)
                            @php
                                $hasDiscount = ($hasDiscountColumn ?? false) && $product->hasDiscount();
                                $effectivePrice = $hasDiscount ? $product->effectivePrice() : number_format((float) $product->price, 2, '.', '');
                                $originalPrice = number_format((float) $product->price, 2, '.', '');
                                $statusLabel = $product->stockStatusLabel($hasReorderLevel ?? true);
                                $statusBadge = $product->stockStatusBadgeClass($hasReorderLevel ?? true);
                                $imageUrl = $product->imageUrl();
                            @endphp
                            <div class="col product-card"
                                 data-product-id="{{ $product->id }}"
                                 data-product-name="{{ $product->name }}"
                                 data-product-sku="{{ $product->displaySku() }}"
                                 data-product-barcode="{{ $product->barcode ?? '' }}"
                                 data-product-category="{{ $product->category?->name ?? 'Uncategorized' }}"
                                 data-product-description="{{ $product->description ?? '' }}"
                                 data-product-image="{{ $imageUrl ?? '' }}"
                                 data-product-status="{{ $statusLabel }}"
                                 data-price="{{ $effectivePrice }}"
                                 data-original-price="{{ $originalPrice }}"
                                 data-discount="{{ $hasDiscount ? $product->formattedDiscountPercent() : '0' }}"
                                 data-stock="{{ $product->stock }}">
                                <article class="card h-100 border shadow-xs">
                                    <div class="position-relative">
                                        @if ($imageUrl)
                                            <img src="{{ $imageUrl }}"
                                                 alt="{{ $product->name }}"
                                                 class="card-img-top"
                                                 style="height: 155px; object-fit: cover;"
                                                 onerror="this.classList.add('d-none'); this.nextElementSibling?.classList.remove('d-none'); this.nextElementSibling?.classList.add('d-flex');">
                                            <div class="d-none align-items-center justify-content-center"
                                                 style="height: 155px; background: #f4f1ea; color: #244b3a;"
                                                 aria-label="No image">
                                                <i class="fa-solid fa-couch fa-2x" aria-hidden="true"></i>
                                            </div>
                                        @else
                                            <div class="d-flex align-items-center justify-content-center"
                                                 style="height: 155px; background: #f4f1ea; color: #244b3a;"
                                                 aria-label="No image">
                                                <i class="fa-solid fa-couch fa-2x" aria-hidden="true"></i>
                                            </div>
                                        @endif

                                        <div class="position-absolute top-0 start-0 p-2 d-flex gap-1 flex-wrap">
                                            <span class="badge {{ $statusBadge }}">{{ $statusLabel }}</span>
                                            @if ($hasDiscount)
                                                <span class="badge bg-danger">-{{ $product->formattedDiscountPercent() }}% OFF</span>
                                            @endif
                                        </div>
                                    </div>

                                    <div class="card-body pb-2">
                                        <div class="d-flex justify-content-between align-items-center gap-1 small text-muted">
                                            <span class="text-truncate">{{ $product->category?->name ?? 'Uncategorized' }}</span>
                                            <span class="font-monospace">{{ $product->displaySku() }}</span>
                                        </div>
                                        <h3 class="h6 fw-semibold mt-1 mb-1">{{ $product->name }}</h3>
                                        @if ($hasBarcodeColumn && filled($product->barcode))
                                            <div class="small text-muted font-monospace mb-1">
                                                <i class="fa-solid fa-barcode me-1" aria-hidden="true"></i>{{ $product->barcode }}
                                            </div>
                                        @endif
                                        @if (filled($product->description))
                                            <p class="small text-muted text-truncate mb-2">{{ $product->description }}</p>
                                        @endif
                                        <div class="d-flex justify-content-between align-items-baseline mt-2">
                                            <div>
                                                <span class="fw-bold {{ $hasDiscount ? 'text-success' : 'text-primary' }}">
                                                    ${{ number_format((float) $effectivePrice, 2) }}
                                                </span>
                                                @if ($hasDiscount)
                                                    <del class="small text-muted ms-1">${{ number_format((float) $originalPrice, 2) }}</del>
                                                @endif
                                            </div>
                                            <span class="small text-muted">{{ $product->stock }} in stock</span>
                                        </div>
                                    </div>

                                    <div class="card-footer bg-white border-0 pt-0 d-flex gap-2">
                                        <button type="button" class="btn btn-outline-primary flex-grow-1 add-to-cart">
                                            <i class="fa-solid fa-cart-plus me-1"></i> Add to cart
                                        </button>
                                        <button type="button"
                                                class="btn btn-outline-secondary show-product-details"
                                                title="Product details"
                                                aria-label="Details for {{ $product->name }}">
                                            <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </article>
                            </div>
                        @empty
                            <div class="col-12">
                                <p class="text-center text-muted py-4 mb-0">No products are currently in stock.</p>
                            </div>
                        @endforelse
                    </div>

                    <p id="no-search-results" class="text-center text-muted py-4 d-none mb-0">No matching products found.</p>

                    <nav id="catalog-pagination-wrap" class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-4 d-none" aria-label="Catalog pagination">
                        <span id="catalog-page-info" class="small text-muted"></span>
                        <ul id="catalog-pagination" class="pagination pagination-sm mb-0"></ul>
                    </nav>
                </div>
            </section>
        </div>

        <div class="col-xl-4">
            <section class="card border-0 shadow-sm mb-4" id="cart-section">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                    <h2 class="h5 mb-0 fw-bold">Cart</h2>
                    <span class="badge bg-primary" style="background:#244b3a !important;"><span id="cart-count">0</span> item(s)</span>
                </div>
                <div class="card-body">
                    <div id="cart-message" class="alert alert-warning d-none" role="alert" aria-live="polite"></div>
                    <p id="cart-empty" class="text-center text-muted py-3 mb-0">Add products to start a sale.</p>
                    <div id="cart-items" class="vstack gap-3"></div>
                    <div id="sale-items"></div>
                    <template id="cart-item-template">
                        <div class="d-flex justify-content-between align-items-start gap-2 border-bottom pb-3" data-product-id="">
                            <div class="min-w-0">
                                <div class="cart-item-name fw-semibold text-break"></div>
                                <div class="small text-muted">
                                    <span class="cart-item-price"></span> each
                                    <span class="cart-item-discount badge bg-danger-subtle text-danger ms-1 d-none"></span>
                                </div>
                                <div class="btn-group btn-group-sm mt-2" role="group" aria-label="Change quantity">
                                    <button type="button" class="btn btn-outline-secondary" data-action="decrease" aria-label="Decrease quantity">−</button>
                                    <span class="btn btn-outline-secondary cart-item-quantity" aria-live="polite"></span>
                                    <button type="button" class="btn btn-outline-secondary" data-action="increase" aria-label="Increase quantity">+</button>
                                </div>
                            </div>
                            <div class="text-end text-nowrap">
                                <div class="cart-item-total fw-semibold"></div>
                                <button type="button" class="btn btn-link btn-sm text-danger p-0 mt-2" data-action="remove">Remove</button>
                            </div>
                        </div>
                    </template>
                    <div id="cart-savings-row" class="d-flex justify-content-between text-success small pt-2 d-none">
                        <span>Product discounts</span>
                        <strong id="cart-savings">-$0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between border-top pt-3 mt-3">
                        <span class="fw-semibold">Total</span>
                        <strong id="sale-total">$0.00</strong>
                    </div>
                </div>
            </section>

            <section class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3"><h2 class="h5 mb-0 fw-bold">Customer &amp; Payment</h2></div>
                <div class="card-body">
                    @if (($customers ?? collect())->isNotEmpty())
                        @php
                            $selectedCustomerId = (string) old('customer_id', $selectedCustomer?->id ?? '');
                        @endphp
                        <div class="mb-3">
                            <label for="customer_id" class="form-label">Saved customer (optional)</label>
                            <select id="customer_id" name="customer_id" class="form-select">
                                <option value="">Walk-in / Enter name manually</option>
                                @foreach ($customers as $customerOption)
                                    <option value="{{ $customerOption->id }}"
                                            data-customer-name="{{ $customerOption->name }}"
                                            @selected($selectedCustomerId === (string) $customerOption->id)>
                                        {{ $customerOption->name }}{{ $customerOption->phone ? ' ('.$customerOption->phone.')' : '' }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="mb-3">
                        <label for="customer_name" class="form-label">Customer name (optional)</label>
                        <input id="customer_name" name="customer_name" type="text" maxlength="255"
                               value="{{ old('customer_name', ($selectedCustomer ?? null)?->name ?? '') }}" placeholder="Walk-in customer" class="form-control">
                    </div>
                    <div class="mb-3">
                        <label for="payment_method" class="form-label">Payment method</label>
                        <select id="payment_method" name="payment_method" class="form-select" required>
                            <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                            <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                            <option value="bank_transfer" @selected(old('payment_method') === 'bank_transfer')>Bank transfer</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label for="amount_paid" class="form-label">Amount paid (USD)</label>
                        <input id="amount_paid" name="amount_paid" type="number" min="0" max="99999999.99" step="0.01"
                               value="{{ old('amount_paid', '') }}" class="form-control">
                        <div class="form-text">Defaults to the full total. Change it for a partial or unpaid sale.</div>
                    </div>
                    <button type="submit" class="btn btn-primary w-100" style="background:#244b3a;border-color:#244b3a;">
                        <i class="fa-solid fa-credit-card me-1"></i> Complete sale and process payment
                    </button>
                    <a href="{{ route('sales.index') }}" class="btn btn-link w-100 mt-2">Cancel</a>
                </div>
            </section>
        </div>
    </div>
</form>

<!-- Quick Product Details Modal -->
<div class="modal fade" id="posProductDetailModal" tabindex="-1" aria-labelledby="posModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h3 class="modal-title h5 fw-bold" id="posModalTitle">Product details</h3>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="posModalImgWrap" class="mb-3 text-center"></div>
                <div class="d-flex flex-wrap gap-2 mb-2">
                    <span id="posModalCategory" class="badge bg-light text-dark border"></span>
                    <span id="posModalStatus" class="badge bg-success"></span>
                </div>
                <div class="row g-2 small mb-3">
                    <div class="col-6"><strong>SKU:</strong> <span id="posModalSku" class="font-monospace"></span></div>
                    <div class="col-6"><strong>Barcode:</strong> <span id="posModalBarcode" class="font-monospace"></span></div>
                    <div class="col-6"><strong>Price:</strong> <span id="posModalPrice" class="fw-bold text-success"></span></div>
                    <div class="col-6"><strong>Stock:</strong> <span id="posModalStock"></span></div>
                </div>
                <p id="posModalDescription" class="small text-secondary mb-0"></p>
            </div>
            <div class="modal-footer">
                <a id="posModalFullLink" href="#" class="btn btn-outline-secondary btn-sm me-auto">Open full page</a>
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        const PAGE_SIZE = 12;
        const form = document.getElementById('sale-form');
        const search = document.getElementById('product-search');
        const productCards = Array.from(document.querySelectorAll('.product-card'));
        const cartItems = document.getElementById('cart-items');
        const cartTemplate = document.getElementById('cart-item-template');
        const hiddenItems = document.getElementById('sale-items');
        const amountPaidInput = document.getElementById('amount_paid');
        const paginationWrap = document.getElementById('catalog-pagination-wrap');
        const paginationList = document.getElementById('catalog-pagination');
        const pageInfo = document.getElementById('catalog-page-info');
        const visibleCountEl = document.getElementById('visible-product-count');
        const cart = new Map();
        let currentPage = 1;
        let matchedCards = [...productCards];
        let paymentAmountManuallyChanged = @json(old('amount_paid') !== null);
        const detailRouteTemplate = @json(route('showroom.show', ['id' => '__ID__']));

        const products = new Map(productCards.map(function (card) {
            return [card.dataset.productId, {
                id: card.dataset.productId,
                name: card.dataset.productName,
                sku: card.dataset.productSku || '',
                barcode: card.dataset.productBarcode || '',
                price: Number(card.dataset.price),
                originalPrice: Number(card.dataset.originalPrice || card.dataset.price),
                discount: Number(card.dataset.discount || 0),
                stock: Number(card.dataset.stock),
            }];
        }));

        const productsByCode = new Map();
        products.forEach(function (product) {
            if (product.barcode !== '') {
                productsByCode.set(product.barcode.toLocaleLowerCase(), product);
            }
            if (product.sku !== '') {
                productsByCode.set(product.sku.toLocaleLowerCase(), product);
            }
        });

        function showCartMessage(message) {
            const element = document.getElementById('cart-message');
            element.textContent = message;
            element.classList.remove('d-none');
        }

        function hideCartMessage() {
            const element = document.getElementById('cart-message');
            element.textContent = '';
            element.classList.add('d-none');
        }

        function addProduct(productId) {
            const product = products.get(productId);
            const currentQuantity = cart.get(productId)?.quantity || 0;

            if (!product || currentQuantity >= product.stock) {
                showCartMessage('The cart quantity cannot exceed the available stock.');
                return;
            }

            cart.set(productId, {
                ...product,
                quantity: currentQuantity + 1,
            });
            hideCartMessage();
            renderCart();
        }

        function renderCart() {
            cartItems.replaceChildren();
            hiddenItems.replaceChildren();

            let total = 0;
            let savings = 0;
            let itemCount = 0;
            let index = 0;

            cart.forEach(function (item) {
                const row = cartTemplate.content.firstElementChild.cloneNode(true);
                row.dataset.productId = item.id;
                row.querySelector('.cart-item-name').textContent = item.name;
                row.querySelector('.cart-item-price').textContent = '$' + item.price.toFixed(2);
                const discountBadge = row.querySelector('.cart-item-discount');
                if (item.discount > 0 && discountBadge) {
                    discountBadge.textContent = '-' + item.discount + '%';
                    discountBadge.classList.remove('d-none');
                }
                row.querySelector('.cart-item-quantity').textContent = String(item.quantity);
                row.querySelector('.cart-item-total').textContent = '$' + (item.price * item.quantity).toFixed(2);
                row.querySelector('[data-action="decrease"]').disabled = item.quantity <= 1;
                row.querySelector('[data-action="increase"]').disabled = item.quantity >= item.stock;
                cartItems.append(row);

                const productId = document.createElement('input');
                productId.type = 'hidden';
                productId.name = 'items[' + index + '][product_id]';
                productId.value = item.id;
                hiddenItems.append(productId);

                const quantity = document.createElement('input');
                quantity.type = 'hidden';
                quantity.name = 'items[' + index + '][quantity]';
                quantity.value = String(item.quantity);
                hiddenItems.append(quantity);

                total += item.price * item.quantity;
                savings += Math.max(0, (item.originalPrice - item.price) * item.quantity);
                itemCount += item.quantity;
                index++;
            });

            document.getElementById('cart-empty').classList.toggle('d-none', cart.size > 0);
            document.getElementById('cart-count').textContent = String(itemCount);
            document.getElementById('sale-total').textContent = '$' + total.toFixed(2);

            const savingsRow = document.getElementById('cart-savings-row');
            const savingsEl = document.getElementById('cart-savings');
            if (savingsRow && savingsEl) {
                savingsRow.classList.toggle('d-none', savings <= 0);
                savingsEl.textContent = '-$' + savings.toFixed(2);
            }

            if (!paymentAmountManuallyChanged) {
                amountPaidInput.value = total.toFixed(2);
            }
        }

        function renderCatalogPage() {
            const totalMatched = matchedCards.length;
            const totalPages = Math.max(1, Math.ceil(totalMatched / PAGE_SIZE));
            if (currentPage > totalPages) {
                currentPage = totalPages;
            }

            const startIdx = (currentPage - 1) * PAGE_SIZE;
            const endIdx = startIdx + PAGE_SIZE;
            const visibleSet = new Set(matchedCards.slice(startIdx, endIdx));

            productCards.forEach(function (card) {
                card.classList.toggle('d-none', !visibleSet.has(card));
            });

            if (visibleCountEl) {
                visibleCountEl.textContent = String(totalMatched);
            }

            document.getElementById('no-search-results').classList.toggle(
                'd-none',
                totalMatched > 0 || productCards.length === 0
            );

            if (!paginationWrap || !paginationList || !pageInfo) {
                return;
            }

            if (totalMatched <= PAGE_SIZE) {
                paginationWrap.classList.add('d-none');
                paginationList.replaceChildren();
                return;
            }

            paginationWrap.classList.remove('d-none');
            pageInfo.textContent = 'Showing ' + (startIdx + 1) + '–' + Math.min(endIdx, totalMatched) + ' of ' + totalMatched;
            paginationList.replaceChildren();

            for (let page = 1; page <= totalPages; page++) {
                const li = document.createElement('li');
                li.className = 'page-item' + (page === currentPage ? ' active' : '');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'page-link';
                btn.textContent = String(page);
                btn.addEventListener('click', function () {
                    currentPage = page;
                    renderCatalogPage();
                });
                li.append(btn);
                paginationList.append(li);
            }
        }

        document.getElementById('product-catalog').addEventListener('click', function (event) {
            const addButton = event.target.closest('.add-to-cart');
            if (addButton) {
                addProduct(addButton.closest('.product-card').dataset.productId);
                return;
            }

            const detailButton = event.target.closest('.show-product-details');
            if (detailButton && typeof bootstrap !== 'undefined') {
                const card = detailButton.closest('.product-card');
                document.getElementById('posModalTitle').textContent = card.dataset.productName;
                document.getElementById('posModalCategory').textContent = card.dataset.productCategory;
                document.getElementById('posModalStatus').textContent = card.dataset.productStatus;
                document.getElementById('posModalSku').textContent = card.dataset.productSku || '—';
                document.getElementById('posModalBarcode').textContent = card.dataset.productBarcode || '—';
                document.getElementById('posModalPrice').textContent = '$' + Number(card.dataset.price).toFixed(2);
                document.getElementById('posModalStock').textContent = card.dataset.stock + ' units';
                document.getElementById('posModalDescription').textContent = card.dataset.productDescription || 'No detailed description provided.';
                document.getElementById('posModalFullLink').href = detailRouteTemplate.replace('__ID__', card.dataset.productId);

                const imgWrap = document.getElementById('posModalImgWrap');
                imgWrap.replaceChildren();
                if (card.dataset.productImage) {
                    const img = document.createElement('img');
                    img.src = card.dataset.productImage;
                    img.alt = card.dataset.productName;
                    img.className = 'rounded-3 border w-100';
                    img.style.maxHeight = '200px';
                    img.style.objectFit = 'cover';
                    img.onerror = function () { img.remove(); };
                    imgWrap.append(img);
                }

                bootstrap.Modal.getOrCreateInstance(document.getElementById('posProductDetailModal')).show();
            }
        });

        cartItems.addEventListener('click', function (event) {
            const button = event.target.closest('[data-action]');
            const row = button?.closest('[data-product-id]');
            if (!button || !row) {
                return;
            }

            const productId = row.dataset.productId;
            const item = cart.get(productId);
            if (!item) {
                return;
            }

            if (button.dataset.action === 'remove') {
                cart.delete(productId);
            } else if (button.dataset.action === 'increase') {
                addProduct(productId);
                return;
            } else if (button.dataset.action === 'decrease' && item.quantity > 1) {
                cart.set(productId, { ...item, quantity: item.quantity - 1 });
                hideCartMessage();
            }

            renderCart();
        });

        search.addEventListener('input', function () {
            const query = search.value.trim().toLocaleLowerCase();
            currentPage = 1;
            matchedCards = productCards.filter(function (card) {
                return card.dataset.productName.toLocaleLowerCase().includes(query)
                    || (card.dataset.productBarcode || '').toLocaleLowerCase().includes(query)
                    || (card.dataset.productSku || '').toLocaleLowerCase().includes(query);
            });
            renderCatalogPage();
        });

        search.addEventListener('keydown', function (event) {
            if (event.key !== 'Enter') {
                return;
            }

            event.preventDefault();
            const product = productsByCode.get(search.value.trim().toLocaleLowerCase());
            if (!product) {
                return;
            }

            addProduct(product.id);
            search.value = '';
            search.dispatchEvent(new Event('input', { bubbles: true }));
        });

        const customerSelect = document.getElementById('customer_id');
        const customerNameInput = document.getElementById('customer_name');
        if (customerSelect && customerNameInput) {
            customerSelect.addEventListener('change', function () {
                const selectedOption = customerSelect.options[customerSelect.selectedIndex];
                const chosenName = selectedOption?.dataset?.customerName || '';
                customerNameInput.value = chosenName;
            });
        }

        amountPaidInput.addEventListener('input', function () {
            paymentAmountManuallyChanged = true;
        });

        form.addEventListener('submit', function (event) {
            if (cart.size === 0) {
                event.preventDefault();
                showCartMessage('Add at least one product before completing the sale.');
                document.getElementById('cart-section').scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        });

        @foreach (old('items', []) as $item)
            if (products.has(String(@json($item['product_id'] ?? '')))) {
                const productId = String(@json($item['product_id'] ?? ''));
                const quantity = Math.min(Number(@json($item['quantity'] ?? 1)) || 1, products.get(productId).stock);
                for (let count = 0; count < quantity; count++) {
                    addProduct(productId);
                }
            }
        @endforeach

        const selectedProductId = @json((string) ($selectedProductId ?? ''));
        if (cart.size === 0 && selectedProductId && products.has(selectedProductId)) {
            addProduct(selectedProductId);
        }

        renderCatalogPage();
        renderCart();
    })();
</script>
@endpush

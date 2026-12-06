package com.example.salesfurniture.ui.pos

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.CashierShift
import com.example.salesfurniture.data.model.Category
import com.example.salesfurniture.data.model.Customer
import com.example.salesfurniture.data.model.Order
import com.example.salesfurniture.data.model.OrderItem
import com.example.salesfurniture.data.model.Product
import com.example.salesfurniture.data.repository.AppRepository
import com.example.salesfurniture.domain.CurrencyFormatter
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import java.math.BigDecimal
import java.util.ArrayList

data class CartItem(
    val product: Product,
    var quantity: Int
) {
    val subtotal: BigDecimal
        get() = product.price.multiply(BigDecimal.valueOf(quantity.toLong()))
}

data class PosUiState(
    val categories: List<Category> = emptyList(),
    val products: List<Product> = emptyList(),
    val filteredProducts: List<Product> = emptyList(),
    val customers: List<Customer> = emptyList(),
    val selectedCategory: Category? = null,
    val searchQuery: String = "",
    val cartItems: List<CartItem> = emptyList(),
    val selectedCustomer: Customer? = null,
    val activeShift: CashierShift? = null,
    val showBarcodeScanner: Boolean = false,
    val showCustomerDialog: Boolean = false,
    val showAddCustomerDialog: Boolean = false,
    val showCheckoutDialog: Boolean = false,
    val showShiftGateDialog: Boolean = false,
    val newCustomerName: String = "",
    val newCustomerPhone: String = "",
    val newCustomerEmail: String = "",
    val newCustomerAddress: String = "",
    val isPartialPayment: Boolean = false,
    val paymentAmountInput: String = "",
    val selectedPaymentMethod: String = "CASH",
    val paymentReferenceInput: String = "",
    val isLoading: Boolean = false,
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val lastCompletedOrder: Order? = null
) {
    val cartSubtotal: BigDecimal
        get() {
            var sum = BigDecimal.ZERO
            for (item in cartItems) {
                sum = sum.add(item.subtotal)
            }
            return sum
        }

    val cartTotalItemCount: Int
        get() = cartItems.sumOf { it.quantity }
}

class PosViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(PosUiState())
    val uiState: StateFlow<PosUiState> = _uiState.asStateFlow()

    init {
        loadData()
    }

    fun loadData() {
        val cats = repository.categories
        val prods = repository.products
        val custs = repository.customers
        val shift = repository.activeShift

        val defaultCustomer = _uiState.value.selectedCustomer
            ?: if (custs.isNotEmpty()) custs[0] else Customer("", "Walk-in Customer", "", "", "")

        _uiState.value = _uiState.value.copy(
            categories = cats,
            products = prods,
            filteredProducts = prods,
            customers = custs,
            selectedCustomer = defaultCustomer,
            activeShift = shift
        )
        filterProducts()

        repository.refreshCategories(object : AppRepository.RepositoryCallback<List<Category>> {
            override fun onSuccess(result: List<Category>) {
                _uiState.value = _uiState.value.copy(categories = result)
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })

        repository.refreshProducts(object : AppRepository.RepositoryCallback<List<Product>> {
            override fun onSuccess(result: List<Product>) {
                _uiState.value = _uiState.value.copy(products = result, errorMessage = "")
                filterProducts()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(errorMessage = message)
            }
        })

        repository.refreshCustomers(object : AppRepository.RepositoryCallback<List<Customer>> {
            override fun onSuccess(result: List<Customer>) {
                val selected = _uiState.value.selectedCustomer?.takeIf { it.id.isNotEmpty() }
                    ?: result.firstOrNull()
                    ?: Customer("", "Walk-in Customer", "", "", "")
                _uiState.value = _uiState.value.copy(customers = result, selectedCustomer = selected)
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })

        repository.refreshActiveShift(object : AppRepository.RepositoryCallback<CashierShift> {
            override fun onSuccess(result: CashierShift?) {
                _uiState.value = _uiState.value.copy(activeShift = result)
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })
    }

    fun onSearchQueryChanged(query: String) {
        _uiState.value = _uiState.value.copy(searchQuery = query)
        filterProducts()
    }

    fun onCategorySelected(category: Category?) {
        _uiState.value = _uiState.value.copy(selectedCategory = category)
        filterProducts()
    }

    private fun filterProducts() {
        val query = _uiState.value.searchQuery.lowercase().trim()
        val cat = _uiState.value.selectedCategory

        val filtered = _uiState.value.products.filter { p ->
            val matchesCat = (cat == null || p.categoryId == cat.id)
            val matchesQuery = query.isEmpty() ||
                    p.name.lowercase().contains(query) ||
                    p.sku.lowercase().contains(query) ||
                    (p.barcode != null && p.barcode.lowercase().contains(query))
            matchesCat && matchesQuery
        }

        _uiState.value = _uiState.value.copy(filteredProducts = filtered)
    }

    fun addToCart(product: Product, quantity: Int = 1) {
        val currentShift = repository.activeShift
        if (currentShift == null || !currentShift.isOpen) {
            _uiState.value = _uiState.value.copy(showShiftGateDialog = true)
            return
        }

        val addQty = quantity.coerceAtLeast(1)
        val items = _uiState.value.cartItems.toMutableList()
        val index = items.indexOfFirst { it.product.id == product.id }

        if (index >= 0) {
            val existing = items[index]
            if (existing.quantity + addQty > product.stockQuantity) {
                _uiState.value = _uiState.value.copy(errorMessage = "Cannot exceed available stock (${product.stockQuantity})")
                return
            }
            items[index] = existing.copy(quantity = existing.quantity + addQty)
        } else {
            if (addQty > product.stockQuantity) {
                _uiState.value = _uiState.value.copy(errorMessage = "Item is out of stock or exceeds available stock (${product.stockQuantity}).")
                return
            }
            items.add(CartItem(product, addQty))
        }

        _uiState.value = _uiState.value.copy(cartItems = items, errorMessage = "")
    }

    fun updateCartQuantity(productId: String, change: Int) {
        val items = _uiState.value.cartItems.toMutableList()
        val index = items.indexOfFirst { it.product.id == productId }
        if (index >= 0) {
            val item = items[index]
            val newQty = item.quantity + change
            if (newQty <= 0) {
                items.removeAt(index)
            } else {
                if (newQty > item.product.stockQuantity) {
                    _uiState.value = _uiState.value.copy(errorMessage = "Cannot exceed available stock (${item.product.stockQuantity})")
                    return
                }
                items[index] = item.copy(quantity = newQty)
            }
            _uiState.value = _uiState.value.copy(cartItems = items, errorMessage = "")
        }
    }

    fun clearCart() {
        _uiState.value = _uiState.value.copy(cartItems = emptyList(), errorMessage = "")
    }

    fun onBarcodeScanned(barcode: String) {
        val code = barcode.trim()
        if (code.isEmpty()) return

        val product = repository.getProductByBarcode(code)
            ?: _uiState.value.products.firstOrNull { p ->
                (p.barcode != null && p.barcode.trim().equals(code, ignoreCase = true)) ||
                        (p.sku != null && p.sku.trim().equals(code, ignoreCase = true))
            }

        if (product != null) {
            addToCart(product)
        } else {
            _uiState.value = _uiState.value.copy(errorMessage = "No product found with barcode or SKU: $code")
        }
    }

    fun setBarcodeScannerVisible(visible: Boolean) { _uiState.value = _uiState.value.copy(showBarcodeScanner = visible) }
    fun setCustomerDialogVisible(visible: Boolean) { _uiState.value = _uiState.value.copy(showCustomerDialog = visible) }
    fun selectCustomer(customer: Customer) { _uiState.value = _uiState.value.copy(selectedCustomer = customer, showCustomerDialog = false) }
    fun setAddCustomerDialogVisible(visible: Boolean) {
        _uiState.value = _uiState.value.copy(showAddCustomerDialog = visible, newCustomerName = "", newCustomerPhone = "", newCustomerEmail = "", newCustomerAddress = "")
    }
    fun onNewCustomerNameChanged(v: String) { _uiState.value = _uiState.value.copy(newCustomerName = v) }
    fun onNewCustomerPhoneChanged(v: String) { _uiState.value = _uiState.value.copy(newCustomerPhone = v) }
    fun onNewCustomerEmailChanged(v: String) { _uiState.value = _uiState.value.copy(newCustomerEmail = v) }
    fun onNewCustomerAddressChanged(v: String) { _uiState.value = _uiState.value.copy(newCustomerAddress = v) }

    fun addQuickCustomer() {
        val customer = Customer("", _uiState.value.newCustomerName, _uiState.value.newCustomerPhone, _uiState.value.newCustomerEmail, _uiState.value.newCustomerAddress)
        repository.addCustomer(customer, object : AppRepository.RepositoryCallback<Customer> {
            override fun onSuccess(result: Customer) {
                _uiState.value = _uiState.value.copy(
                    customers = repository.customers,
                    selectedCustomer = result,
                    showAddCustomerDialog = false,
                    showCustomerDialog = false
                )
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun startCheckout() {
        val shift = repository.activeShift
        if (shift == null || !shift.isOpen) {
            _uiState.value = _uiState.value.copy(showShiftGateDialog = true)
            return
        }
        if (_uiState.value.cartItems.isEmpty()) {
            _uiState.value = _uiState.value.copy(errorMessage = "Cart is empty. Select products first.")
            return
        }
        val total = _uiState.value.cartSubtotal
        _uiState.value = _uiState.value.copy(
            showCheckoutDialog = true,
            isPartialPayment = false,
            paymentAmountInput = total.toPlainString(),
            selectedPaymentMethod = "CASH",
            paymentReferenceInput = "",
            errorMessage = "",
            fieldErrors = emptyMap()
        )
    }

    fun setCheckoutDialogVisible(visible: Boolean) { _uiState.value = _uiState.value.copy(showCheckoutDialog = visible) }
    fun setShiftGateDialogVisible(visible: Boolean) { _uiState.value = _uiState.value.copy(showShiftGateDialog = visible) }
    fun onIsPartialPaymentChanged(isPartial: Boolean) {
        val total = _uiState.value.cartSubtotal
        val initialInput = if (isPartial) total.multiply(BigDecimal("0.30")).toPlainString() else total.toPlainString()
        _uiState.value = _uiState.value.copy(isPartialPayment = isPartial, paymentAmountInput = initialInput)
    }
    fun onPaymentAmountChanged(v: String) { _uiState.value = _uiState.value.copy(paymentAmountInput = v) }
    fun onPaymentMethodChanged(v: String) { _uiState.value = _uiState.value.copy(selectedPaymentMethod = v) }
    fun onPaymentReferenceChanged(v: String) { _uiState.value = _uiState.value.copy(paymentReferenceInput = v) }

    fun processCheckout() {
        val cart = _uiState.value.cartItems
        val cust = _uiState.value.selectedCustomer
        val total = _uiState.value.cartSubtotal
        val paymentAmount = CurrencyFormatter.parseOrZero(_uiState.value.paymentAmountInput)
        val method = _uiState.value.selectedPaymentMethod
        val ref = _uiState.value.paymentReferenceInput

        if (paymentAmount.compareTo(BigDecimal.ZERO) <= 0) {
            _uiState.value = _uiState.value.copy(errorMessage = "Payment amount must be greater than 0.")
            return
        }
        if (paymentAmount.compareTo(total) > 0) {
            _uiState.value = _uiState.value.copy(errorMessage = "Payment amount cannot exceed total sale amount.")
            return
        }

        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        val orderItems = ArrayList<OrderItem>()
        for (ci in cart) {
            orderItems.add(OrderItem(ci.product.id, ci.product.name, ci.product.price, ci.quantity))
        }
        val orderNumber = "ORD-" + System.currentTimeMillis().toString().takeLast(7)
        val order = Order(orderNumber, cust?.id ?: "", cust?.name ?: "Walk-in Customer", repository.activeShift?.id ?: "", total, total, paymentAmount, "", orderItems)

        repository.createOrder(order, paymentAmount, method, ref, object : AppRepository.RepositoryCallback<Order> {
            override fun onSuccess(result: Order) {
                _uiState.value = _uiState.value.copy(isLoading = false, showCheckoutDialog = false, cartItems = emptyList(), lastCompletedOrder = result)
                loadData()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun dismissLastCompletedOrder() { _uiState.value = _uiState.value.copy(lastCompletedOrder = null) }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return PosViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

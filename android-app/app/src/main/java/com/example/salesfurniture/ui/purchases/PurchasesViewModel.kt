package com.example.salesfurniture.ui.purchases

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.Product
import com.example.salesfurniture.data.model.Purchase
import com.example.salesfurniture.data.model.PurchaseItem
import com.example.salesfurniture.data.model.StockMovement
import com.example.salesfurniture.data.model.Supplier
import com.example.salesfurniture.data.repository.AppRepository
import com.example.salesfurniture.domain.CurrencyFormatter
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import java.math.BigDecimal

data class PurchaseFormItem(
    val product: Product,
    var quantity: Int,
    var unitCost: BigDecimal
) {
    val subtotal: BigDecimal
        get() = unitCost.multiply(BigDecimal.valueOf(quantity.toLong()))
}

data class PurchasesUiState(
    val suppliers: List<Supplier> = emptyList(),
    val stockMovements: List<StockMovement> = emptyList(),
    val products: List<Product> = emptyList(),
    val selectedTab: Int = 0,
    val selectedSupplier: Supplier? = null,
    val purchaseItems: List<PurchaseFormItem> = emptyList(),
    val showSupplierPicker: Boolean = false,
    val showProductPicker: Boolean = false,
    val showAddSupplierDialog: Boolean = false,
    val newSupplierName: String = "",
    val newSupplierContact: String = "",
    val newSupplierPhone: String = "",
    val newSupplierEmail: String = "",
    val isLoading: Boolean = false,
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val successMessage: String = ""
) {
    val totalPurchaseCost: BigDecimal
        get() {
            var sum = BigDecimal.ZERO
            for (item in purchaseItems) sum = sum.add(item.subtotal)
            return sum
        }
}

class PurchasesViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(PurchasesUiState())
    val uiState: StateFlow<PurchasesUiState> = _uiState.asStateFlow()

    init {
        loadData()
    }

    fun loadData() {
        val sups = repository.suppliers
        val defaultSup = _uiState.value.selectedSupplier ?: sups.firstOrNull()
        _uiState.value = _uiState.value.copy(suppliers = sups, stockMovements = repository.stockMovements, products = repository.products, selectedSupplier = defaultSup)

        repository.refreshSuppliers(object : AppRepository.RepositoryCallback<List<Supplier>> {
            override fun onSuccess(result: List<Supplier>) {
                _uiState.value = _uiState.value.copy(suppliers = result, selectedSupplier = _uiState.value.selectedSupplier ?: result.firstOrNull())
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })
        repository.refreshStockMovements(object : AppRepository.RepositoryCallback<List<StockMovement>> {
            override fun onSuccess(result: List<StockMovement>) { _uiState.value = _uiState.value.copy(stockMovements = result) }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })
        repository.refreshProducts(object : AppRepository.RepositoryCallback<List<Product>> {
            override fun onSuccess(result: List<Product>) { _uiState.value = _uiState.value.copy(products = result) }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })
    }

    fun setSelectedTab(tab: Int) { _uiState.value = _uiState.value.copy(selectedTab = tab); loadData() }
    fun selectSupplier(supplier: Supplier) { _uiState.value = _uiState.value.copy(selectedSupplier = supplier, showSupplierPicker = false) }
    fun setShowSupplierPicker(v: Boolean) { _uiState.value = _uiState.value.copy(showSupplierPicker = v) }
    fun setShowProductPicker(v: Boolean) { _uiState.value = _uiState.value.copy(showProductPicker = v) }

    fun addProductToPurchase(product: Product) {
        val current = _uiState.value.purchaseItems.toMutableList()
        val index = current.indexOfFirst { it.product.id == product.id }
        if (index >= 0) {
            current[index] = current[index].copy(quantity = current[index].quantity + 1)
        } else {
            val defaultCost = product.price.multiply(BigDecimal("0.60")).setScale(2, java.math.RoundingMode.HALF_UP)
            current.add(PurchaseFormItem(product, 1, defaultCost))
        }
        _uiState.value = _uiState.value.copy(purchaseItems = current, showProductPicker = false)
    }

    fun updatePurchaseItemQuantity(productId: String, delta: Int) {
        val current = _uiState.value.purchaseItems.toMutableList()
        val index = current.indexOfFirst { it.product.id == productId }
        if (index >= 0) {
            val nextQty = current[index].quantity + delta
            if (nextQty <= 0) {
                current.removeAt(index)
            } else {
                current[index] = current[index].copy(quantity = nextQty)
            }
            _uiState.value = _uiState.value.copy(purchaseItems = current)
        }
    }

    fun dismissSuccessMessage() {
        _uiState.value = _uiState.value.copy(successMessage = "")
    }

    fun submitPurchase() {
        val sup = _uiState.value.selectedSupplier ?: return
        val items = _uiState.value.purchaseItems
        if (items.isEmpty()) {
            _uiState.value = _uiState.value.copy(errorMessage = "Please add at least one furniture item to receive.")
            return
        }
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        val pItems = items.map { PurchaseItem(it.product.id, it.product.name, it.quantity, it.unitCost) }
        val purchase = Purchase("PO-" + System.currentTimeMillis().toString().takeLast(6), sup.id, sup.name, "COMPLETED", _uiState.value.totalPurchaseCost, "", pItems)
        repository.receivePurchase(purchase, object : AppRepository.RepositoryCallback<Purchase> {
            override fun onSuccess(result: Purchase) {
                _uiState.value = _uiState.value.copy(isLoading = false, purchaseItems = emptyList(), successMessage = "Purchase order ${result.id} received!")
                loadData()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun showAddSupplierDialog(v: Boolean) { _uiState.value = _uiState.value.copy(showAddSupplierDialog = v, newSupplierName = "", newSupplierContact = "", newSupplierPhone = "", newSupplierEmail = "", errorMessage = "") }
    fun onSupplierNameChanged(v: String) { _uiState.value = _uiState.value.copy(newSupplierName = v) }
    fun onSupplierContactChanged(v: String) { _uiState.value = _uiState.value.copy(newSupplierContact = v) }
    fun onSupplierPhoneChanged(v: String) { _uiState.value = _uiState.value.copy(newSupplierPhone = v) }
    fun onSupplierEmailChanged(v: String) { _uiState.value = _uiState.value.copy(newSupplierEmail = v) }

    fun addSupplier() {
        val s = Supplier("", _uiState.value.newSupplierName, _uiState.value.newSupplierContact, _uiState.value.newSupplierPhone, _uiState.value.newSupplierEmail)
        repository.addSupplier(s, object : AppRepository.RepositoryCallback<Supplier> {
            override fun onSuccess(result: Supplier) {
                _uiState.value = _uiState.value.copy(showAddSupplierDialog = false, selectedSupplier = result, successMessage = "Supplier '${result.name}' added.")
                loadData()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return PurchasesViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

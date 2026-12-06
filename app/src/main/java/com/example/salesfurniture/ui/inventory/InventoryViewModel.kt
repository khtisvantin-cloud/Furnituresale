package com.example.salesfurniture.ui.inventory

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.Category
import com.example.salesfurniture.data.model.Product
import com.example.salesfurniture.data.repository.AppRepository
import com.example.salesfurniture.domain.CurrencyFormatter
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

data class InventoryUiState(
    val products: List<Product> = emptyList(),
    val filteredProducts: List<Product> = emptyList(),
    val categories: List<Category> = emptyList(),
    val searchQuery: String = "",
    val selectedCategoryFilter: Category? = null,
    val isOnlyLowStockFilter: Boolean = false,
    val isAdmin: Boolean = false,
    val showProductFormDialog: Boolean = false,
    val editingProduct: Product? = null,
    val formName: String = "",
    val formSku: String = "",
    val formBarcode: String = "",
    val formPrice: String = "",
    val formStock: String = "10",
    val formReorderLevel: String = "3",
    val formCategoryId: String = "",
    val formImageUrl: String = "",
    val showBarcodeScannerInForm: Boolean = false,
    val showAddCategoryDialog: Boolean = false,
    val newCategoryName: String = "",
    val isLoading: Boolean = false,
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val successMessage: String = ""
)

class InventoryViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(InventoryUiState())
    val uiState: StateFlow<InventoryUiState> = _uiState.asStateFlow()

    init {
        loadData()
    }

    fun loadData() {
        val user = repository.sessionManager.user
        val isAdmin = user != null && user.isAdmin
        _uiState.value = _uiState.value.copy(products = repository.products, categories = repository.categories, isAdmin = isAdmin)
        filterProducts()

        repository.refreshCategories(object : AppRepository.RepositoryCallback<List<Category>> {
            override fun onSuccess(result: List<Category>) { _uiState.value = _uiState.value.copy(categories = result) }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })
        repository.refreshProducts(object : AppRepository.RepositoryCallback<List<Product>> {
            override fun onSuccess(result: List<Product>) {
                _uiState.value = _uiState.value.copy(products = result, isLoading = false)
                filterProducts()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message)
            }
        })
    }

    fun onSearchQueryChanged(q: String) { _uiState.value = _uiState.value.copy(searchQuery = q); filterProducts() }
    fun onCategoryFilterSelected(cat: Category?) { _uiState.value = _uiState.value.copy(selectedCategoryFilter = cat); filterProducts() }
    fun toggleLowStockFilter() { _uiState.value = _uiState.value.copy(isOnlyLowStockFilter = !_uiState.value.isOnlyLowStockFilter); filterProducts() }

    private fun filterProducts() {
        val query = _uiState.value.searchQuery.lowercase().trim()
        val cat = _uiState.value.selectedCategoryFilter
        val lowStockOnly = _uiState.value.isOnlyLowStockFilter
        val filtered = _uiState.value.products.filter { p ->
            val matchesCat = (cat == null || p.categoryId == cat.id)
            val matchesLowStock = !lowStockOnly || p.isLowStock
            val matchesQuery = query.isEmpty() || p.name.lowercase().contains(query) || p.sku.lowercase().contains(query) || (p.barcode != null && p.barcode.lowercase().contains(query))
            matchesCat && matchesLowStock && matchesQuery
        }
        _uiState.value = _uiState.value.copy(filteredProducts = filtered)
    }

    fun openProductForm(product: Product?) {
        val defaultCatId = _uiState.value.categories.firstOrNull()?.id ?: ""
        if (product != null) {
            _uiState.value = _uiState.value.copy(
                showProductFormDialog = true, editingProduct = product, formName = product.name, formSku = product.sku,
                formBarcode = product.barcode ?: "", formPrice = product.price.toPlainString(), formStock = product.stockQuantity.toString(),
                formReorderLevel = product.reorderLevel.toString(), formCategoryId = product.categoryId ?: defaultCatId,
                formImageUrl = product.imageUrl ?: "", errorMessage = "", fieldErrors = emptyMap()
            )
        } else {
            _uiState.value = _uiState.value.copy(
                showProductFormDialog = true, editingProduct = null, formName = "",
                formSku = "SKU-" + System.currentTimeMillis().toString().takeLast(6),
                formBarcode = "890" + System.currentTimeMillis().toString().takeLast(9),
                formPrice = "199.99", formStock = "10", formReorderLevel = "3", formCategoryId = defaultCatId,
                formImageUrl = "", errorMessage = "", fieldErrors = emptyMap()
            )
        }
    }

    fun dismissProductForm() { _uiState.value = _uiState.value.copy(showProductFormDialog = false) }
    fun setBarcodeScannerInFormVisible(v: Boolean) { _uiState.value = _uiState.value.copy(showBarcodeScannerInForm = v) }
    fun onBarcodeScannedForForm(barcode: String) { _uiState.value = _uiState.value.copy(formBarcode = barcode, showBarcodeScannerInForm = false) }
    fun onFormNameChanged(v: String) { _uiState.value = _uiState.value.copy(formName = v) }
    fun onFormSkuChanged(v: String) { _uiState.value = _uiState.value.copy(formSku = v) }
    fun onFormBarcodeChanged(v: String) { _uiState.value = _uiState.value.copy(formBarcode = v) }
    fun onFormPriceChanged(v: String) { _uiState.value = _uiState.value.copy(formPrice = v) }
    fun onFormStockChanged(v: String) { _uiState.value = _uiState.value.copy(formStock = v) }
    fun onFormReorderLevelChanged(v: String) { _uiState.value = _uiState.value.copy(formReorderLevel = v) }
    fun onFormCategoryIdChanged(v: String) { _uiState.value = _uiState.value.copy(formCategoryId = v) }

    fun saveProduct() {
        val editing = _uiState.value.editingProduct
        val catObj = _uiState.value.categories.find { it.id == _uiState.value.formCategoryId }
        val p = Product(
            editing?.id ?: "", _uiState.value.formCategoryId, catObj?.name ?: "Furniture",
            _uiState.value.formName, _uiState.value.formSku, _uiState.value.formBarcode,
            CurrencyFormatter.parseOrZero(_uiState.value.formPrice), _uiState.value.formStock.toIntOrNull() ?: 0,
            _uiState.value.formReorderLevel.toIntOrNull() ?: 2, _uiState.value.formImageUrl
        )
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        repository.saveProduct(p, object : AppRepository.RepositoryCallback<Product> {
            override fun onSuccess(result: Product) {
                _uiState.value = _uiState.value.copy(isLoading = false, showProductFormDialog = false, successMessage = "Furniture product '${result.name}' saved.")
                loadData()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun showAddCategoryDialog(v: Boolean) { _uiState.value = _uiState.value.copy(showAddCategoryDialog = v, newCategoryName = "", errorMessage = "") }
    fun onNewCategoryNameChanged(v: String) { _uiState.value = _uiState.value.copy(newCategoryName = v) }
    fun addCategory() {
        repository.addCategory(_uiState.value.newCategoryName, object : AppRepository.RepositoryCallback<Category> {
            override fun onSuccess(result: Category) {
                _uiState.value = _uiState.value.copy(showAddCategoryDialog = false, successMessage = "Category '${result.name}' created.")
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
            return InventoryViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

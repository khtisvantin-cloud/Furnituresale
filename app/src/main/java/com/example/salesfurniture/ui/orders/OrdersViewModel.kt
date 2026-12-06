package com.example.salesfurniture.ui.orders

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.Order
import com.example.salesfurniture.data.model.OrderReturn
import com.example.salesfurniture.data.model.OrderReturnItem
import com.example.salesfurniture.data.repository.AppRepository
import com.example.salesfurniture.domain.CurrencyFormatter
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import java.math.BigDecimal

data class OrdersUiState(
    val orders: List<Order> = emptyList(),
    val filteredOrders: List<Order> = emptyList(),
    val selectedStatusFilter: String = "ALL",
    val searchQuery: String = "",
    val selectedOrder: Order? = null,
    val showRecordPaymentDialog: Boolean = false,
    val paymentAmountInput: String = "",
    val selectedPaymentMethod: String = "CASH",
    val paymentReferenceInput: String = "",
    val showProcessReturnDialog: Boolean = false,
    val returnReasonInput: String = "",
    val returnItemStates: Map<String, Int> = emptyMap(),
    val isLoading: Boolean = false,
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val successMessage: String = ""
)

class OrdersViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(OrdersUiState())
    val uiState: StateFlow<OrdersUiState> = _uiState.asStateFlow()

    init {
        loadOrders()
    }

    fun loadOrders() {
        val list = repository.orders
        _uiState.value = _uiState.value.copy(orders = list, isLoading = true)
        filterOrders()

        repository.refreshOrders(object : AppRepository.RepositoryCallback<List<Order>> {
            override fun onSuccess(result: List<Order>) {
                val currentSelected = _uiState.value.selectedOrder?.let { sel ->
                    result.find { it.orderNumber == sel.orderNumber }
                }
                _uiState.value = _uiState.value.copy(orders = result, selectedOrder = currentSelected, isLoading = false)
                filterOrders()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message)
            }
        })
    }

    fun onSearchQueryChanged(q: String) { _uiState.value = _uiState.value.copy(searchQuery = q); filterOrders() }
    fun onStatusFilterChanged(status: String) { _uiState.value = _uiState.value.copy(selectedStatusFilter = status); filterOrders() }

    private fun filterOrders() {
        val query = _uiState.value.searchQuery.lowercase().trim()
        val status = _uiState.value.selectedStatusFilter
        val filtered = _uiState.value.orders.filter { o ->
            val matchesStatus = when (status) {
                "PAID" -> o.status.equals("PAID", ignoreCase = true)
                "PARTIAL" -> o.status.equals("PARTIAL", ignoreCase = true) || o.balanceDue.compareTo(BigDecimal.ZERO) > 0
                "RETURNED" -> o.status.equals("RETURNED", ignoreCase = true)
                else -> true
            }
            val matchesQuery = query.isEmpty() || o.orderNumber.lowercase().contains(query) || (o.customerName != null && o.customerName.lowercase().contains(query))
            matchesStatus && matchesQuery
        }
        _uiState.value = _uiState.value.copy(filteredOrders = filtered)
    }

    fun selectOrder(order: Order?) { _uiState.value = _uiState.value.copy(selectedOrder = order) }
    fun showRecordPaymentDialog(show: Boolean) {
        val order = _uiState.value.selectedOrder
        _uiState.value = _uiState.value.copy(showRecordPaymentDialog = show, paymentAmountInput = order?.balanceDue?.toPlainString() ?: "", selectedPaymentMethod = "CASH", paymentReferenceInput = "", errorMessage = "", fieldErrors = emptyMap())
    }
    fun onPaymentAmountChanged(v: String) { _uiState.value = _uiState.value.copy(paymentAmountInput = v) }
    fun onPaymentMethodChanged(v: String) { _uiState.value = _uiState.value.copy(selectedPaymentMethod = v) }
    fun onPaymentReferenceChanged(v: String) { _uiState.value = _uiState.value.copy(paymentReferenceInput = v) }

    fun submitPayment() {
        val order = _uiState.value.selectedOrder ?: return
        val amount = CurrencyFormatter.parseOrZero(_uiState.value.paymentAmountInput)
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        repository.recordOrderPayment(order.orderNumber, amount, _uiState.value.selectedPaymentMethod, _uiState.value.paymentReferenceInput, object : AppRepository.RepositoryCallback<Order> {
            override fun onSuccess(result: Order) {
                _uiState.value = _uiState.value.copy(isLoading = false, showRecordPaymentDialog = false, selectedOrder = result, successMessage = "Payment of ${CurrencyFormatter.format(amount)} recorded successfully.")
                loadOrders()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun showProcessReturnDialog(show: Boolean) {
        val map = mutableMapOf<String, Int>()
        _uiState.value.selectedOrder?.items?.forEach { map[it.productId] = 0 }
        _uiState.value = _uiState.value.copy(showProcessReturnDialog = show, returnReasonInput = "", returnItemStates = map, errorMessage = "", fieldErrors = emptyMap())
    }
    fun onReturnReasonChanged(v: String) { _uiState.value = _uiState.value.copy(returnReasonInput = v) }
    fun updateReturnQuantity(productId: String, change: Int) {
        val order = _uiState.value.selectedOrder ?: return
        val currentMap = _uiState.value.returnItemStates.toMutableMap()
        val orderItem = order.items.find { it.productId == productId } ?: return
        currentMap[productId] = ((currentMap[productId] ?: 0) + change).coerceIn(0, orderItem.quantity)
        _uiState.value = _uiState.value.copy(returnItemStates = currentMap)
    }

    fun submitReturn() {
        val order = _uiState.value.selectedOrder ?: return
        val returnItems = mutableListOf<OrderReturnItem>()
        for (item in order.items) {
            val qty = _uiState.value.returnItemStates[item.productId] ?: 0
            if (qty > 0) returnItems.add(OrderReturnItem("", "", item.id, item.productId, item.productName, qty, item.unitPrice))
        }
        if (returnItems.isEmpty()) {
            _uiState.value = _uiState.value.copy(errorMessage = "Please select at least one item quantity to return.")
            return
        }
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        repository.processOrderReturn(order.orderNumber, _uiState.value.returnReasonInput, returnItems, object : AppRepository.RepositoryCallback<OrderReturn> {
            override fun onSuccess(result: OrderReturn) {
                _uiState.value = _uiState.value.copy(isLoading = false, showProcessReturnDialog = false, successMessage = "Return processed. Refund: ${CurrencyFormatter.format(result.refundAmount)}")
                loadOrders()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return OrdersViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

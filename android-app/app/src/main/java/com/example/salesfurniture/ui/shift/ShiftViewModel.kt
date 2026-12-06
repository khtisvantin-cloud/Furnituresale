package com.example.salesfurniture.ui.shift

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.CashierShift
import com.example.salesfurniture.data.repository.AppRepository
import com.example.salesfurniture.domain.CurrencyFormatter
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

data class ShiftUiState(
    val activeShift: CashierShift? = null,
    val isLoading: Boolean = false,
    val showOpenShiftDialog: Boolean = false,
    val showCloseShiftDialog: Boolean = false,
    val openingCashInput: String = "100.00",
    val closingCashInput: String = "",
    val discrepancyNoteInput: String = "",
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val successMessage: String = ""
)

class ShiftViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(ShiftUiState())
    val uiState: StateFlow<ShiftUiState> = _uiState.asStateFlow()

    init {
        refreshShift()
    }

    fun refreshShift() {
        val shift = repository.activeShift
        _uiState.value = _uiState.value.copy(
            activeShift = shift,
            closingCashInput = shift?.expectedCash?.toPlainString() ?: "",
            isLoading = true
        )

        repository.refreshActiveShift(object : AppRepository.RepositoryCallback<CashierShift> {
            override fun onSuccess(result: CashierShift?) {
                _uiState.value = _uiState.value.copy(
                    activeShift = result,
                    closingCashInput = result?.expectedCash?.toPlainString() ?: "",
                    isLoading = false
                )
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message)
            }
        })
    }

    fun showOpenShiftDialog(show: Boolean) { _uiState.value = _uiState.value.copy(showOpenShiftDialog = show, errorMessage = "", fieldErrors = emptyMap()) }
    fun showCloseShiftDialog(show: Boolean) {
        val shift = repository.activeShift
        _uiState.value = _uiState.value.copy(showCloseShiftDialog = show, closingCashInput = shift?.expectedCash?.toPlainString() ?: "", discrepancyNoteInput = "", errorMessage = "", fieldErrors = emptyMap())
    }
    fun onOpeningCashChanged(value: String) { _uiState.value = _uiState.value.copy(openingCashInput = value, errorMessage = "", fieldErrors = emptyMap()) }
    fun onClosingCashChanged(value: String) { _uiState.value = _uiState.value.copy(closingCashInput = value, errorMessage = "", fieldErrors = emptyMap()) }
    fun onDiscrepancyNoteChanged(value: String) { _uiState.value = _uiState.value.copy(discrepancyNoteInput = value, errorMessage = "", fieldErrors = emptyMap()) }

    fun openShift() {
        val openingAmount = CurrencyFormatter.parseOrZero(_uiState.value.openingCashInput)
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        repository.openShift(openingAmount, object : AppRepository.RepositoryCallback<CashierShift> {
            override fun onSuccess(result: CashierShift) {
                _uiState.value = _uiState.value.copy(isLoading = false, showOpenShiftDialog = false, activeShift = result, successMessage = "Shift opened successfully with " + CurrencyFormatter.format(result.openingCash))
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun closeShift() {
        val countedAmount = CurrencyFormatter.parseOrZero(_uiState.value.closingCashInput)
        val note = _uiState.value.discrepancyNoteInput
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())
        repository.closeShift(countedAmount, note, object : AppRepository.RepositoryCallback<CashierShift> {
            override fun onSuccess(result: CashierShift) {
                _uiState.value = _uiState.value.copy(isLoading = false, showCloseShiftDialog = false, activeShift = null, successMessage = "Shift closed successfully.")
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun dismissSuccessMessage() { _uiState.value = _uiState.value.copy(successMessage = "") }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return ShiftViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

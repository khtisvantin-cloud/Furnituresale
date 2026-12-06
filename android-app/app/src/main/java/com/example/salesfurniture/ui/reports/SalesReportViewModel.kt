package com.example.salesfurniture.ui.reports

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.SalesReport
import com.example.salesfurniture.data.repository.AppRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

data class ReportUiState(
    val selectedRange: String = "THIS_MONTH",
    val report: SalesReport? = null,
    val isLoading: Boolean = false,
    val errorMessage: String = ""
)

class SalesReportViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(ReportUiState())
    val uiState: StateFlow<ReportUiState> = _uiState.asStateFlow()

    init {
        loadReport()
    }

    fun loadReport() {
        val rep = repository.getSalesReport(_uiState.value.selectedRange)
        _uiState.value = _uiState.value.copy(report = rep, isLoading = true, errorMessage = "")

        repository.refreshSalesReport(_uiState.value.selectedRange, object : AppRepository.RepositoryCallback<SalesReport> {
            override fun onSuccess(result: SalesReport) {
                _uiState.value = _uiState.value.copy(report = result, isLoading = false)
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message)
            }
        })
    }

    fun selectRange(range: String) {
        _uiState.value = _uiState.value.copy(selectedRange = range)
        loadReport()
    }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return SalesReportViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

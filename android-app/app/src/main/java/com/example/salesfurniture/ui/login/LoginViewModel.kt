package com.example.salesfurniture.ui.login

import android.content.Context
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.User
import com.example.salesfurniture.data.repository.AppRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow

data class LoginUiState(
    val email: String = "admin@gmail.com",
    val password: String = "",
    val isLoading: Boolean = false,
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val isLoggedIn: Boolean = false,
    val currentUser: User? = null,
    // Admin 2FA state
    val requiresTwoFactor: Boolean = false,
    val challengeToken: String = "",
    val maskedEmail: String = "",
    val twoFactorCode: String = "",
    val twoFactorInfoMessage: String = "",
    val debugTwoFactorCode: String = "",
    val hasTotp: Boolean = false
)

class LoginViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(LoginUiState())
    val uiState: StateFlow<LoginUiState> = _uiState.asStateFlow()

    init {
        checkSession()
        if (repository.sessionManager.isLoggedIn) {
            repository.refreshProfile(object : AppRepository.RepositoryCallback<User> {
                override fun onSuccess(result: User) {
                    _uiState.value = _uiState.value.copy(isLoggedIn = true, currentUser = result)
                }
                override fun onError(message: String, fieldErrors: Map<String, String>) {}
            })
        }
    }

    fun checkSession() {
        val user = repository.sessionManager.user
        if (repository.sessionManager.isLoggedIn && user != null) {
            _uiState.value = _uiState.value.copy(
                isLoggedIn = true,
                currentUser = user,
                requiresTwoFactor = false,
                challengeToken = "",
                twoFactorCode = "",
                debugTwoFactorCode = ""
            )
        }
    }

    fun onEmailChanged(email: String) {
        _uiState.value = _uiState.value.copy(email = email, errorMessage = "", fieldErrors = emptyMap())
    }

    fun onPasswordChanged(password: String) {
        _uiState.value = _uiState.value.copy(password = password, errorMessage = "", fieldErrors = emptyMap())
    }

    fun onTwoFactorCodeChanged(code: String) {
        _uiState.value = _uiState.value.copy(
            twoFactorCode = code.take(16),
            errorMessage = "",
            fieldErrors = emptyMap()
        )
    }

    fun login() {
        val email = _uiState.value.email
        val password = _uiState.value.password

        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())

        repository.login(email, password, object : AppRepository.LoginCallback {
            override fun onSuccess(result: User) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    isLoggedIn = true,
                    currentUser = result,
                    requiresTwoFactor = false
                )
            }

            override fun onTwoFactorRequired(
                challengeToken: String,
                maskedEmail: String,
                message: String,
                debugCode: String,
                hasTotp: Boolean
            ) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    requiresTwoFactor = true,
                    challengeToken = challengeToken,
                    maskedEmail = maskedEmail,
                    twoFactorCode = "",
                    twoFactorInfoMessage = message,
                    debugTwoFactorCode = debugCode,
                    hasTotp = hasTotp,
                    errorMessage = "",
                    fieldErrors = emptyMap()
                )
            }

            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    errorMessage = message,
                    fieldErrors = fieldErrors
                )
            }
        })
    }

    fun verifyTwoFactor() {
        val token = _uiState.value.challengeToken
        val code = _uiState.value.twoFactorCode
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())

        repository.verifyTwoFactor(token, code, object : AppRepository.RepositoryCallback<User> {
            override fun onSuccess(result: User) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    isLoggedIn = true,
                    currentUser = result,
                    requiresTwoFactor = false,
                    challengeToken = "",
                    twoFactorCode = "",
                    debugTwoFactorCode = ""
                )
            }

            override fun onError(message: String, fieldErrors: Map<String, String>) {
                val lower = message.lowercase()
                val sessionExpired = lower.contains("expired") || lower.contains("too many")
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    requiresTwoFactor = !sessionExpired,
                    challengeToken = if (sessionExpired) "" else _uiState.value.challengeToken,
                    errorMessage = message,
                    fieldErrors = fieldErrors
                )
            }
        })
    }

    fun resendTwoFactorCode() {
        val token = _uiState.value.challengeToken
        if (token.isEmpty()) return
        _uiState.value = _uiState.value.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap())

        repository.resendTwoFactor(token, object : AppRepository.LoginCallback {
            override fun onSuccess(user: User) {}

            override fun onTwoFactorRequired(
                challengeToken: String,
                maskedEmail: String,
                message: String,
                debugCode: String,
                hasTotp: Boolean
            ) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    challengeToken = challengeToken,
                    maskedEmail = if (maskedEmail.isNotEmpty()) maskedEmail else _uiState.value.maskedEmail,
                    twoFactorInfoMessage = message,
                    debugTwoFactorCode = debugCode,
                    errorMessage = ""
                )
            }

            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false,
                    errorMessage = message,
                    fieldErrors = fieldErrors
                )
            }
        })
    }

    fun cancelTwoFactor() {
        _uiState.value = _uiState.value.copy(
            requiresTwoFactor = false,
            challengeToken = "",
            twoFactorCode = "",
            twoFactorInfoMessage = "",
            debugTwoFactorCode = "",
            errorMessage = "",
            fieldErrors = emptyMap()
        )
    }

    fun logout() {
        repository.logout()
        _uiState.value = LoginUiState()
    }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return LoginViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

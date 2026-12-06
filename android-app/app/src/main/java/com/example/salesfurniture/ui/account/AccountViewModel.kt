package com.example.salesfurniture.ui.account

import android.content.Context
import android.graphics.Bitmap
import android.graphics.BitmapFactory
import android.net.Uri
import androidx.lifecycle.ViewModel
import androidx.lifecycle.ViewModelProvider
import com.example.salesfurniture.data.model.User
import com.example.salesfurniture.data.repository.AppRepository
import kotlinx.coroutines.flow.MutableStateFlow
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.asStateFlow
import java.io.File
import java.io.FileOutputStream

data class AccountUiState(
    val currentUser: User? = null,
    val isAdmin: Boolean = false,
    val selectedTab: Int = 0,
    val profileName: String = "",
    val profileEmail: String = "",
    val selectedAvatarUri: Uri? = null,
    val selectedAvatarFile: File? = null,
    val removeAvatar: Boolean = false,
    val currentPassword: String = "",
    val newPassword: String = "",
    val confirmPassword: String = "",
    val users: List<User> = emptyList(),
    val filteredUsers: List<User> = emptyList(),
    val searchQuery: String = "",
    val roleFilter: String = "ALL",
    val showUserFormDialog: Boolean = false,
    val editingUser: User? = null,
    val formName: String = "",
    val formEmail: String = "",
    val formPassword: String = "",
    val formRole: String = "cashier",
    val deletingUser: User? = null,
    val isLoading: Boolean = false,
    val errorMessage: String = "",
    val fieldErrors: Map<String, String> = emptyMap(),
    val successMessage: String = ""
)

class AccountViewModel(private val repository: AppRepository) : ViewModel() {

    private val _uiState = MutableStateFlow(AccountUiState())
    val uiState: StateFlow<AccountUiState> = _uiState.asStateFlow()

    init {
        loadData()
    }

    fun loadData(onProfileSynced: (() -> Unit)? = null) {
        val cachedUser = repository.sessionManager.user
        val isAdmin = cachedUser != null && cachedUser.isAdmin
        _uiState.value = _uiState.value.copy(
            currentUser = cachedUser, isAdmin = isAdmin,
            profileName = cachedUser?.name ?: "", profileEmail = cachedUser?.email ?: "",
            users = repository.users
        )
        filterUsers()

        repository.refreshProfile(object : AppRepository.RepositoryCallback<User> {
            override fun onSuccess(result: User) {
                _uiState.value = _uiState.value.copy(
                    currentUser = result, isAdmin = result.isAdmin,
                    profileName = result.name ?: "", profileEmail = result.email ?: "",
                    selectedAvatarUri = null, selectedAvatarFile = null, removeAvatar = false
                )
                onProfileSynced?.invoke()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {}
        })

        if (isAdmin) refreshAccounts()
    }

    fun refreshAccounts() {
        repository.refreshUsers(object : AppRepository.RepositoryCallback<List<User>> {
            override fun onSuccess(result: List<User>) { _uiState.value = _uiState.value.copy(users = result); filterUsers() }
            override fun onError(message: String, fieldErrors: Map<String, String>) { _uiState.value = _uiState.value.copy(errorMessage = message) }
        })
    }

    fun setSelectedTab(tab: Int) {
        _uiState.value = _uiState.value.copy(selectedTab = tab, errorMessage = "", fieldErrors = emptyMap(), successMessage = "")
        if (tab == 1 && _uiState.value.isAdmin) refreshAccounts()
    }

    fun onProfileNameChanged(v: String) { _uiState.value = _uiState.value.copy(profileName = v, errorMessage = "", fieldErrors = emptyMap()) }
    fun onProfileEmailChanged(v: String) { _uiState.value = _uiState.value.copy(profileEmail = v, errorMessage = "", fieldErrors = emptyMap()) }
    fun onAvatarPicked(context: Context, uri: Uri?, onProfileUpdated: () -> Unit) {
        if (uri == null) return
        val file = copyAndCompressAvatarToCache(context, uri)
        _uiState.value = _uiState.value.copy(selectedAvatarUri = uri, selectedAvatarFile = file, removeAvatar = false)
        if (file != null) {
            saveProfile(onProfileUpdated)
        }
    }

    fun onRemoveAvatar(onProfileUpdated: () -> Unit) {
        _uiState.value = _uiState.value.copy(selectedAvatarUri = null, selectedAvatarFile = null, removeAvatar = true)
        saveProfile(onProfileUpdated)
    }

    fun saveProfile(onProfileUpdated: () -> Unit) {
        val state = _uiState.value
        _uiState.value = state.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap(), successMessage = "")
        repository.updateProfile(state.profileName, state.profileEmail, state.selectedAvatarFile, state.removeAvatar, object : AppRepository.RepositoryCallback<User> {
            override fun onSuccess(result: User) {
                _uiState.value = _uiState.value.copy(
                    isLoading = false, currentUser = result, profileName = result.name ?: "", profileEmail = result.email ?: "",
                    selectedAvatarUri = null, selectedAvatarFile = null, removeAvatar = false, successMessage = "Profile updated successfully."
                )
                onProfileUpdated()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun onCurrentPasswordChanged(v: String) { _uiState.value = _uiState.value.copy(currentPassword = v, errorMessage = "", fieldErrors = emptyMap()) }
    fun onNewPasswordChanged(v: String) { _uiState.value = _uiState.value.copy(newPassword = v, errorMessage = "", fieldErrors = emptyMap()) }
    fun onConfirmPasswordChanged(v: String) { _uiState.value = _uiState.value.copy(confirmPassword = v, errorMessage = "", fieldErrors = emptyMap()) }

    fun updatePassword() {
        val state = _uiState.value
        _uiState.value = state.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap(), successMessage = "")
        repository.updatePassword(state.currentPassword, state.newPassword, state.confirmPassword, object : AppRepository.RepositoryCallback<String> {
            override fun onSuccess(result: String) {
                _uiState.value = _uiState.value.copy(isLoading = false, currentPassword = "", newPassword = "", confirmPassword = "", successMessage = result)
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun onSearchQueryChanged(q: String) { _uiState.value = _uiState.value.copy(searchQuery = q); filterUsers() }
    fun onRoleFilterChanged(role: String) { _uiState.value = _uiState.value.copy(roleFilter = role); filterUsers() }

    private fun filterUsers() {
        val query = _uiState.value.searchQuery.lowercase().trim()
        val role = _uiState.value.roleFilter
        val filtered = _uiState.value.users.filter { u ->
            val matchesRole = role == "ALL" || u.role.equals(role, ignoreCase = true)
            val matchesQuery = query.isEmpty() || (u.name != null && u.name.lowercase().contains(query)) || (u.email != null && u.email.lowercase().contains(query))
            matchesRole && matchesQuery
        }
        _uiState.value = _uiState.value.copy(filteredUsers = filtered)
    }

    fun openUserForm(user: User?) {
        _uiState.value = _uiState.value.copy(
            showUserFormDialog = true, editingUser = user, formName = user?.name ?: "", formEmail = user?.email ?: "",
            formPassword = "", formRole = user?.role?.lowercase() ?: "cashier", errorMessage = "", fieldErrors = emptyMap()
        )
    }
    fun dismissUserForm() { _uiState.value = _uiState.value.copy(showUserFormDialog = false, editingUser = null) }
    fun onFormNameChanged(v: String) { _uiState.value = _uiState.value.copy(formName = v) }
    fun onFormEmailChanged(v: String) { _uiState.value = _uiState.value.copy(formEmail = v) }
    fun onFormPasswordChanged(v: String) { _uiState.value = _uiState.value.copy(formPassword = v) }
    fun onFormRoleChanged(v: String) { _uiState.value = _uiState.value.copy(formRole = v) }

    fun saveUser(onSelfUpdated: () -> Unit) {
        val state = _uiState.value
        val editing = state.editingUser
        _uiState.value = state.copy(isLoading = true, errorMessage = "", fieldErrors = emptyMap(), successMessage = "")
        if (editing == null) {
            repository.createUser(state.formName, state.formEmail, state.formPassword, state.formRole, object : AppRepository.RepositoryCallback<User> {
                override fun onSuccess(result: User) {
                    _uiState.value = _uiState.value.copy(isLoading = false, showUserFormDialog = false, successMessage = "Account '${result.name}' created.")
                    refreshAccounts()
                }
                override fun onError(message: String, fieldErrors: Map<String, String>) {
                    _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
                }
            })
        } else {
            repository.updateUser(editing.id, state.formName, state.formEmail, state.formPassword, state.formRole, object : AppRepository.RepositoryCallback<User> {
                override fun onSuccess(result: User) {
                    val isSelf = state.currentUser?.id == result.id
                    _uiState.value = _uiState.value.copy(
                        isLoading = false, showUserFormDialog = false, editingUser = null,
                        currentUser = if (isSelf) result else _uiState.value.currentUser,
                        profileName = if (isSelf) result.name ?: "" else _uiState.value.profileName,
                        profileEmail = if (isSelf) result.email ?: "" else _uiState.value.profileEmail,
                        successMessage = "Account '${result.name}' updated."
                    )
                    if (isSelf) onSelfUpdated()
                    refreshAccounts()
                }
                override fun onError(message: String, fieldErrors: Map<String, String>) {
                    _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
                }
            })
        }
    }

    fun confirmDeleteUser(user: User?) { _uiState.value = _uiState.value.copy(deletingUser = user) }
    fun deleteUserConfirmed() {
        val target = _uiState.value.deletingUser ?: return
        _uiState.value = _uiState.value.copy(isLoading = true, deletingUser = null, errorMessage = "", successMessage = "")
        repository.deleteUser(target.id, object : AppRepository.RepositoryCallback<Boolean> {
            override fun onSuccess(result: Boolean) {
                _uiState.value = _uiState.value.copy(isLoading = false, successMessage = "Account '${target.name}' deleted.")
                refreshAccounts()
            }
            override fun onError(message: String, fieldErrors: Map<String, String>) {
                _uiState.value = _uiState.value.copy(isLoading = false, errorMessage = message, fieldErrors = fieldErrors)
            }
        })
    }

    fun dismissMessages() { _uiState.value = _uiState.value.copy(successMessage = "", errorMessage = "", fieldErrors = emptyMap()) }

    private fun copyAndCompressAvatarToCache(context: Context, uri: Uri): File? {
        return try {
            val rawBitmap = context.contentResolver.openInputStream(uri)?.use { BitmapFactory.decodeStream(it) }
                ?: return null
            val maxDim = 512
            val scale = minOf(1f, maxDim.toFloat() / maxOf(rawBitmap.width, rawBitmap.height).toFloat())
            val finalBitmap = if (scale < 1f) {
                Bitmap.createScaledBitmap(
                    rawBitmap,
                    (rawBitmap.width * scale).toInt().coerceAtLeast(1),
                    (rawBitmap.height * scale).toInt().coerceAtLeast(1),
                    true
                )
            } else {
                rawBitmap
            }
            val outFile = File(context.cacheDir, "avatar_${System.currentTimeMillis()}.jpg")
            FileOutputStream(outFile).use { fos ->
                finalBitmap.compress(Bitmap.CompressFormat.JPEG, 88, fos)
            }
            if (finalBitmap !== rawBitmap) rawBitmap.recycle()
            outFile
        } catch (_: Exception) {
            null
        }
    }

    class Factory(private val context: Context) : ViewModelProvider.Factory {
        @Suppress("UNCHECKED_CAST")
        override fun <T : ViewModel> create(modelClass: Class<T>): T {
            return AccountViewModel(AppRepository.getInstance(context)) as T
        }
    }
}

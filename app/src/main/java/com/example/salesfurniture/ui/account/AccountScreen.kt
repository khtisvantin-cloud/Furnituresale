package com.example.salesfurniture.ui.account

import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ArrowBack
import androidx.compose.material.icons.automirrored.filled.ExitToApp
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.input.PasswordVisualTransformation
import androidx.compose.ui.text.input.VisualTransformation
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import coil.compose.AsyncImage
import com.example.salesfurniture.data.model.User
import com.example.salesfurniture.ui.components.ErrorBanner
import com.example.salesfurniture.ui.components.ModernSearchBar
import com.example.salesfurniture.ui.theme.*

@Composable
fun AccountScreen(
    viewModel: AccountViewModel,
    onBack: () -> Unit,
    onProfileUpdated: () -> Unit,
    onLogout: () -> Unit
) {
    val uiState by viewModel.uiState.collectAsState()
    val context = LocalContext.current

    val imagePickerLauncher = rememberLauncherForActivityResult(
        contract = ActivityResultContracts.GetContent()
    ) { uri -> viewModel.onAvatarPicked(context, uri, onProfileUpdated) }

    LaunchedEffect(Unit) { viewModel.loadData(onProfileUpdated) }

    Column(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column {
                Row(
                    modifier = Modifier.fillMaxWidth().padding(horizontal = 12.dp, vertical = 10.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        IconButton(onClick = onBack, modifier = Modifier.size(38.dp)) {
                            Icon(Icons.AutoMirrored.Filled.ArrowBack, contentDescription = "Back", tint = WalnutBrown)
                        }
                        Spacer(modifier = Modifier.width(6.dp))
                        Column {
                            Text("Account & Profile", style = MaterialTheme.typography.titleLarge, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
                            Text(if (uiState.isAdmin) "Manage profile & staff accounts" else "Update your profile & security", style = MaterialTheme.typography.bodySmall, color = MutedText)
                        }
                    }

                    if (uiState.isAdmin && uiState.selectedTab == 1) {
                        Surface(onClick = { viewModel.openUserForm(null) }, color = WarmBronze, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(38.dp)) {
                            Box(contentAlignment = Alignment.Center) { Icon(Icons.Default.PersonAdd, contentDescription = "Add Account", tint = Color.White, modifier = Modifier.size(20.dp)) }
                        }
                    }
                }

                if (uiState.isAdmin) {
                    Row(modifier = Modifier.fillMaxWidth().padding(horizontal = 16.dp).padding(bottom = 12.dp), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                        AccountTabPill("My Profile", Icons.Default.Person, uiState.selectedTab == 0, { viewModel.setSelectedTab(0) }, Modifier.weight(1f))
                        AccountTabPill("Accounts (${uiState.users.size})", Icons.Default.Group, uiState.selectedTab == 1, { viewModel.setSelectedTab(1) }, Modifier.weight(1f))
                    }
                }
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        if (uiState.successMessage.isNotEmpty()) {
            Surface(color = SuccessContainer, modifier = Modifier.fillMaxWidth()) {
                Row(modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween) {
                    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                        Icon(Icons.Default.CheckCircle, contentDescription = null, tint = SuccessGreen, modifier = Modifier.size(18.dp))
                        Spacer(Modifier.width(8.dp))
                        Text(uiState.successMessage, color = SuccessGreen, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                    }
                    IconButton(onClick = { viewModel.dismissMessages() }, modifier = Modifier.size(24.dp)) {
                        Icon(Icons.Default.Close, contentDescription = "Close", tint = SuccessGreen, modifier = Modifier.size(16.dp))
                    }
                }
            }
        }

        if (uiState.errorMessage.isNotEmpty() || uiState.fieldErrors.isNotEmpty()) {
            Box(modifier = Modifier.padding(horizontal = 16.dp, vertical = 6.dp)) {
                ErrorBanner(uiState.errorMessage, uiState.fieldErrors, onDismiss = { viewModel.dismissMessages() })
            }
        }

        if (uiState.selectedTab == 0 || !uiState.isAdmin) {
            MyProfileTab(uiState, viewModel, { imagePickerLauncher.launch("image/*") }, onProfileUpdated, onLogout)
        } else {
            AccountsCrudTab(uiState, viewModel)
        }
    }

    if (uiState.showUserFormDialog) {
        UserFormDialog(uiState, viewModel, onProfileUpdated)
    }

    uiState.deletingUser?.let { target ->
        AlertDialog(
            onDismissRequest = { viewModel.confirmDeleteUser(null) },
            icon = { Icon(Icons.Default.DeleteForever, contentDescription = null, tint = DangerRed) },
            title = { Text("Delete Account?", fontWeight = FontWeight.Bold) },
            text = { Text("Are you sure you want to permanently delete '${target.name}' (${target.email})?") },
            confirmButton = { Button(onClick = { viewModel.deleteUserConfirmed() }, colors = ButtonDefaults.buttonColors(containerColor = DangerRed)) { Text("Delete") } },
            dismissButton = { TextButton(onClick = { viewModel.confirmDeleteUser(null) }) { Text("Cancel") } }
        )
    }
}

@Composable
private fun AccountTabPill(title: String, icon: androidx.compose.ui.graphics.vector.ImageVector, selected: Boolean, onClick: () -> Unit, modifier: Modifier = Modifier) {
    Surface(onClick = onClick, color = if (selected) WarmBronze else MaterialTheme.colorScheme.background, shape = RoundedCornerShape(12.dp), border = if (selected) null else BorderStroke(1.dp, CardBorder), modifier = modifier.height(42.dp)) {
        Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.Center, modifier = Modifier.padding(horizontal = 12.dp)) {
            Icon(icon, contentDescription = null, tint = if (selected) Color.White else MutedText, modifier = Modifier.size(17.dp))
            Spacer(Modifier.width(6.dp))
            Text(title, color = if (selected) Color.White else WalnutBrown, fontWeight = if (selected) FontWeight.Bold else FontWeight.SemiBold, fontSize = 13.sp, maxLines = 1, overflow = TextOverflow.Ellipsis)
        }
    }
}

@Composable
private fun MyProfileTab(uiState: AccountUiState, viewModel: AccountViewModel, onPickAvatar: () -> Unit, onProfileUpdated: () -> Unit, onLogout: () -> Unit) {
    val user = uiState.currentUser
    var showCurrentPass by remember { mutableStateOf(false) }
    var showNewPass by remember { mutableStateOf(false) }

    Column(modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp), verticalArrangement = Arrangement.spacedBy(16.dp)) {
        Card(colors = CardDefaults.cardColors(containerColor = Color.White), border = BorderStroke(1.dp, CardBorder), shape = RoundedCornerShape(20.dp), modifier = Modifier.fillMaxWidth()) {
            Column(modifier = Modifier.fillMaxWidth().padding(20.dp), horizontalAlignment = Alignment.CenterHorizontally) {
                Box(contentAlignment = Alignment.BottomEnd) {
                    val initials = (user?.name ?: "U").trim().split(" ").filter { it.isNotEmpty() }.take(2).joinToString("") { it.take(1).uppercase() }.ifEmpty { "U" }
                    val displayAvatarModel: Any? = when {
                        uiState.selectedAvatarUri != null -> uiState.selectedAvatarUri
                        !uiState.removeAvatar && !user?.avatarUrl.isNullOrBlank() -> user?.avatarUrl
                        else -> null
                    }
                    Box(modifier = Modifier.size(92.dp).clip(CircleShape).background(WarmBronze).clickable { onPickAvatar() }, contentAlignment = Alignment.Center) {
                        Text(initials, color = Color.White, fontWeight = FontWeight.ExtraBold, fontSize = 30.sp)
                        if (displayAvatarModel != null) {
                            AsyncImage(model = displayAvatarModel, contentDescription = "Profile Photo", contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                        }
                    }
                    Surface(onClick = onPickAvatar, color = WarmBronze, shape = CircleShape, border = BorderStroke(2.dp, Color.White), modifier = Modifier.size(32.dp)) {
                        Box(contentAlignment = Alignment.Center) { Icon(Icons.Default.CameraAlt, contentDescription = "Change Photo", tint = Color.White, modifier = Modifier.size(16.dp)) }
                    }
                }
                Spacer(Modifier.height(10.dp))
                Text(user?.name ?: "Staff User", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
                Spacer(Modifier.height(4.dp))
                Surface(color = MaterialTheme.colorScheme.primaryContainer, shape = RoundedCornerShape(50)) {
                    Text((user?.role ?: "CASHIER").uppercase(), color = WarmBronze, fontWeight = FontWeight.Bold, fontSize = 11.sp, modifier = Modifier.padding(horizontal = 12.dp, vertical = 4.dp))
                }
                if ((!user?.avatarUrl.isNullOrBlank() && !uiState.removeAvatar) || uiState.selectedAvatarUri != null) {
                    Spacer(Modifier.height(8.dp))
                    TextButton(onClick = { viewModel.onRemoveAvatar(onProfileUpdated) }) { Text("Remove Photo", color = DangerRed, fontSize = 12.sp, fontWeight = FontWeight.SemiBold) }
                }
                Spacer(Modifier.height(16.dp)); HorizontalDivider(color = CardBorder); Spacer(Modifier.height(16.dp))
                OutlinedTextField(value = uiState.profileName, onValueChange = { viewModel.onProfileNameChanged(it) }, label = { Text("Full Name") }, leadingIcon = { Icon(Icons.Default.Person, null, tint = WarmBronze, modifier = Modifier.size(20.dp)) }, singleLine = true, shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(12.dp))
                OutlinedTextField(value = uiState.profileEmail, onValueChange = { viewModel.onProfileEmailChanged(it) }, label = { Text("Email Address") }, leadingIcon = { Icon(Icons.Default.Email, null, tint = WarmBronze, modifier = Modifier.size(20.dp)) }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email), singleLine = true, shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(16.dp))
                Button(onClick = { viewModel.saveProfile(onProfileUpdated) }, enabled = !uiState.isLoading, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze), shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth().height(48.dp)) {
                    Icon(Icons.Default.Save, null, modifier = Modifier.size(18.dp)); Spacer(Modifier.width(8.dp)); Text("Save Profile", fontWeight = FontWeight.Bold)
                }
            }
        }

        Card(colors = CardDefaults.cardColors(containerColor = Color.White), border = BorderStroke(1.dp, CardBorder), shape = RoundedCornerShape(20.dp), modifier = Modifier.fillMaxWidth()) {
            Column(modifier = Modifier.padding(20.dp)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Icon(Icons.Default.Lock, null, tint = WarmBronze, modifier = Modifier.size(20.dp)); Spacer(Modifier.width(8.dp))
                    Text("Change Password", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = WalnutBrown)
                }
                Spacer(Modifier.height(14.dp))
                OutlinedTextField(value = uiState.currentPassword, onValueChange = { viewModel.onCurrentPasswordChanged(it) }, label = { Text("Current Password") }, visualTransformation = if (showCurrentPass) VisualTransformation.None else PasswordVisualTransformation(), trailingIcon = { IconButton(onClick = { showCurrentPass = !showCurrentPass }) { Icon(if (showCurrentPass) Icons.Default.Visibility else Icons.Default.VisibilityOff, null) } }, singleLine = true, shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(10.dp))
                OutlinedTextField(value = uiState.newPassword, onValueChange = { viewModel.onNewPasswordChanged(it) }, label = { Text("New Password (min 6 chars)") }, visualTransformation = if (showNewPass) VisualTransformation.None else PasswordVisualTransformation(), trailingIcon = { IconButton(onClick = { showNewPass = !showNewPass }) { Icon(if (showNewPass) Icons.Default.Visibility else Icons.Default.VisibilityOff, null) } }, singleLine = true, shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(10.dp))
                OutlinedTextField(value = uiState.confirmPassword, onValueChange = { viewModel.onConfirmPasswordChanged(it) }, label = { Text("Confirm New Password") }, visualTransformation = if (showNewPass) VisualTransformation.None else PasswordVisualTransformation(), singleLine = true, shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth())
                Spacer(Modifier.height(16.dp))
                OutlinedButton(onClick = { viewModel.updatePassword() }, enabled = !uiState.isLoading, shape = RoundedCornerShape(14.dp), border = BorderStroke(1.dp, WarmBronze), modifier = Modifier.fillMaxWidth().height(48.dp)) {
                    Text("Update Password", color = WarmBronze, fontWeight = FontWeight.Bold)
                }
            }
        }

        OutlinedButton(onClick = onLogout, shape = RoundedCornerShape(14.dp), border = BorderStroke(1.dp, DangerRed.copy(alpha = 0.4f)), colors = ButtonDefaults.outlinedButtonColors(contentColor = DangerRed), modifier = Modifier.fillMaxWidth().height(48.dp)) {
            Icon(Icons.AutoMirrored.Filled.ExitToApp, null, modifier = Modifier.size(18.dp)); Spacer(Modifier.width(8.dp)); Text("Sign Out", fontWeight = FontWeight.Bold)
        }
    }
}

@Composable
private fun AccountsCrudTab(uiState: AccountUiState, viewModel: AccountViewModel) {
    Column(modifier = Modifier.fillMaxSize()) {
        Column(modifier = Modifier.padding(horizontal = 16.dp, vertical = 12.dp)) {
            ModernSearchBar(query = uiState.searchQuery, onQueryChange = { viewModel.onSearchQueryChanged(it) }, placeholder = "Search staff by name or email...")
            Spacer(Modifier.height(10.dp))
            val roles = listOf("ALL" to "All Staff", "admin" to "Admin", "cashier" to "Cashier")
            LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                items(roles) { (key, label) ->
                    val selected = uiState.roleFilter == key
                    FilterChip(
                        selected = selected,
                        onClick = { viewModel.onRoleFilterChanged(key) },
                        label = { Text(label, fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                        shape = RoundedCornerShape(50),
                        colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White, containerColor = Color.White, labelColor = WalnutBrown),
                        border = FilterChipDefaults.filterChipBorder(enabled = true, selected = selected, borderColor = CardBorder)
                    )
                }
            }
        }
        LazyColumn(contentPadding = PaddingValues(horizontal = 16.dp, vertical = 4.dp), verticalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxSize()) {
            items(uiState.filteredUsers) { account ->
                val isSelf = uiState.currentUser?.id == account.id
                AccountUserCard(account, isSelf, { viewModel.openUserForm(account) }, { viewModel.confirmDeleteUser(account) })
            }
        }
    }
}

@Composable
private fun AccountUserCard(user: User, isSelf: Boolean, onEdit: () -> Unit, onDelete: () -> Unit) {
    val initials = (user.name ?: "U").trim().split(" ").filter { it.isNotEmpty() }.take(2).joinToString("") { it.take(1).uppercase() }.ifEmpty { "U" }
    Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(16.dp), colors = CardDefaults.cardColors(containerColor = Color.White), border = BorderStroke(1.dp, CardBorder)) {
        Row(modifier = Modifier.fillMaxWidth().padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
            Box(modifier = Modifier.size(44.dp).clip(CircleShape).background(if (user.isAdmin) WarmBronze else Color(0xFF3E6B56)), contentAlignment = Alignment.Center) {
                Text(initials, color = Color.White, fontWeight = FontWeight.Bold, fontSize = 15.sp)
                if (!user.avatarUrl.isNullOrBlank()) {
                    AsyncImage(model = user.avatarUrl, contentDescription = user.name, contentScale = ContentScale.Crop, modifier = Modifier.fillMaxSize())
                }
            }
            Spacer(Modifier.width(12.dp))
            Column(modifier = Modifier.weight(1f)) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    Text(user.name ?: "User", style = MaterialTheme.typography.titleSmall, fontWeight = FontWeight.Bold, color = WalnutBrown, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    if (isSelf) {
                        Spacer(Modifier.width(6.dp))
                        Surface(color = SuccessContainer, shape = RoundedCornerShape(6.dp)) {
                            Text("You", color = SuccessGreen, fontWeight = FontWeight.Bold, fontSize = 10.sp, modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp))
                        }
                    }
                }
                Text(user.email ?: "", style = MaterialTheme.typography.bodySmall, color = MutedText, maxLines = 1, overflow = TextOverflow.Ellipsis)
                Spacer(Modifier.height(4.dp))
                Surface(color = MaterialTheme.colorScheme.primaryContainer, shape = RoundedCornerShape(6.dp)) {
                    Text((user.role ?: "cashier").uppercase(), color = WarmBronze, fontWeight = FontWeight.Bold, fontSize = 10.sp, modifier = Modifier.padding(horizontal = 8.dp, vertical = 2.dp))
                }
            }
            IconButton(onClick = onEdit, modifier = Modifier.size(36.dp)) { Icon(Icons.Default.Edit, contentDescription = "Edit", tint = WarmBronze, modifier = Modifier.size(19.dp)) }
            if (!isSelf) {
                IconButton(onClick = onDelete, modifier = Modifier.size(36.dp)) { Icon(Icons.Default.Delete, contentDescription = "Delete", tint = DangerRed, modifier = Modifier.size(19.dp)) }
            }
        }
    }
}

@Composable
private fun UserFormDialog(uiState: AccountUiState, viewModel: AccountViewModel, onSelfUpdated: () -> Unit) {
    val isEditing = uiState.editingUser != null
    AlertDialog(
        onDismissRequest = { viewModel.dismissUserForm() },
        title = { Text(if (isEditing) "Edit Account" else "Create New Account", fontWeight = FontWeight.ExtraBold) },
        text = {
            Column(modifier = Modifier.verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                OutlinedTextField(value = uiState.formName, onValueChange = { viewModel.onFormNameChanged(it) }, label = { Text("Full Name *") }, singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                OutlinedTextField(value = uiState.formEmail, onValueChange = { viewModel.onFormEmailChanged(it) }, label = { Text("Email Address *") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email), singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                OutlinedTextField(value = uiState.formPassword, onValueChange = { viewModel.onFormPasswordChanged(it) }, label = { Text(if (isEditing) "New Password (optional)" else "Password (min 6) *") }, visualTransformation = PasswordVisualTransformation(), singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                Text("Role", style = MaterialTheme.typography.labelMedium, fontWeight = FontWeight.Bold, color = WalnutBrown)
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    listOf("admin" to "Admin", "cashier" to "Cashier").forEach { (roleKey, label) ->
                        val selected = uiState.formRole.equals(roleKey, ignoreCase = true)
                        FilterChip(selected = selected, onClick = { viewModel.onFormRoleChanged(roleKey) }, label = { Text(label, fontWeight = FontWeight.SemiBold) }, shape = RoundedCornerShape(10.dp), colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White), modifier = Modifier.weight(1f))
                    }
                }
            }
        },
        confirmButton = { Button(onClick = { viewModel.saveUser(onSelfUpdated) }, enabled = !uiState.isLoading, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) { Text(if (isEditing) "Update" else "Create", fontWeight = FontWeight.Bold) } },
        dismissButton = { TextButton(onClick = { viewModel.dismissUserForm() }) { Text("Cancel") } }
    )
}

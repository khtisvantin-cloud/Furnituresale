package com.example.salesfurniture.ui.purchases

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.data.model.StockMovement
import com.example.salesfurniture.data.model.Supplier
import com.example.salesfurniture.domain.CurrencyFormatter
import com.example.salesfurniture.ui.components.ErrorBanner
import com.example.salesfurniture.ui.components.ScreenSectionHeader
import com.example.salesfurniture.ui.components.formatDisplayDate
import com.example.salesfurniture.ui.theme.*

@Composable
fun PurchasesScreen(viewModel: PurchasesViewModel) {
    val uiState by viewModel.uiState.collectAsState()
    LaunchedEffect(Unit) { viewModel.loadData() }

    Box(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.background)
    ) {
        Column(modifier = Modifier.fillMaxSize()) {
            // Header + Modern Segmented Pill Tabs
            Surface(color = Color.White, shadowElevation = 0.dp) {
                Column {
                    ScreenSectionHeader(
                        title = "Purchases & Stock",
                        subtitle = "Suppliers, receiving & stock audit",
                        trailingContent = {
                            Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                Surface(
                                    onClick = { viewModel.loadData() },
                                    color = MaterialTheme.colorScheme.primaryContainer,
                                    shape = RoundedCornerShape(10.dp),
                                    modifier = Modifier.size(36.dp)
                                ) {
                                    Box(contentAlignment = Alignment.Center) {
                                        Icon(
                                            Icons.Default.Refresh,
                                            contentDescription = "Refresh",
                                            tint = WarmBronze,
                                            modifier = Modifier.size(18.dp)
                                        )
                                    }
                                }
                                Surface(
                                    onClick = { viewModel.showAddSupplierDialog(true) },
                                    color = WarmBronze,
                                    shape = RoundedCornerShape(10.dp),
                                    modifier = Modifier.size(36.dp)
                                ) {
                                    Box(contentAlignment = Alignment.Center) {
                                        Icon(
                                            Icons.Default.Add,
                                            contentDescription = "Add Supplier",
                                            tint = Color.White,
                                            modifier = Modifier.size(20.dp)
                                        )
                                    }
                                }
                            }
                        }
                    )

                    // Segmented Pill Tab Bar
                    Surface(
                        color = Color(0xFFF2F5F3),
                        shape = RoundedCornerShape(14.dp),
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 10.dp)
                    ) {
                        Row(
                            modifier = Modifier
                                .fillMaxWidth()
                                .padding(4.dp),
                            horizontalArrangement = Arrangement.spacedBy(4.dp)
                        ) {
                            SegmentedTabItem(
                                label = "Suppliers",
                                icon = Icons.Default.Business,
                                badgeCount = uiState.suppliers.size,
                                selected = uiState.selectedTab == 0,
                                onClick = { viewModel.setSelectedTab(0) },
                                modifier = Modifier.weight(1f)
                            )
                            SegmentedTabItem(
                                label = "Receive",
                                icon = Icons.Default.LocalShipping,
                                badgeCount = uiState.purchaseItems.sumOf { it.quantity },
                                selected = uiState.selectedTab == 1,
                                onClick = { viewModel.setSelectedTab(1) },
                                modifier = Modifier.weight(1f)
                            )
                            SegmentedTabItem(
                                label = "Audit Log",
                                icon = Icons.Default.History,
                                badgeCount = 0,
                                selected = uiState.selectedTab == 2,
                                onClick = { viewModel.setSelectedTab(2) },
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }

                    HorizontalDivider(thickness = 1.dp, color = CardBorder)
                }
            }

            if (uiState.successMessage.isNotEmpty()) {
                Surface(color = SuccessContainer, modifier = Modifier.fillMaxWidth()) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 10.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                            Icon(Icons.Default.CheckCircle, contentDescription = null, tint = SuccessGreen, modifier = Modifier.size(18.dp))
                            Spacer(modifier = Modifier.width(8.dp))
                            Text(uiState.successMessage, color = SuccessGreen, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                        }
                        IconButton(onClick = { viewModel.dismissSuccessMessage() }, modifier = Modifier.size(24.dp)) {
                            Icon(Icons.Default.Close, contentDescription = "Dismiss", tint = SuccessGreen, modifier = Modifier.size(16.dp))
                        }
                    }
                }
            }

            if (uiState.errorMessage.isNotEmpty()) {
                Box(modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)) {
                    ErrorBanner(message = uiState.errorMessage, fieldErrors = uiState.fieldErrors)
                }
            }

            when (uiState.selectedTab) {
                0 -> SuppliersTabContent(
                    suppliers = uiState.suppliers,
                    movementsCount = uiState.stockMovements.size,
                    onAddSupplier = { viewModel.showAddSupplierDialog(true) },
                    onReceiveFromSupplier = { supplier ->
                        viewModel.selectSupplier(supplier)
                        viewModel.setSelectedTab(1)
                    }
                )

                1 -> ReceivePurchaseTabContent(
                    uiState = uiState,
                    viewModel = viewModel
                )

                else -> AuditLogTabContent(
                    movements = uiState.stockMovements
                )
            }
        }
    }

    // Add Supplier Dialog
    if (uiState.showAddSupplierDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showAddSupplierDialog(false) },
            title = { Text("Add New Supplier", fontWeight = FontWeight.Bold, color = WalnutBrown) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    OutlinedTextField(
                        value = uiState.newSupplierName,
                        onValueChange = { viewModel.onSupplierNameChanged(it) },
                        label = { Text("Company / Supplier Name *") },
                        leadingIcon = { Icon(Icons.Default.Business, null, tint = WarmBronze, modifier = Modifier.size(18.dp)) },
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = uiState.newSupplierContact,
                        onValueChange = { viewModel.onSupplierContactChanged(it) },
                        label = { Text("Contact Person") },
                        leadingIcon = { Icon(Icons.Default.Person, null, tint = WarmBronze, modifier = Modifier.size(18.dp)) },
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = uiState.newSupplierPhone,
                        onValueChange = { viewModel.onSupplierPhoneChanged(it) },
                        label = { Text("Phone Number") },
                        leadingIcon = { Icon(Icons.Default.Phone, null, tint = WarmBronze, modifier = Modifier.size(18.dp)) },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Phone),
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = uiState.newSupplierEmail,
                        onValueChange = { viewModel.onSupplierEmailChanged(it) },
                        label = { Text("Email Address") },
                        leadingIcon = { Icon(Icons.Default.Email, null, tint = WarmBronze, modifier = Modifier.size(18.dp)) },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Email),
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            },
            confirmButton = {
                Button(
                    onClick = { viewModel.addSupplier() },
                    colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                    shape = RoundedCornerShape(10.dp)
                ) {
                    Text("Save Supplier", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(onClick = { viewModel.showAddSupplierDialog(false) }) {
                    Text("Cancel", color = MutedText)
                }
            }
        )
    }

    // Supplier Picker Dialog (for Receive Stock)
    if (uiState.showSupplierPicker) {
        AlertDialog(
            onDismissRequest = { viewModel.setShowSupplierPicker(false) },
            title = { Text("Select Supplier", fontWeight = FontWeight.Bold) },
            text = {
                LazyColumn(
                    modifier = Modifier.heightIn(max = 300.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    items(uiState.suppliers) { sup ->
                        val isSelected = uiState.selectedSupplier?.id == sup.id
                        Surface(
                            onClick = { viewModel.selectSupplier(sup) },
                            color = if (isSelected) MaterialTheme.colorScheme.primaryContainer else Color.White,
                            shape = RoundedCornerShape(12.dp),
                            border = BorderStroke(1.dp, if (isSelected) WarmBronze else CardBorder),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Row(
                                modifier = Modifier.padding(12.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(sup.name, fontWeight = FontWeight.Bold, color = WalnutBrown)
                                    if (!sup.phone.isNullOrBlank()) {
                                        Text(sup.phone, fontSize = 12.sp, color = MutedText)
                                    }
                                }
                                if (isSelected) {
                                    Icon(Icons.Default.CheckCircle, null, tint = WarmBronze, modifier = Modifier.size(20.dp))
                                }
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = { viewModel.setShowSupplierPicker(false) }) { Text("Close") }
            }
        )
    }

    // Product Picker Dialog (for Receive Stock)
    if (uiState.showProductPicker) {
        AlertDialog(
            onDismissRequest = { viewModel.setShowProductPicker(false) },
            title = { Text("Add Furniture to Receive", fontWeight = FontWeight.Bold) },
            text = {
                LazyColumn(
                    modifier = Modifier.heightIn(max = 340.dp),
                    verticalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    items(uiState.products) { product ->
                        Surface(
                            onClick = { viewModel.addProductToPurchase(product) },
                            color = Color.White,
                            shape = RoundedCornerShape(12.dp),
                            border = BorderStroke(1.dp, CardBorder),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Row(
                                modifier = Modifier.padding(12.dp),
                                verticalAlignment = Alignment.CenterVertically,
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(product.name, fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown, maxLines = 1, overflow = TextOverflow.Ellipsis)
                                    Text("SKU: ${product.sku} • Stock: ${product.stockQuantity}", fontSize = 11.sp, color = MutedText)
                                }
                                Spacer(modifier = Modifier.width(8.dp))
                                Icon(Icons.Default.AddCircle, null, tint = WarmBronze, modifier = Modifier.size(22.dp))
                            }
                        }
                    }
                }
            },
            confirmButton = {
                TextButton(onClick = { viewModel.setShowProductPicker(false) }) { Text("Close") }
            }
        )
    }
}

@Composable
private fun SegmentedTabItem(
    label: String,
    icon: ImageVector,
    badgeCount: Int,
    selected: Boolean,
    onClick: () -> Unit,
    modifier: Modifier = Modifier
) {
    Surface(
        onClick = onClick,
        color = if (selected) WarmBronze else Color.Transparent,
        shape = RoundedCornerShape(11.dp),
        modifier = modifier.height(40.dp)
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 6.dp),
            verticalAlignment = Alignment.CenterVertically,
            horizontalArrangement = Arrangement.Center
        ) {
            Icon(
                imageVector = icon,
                contentDescription = null,
                tint = if (selected) Color.White else MutedText,
                modifier = Modifier.size(15.dp)
            )
            Spacer(modifier = Modifier.width(5.dp))
            Text(
                text = if (badgeCount > 0) "$label ($badgeCount)" else label,
                fontSize = 12.sp,
                fontWeight = if (selected) FontWeight.Bold else FontWeight.SemiBold,
                color = if (selected) Color.White else WalnutBrown,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun SuppliersTabContent(
    suppliers: List<Supplier>,
    movementsCount: Int,
    onAddSupplier: () -> Unit,
    onReceiveFromSupplier: (Supplier) -> Unit
) {
    LazyColumn(
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
        modifier = Modifier.fillMaxSize()
    ) {
        // Overview Summary Banner
        item {
            Card(
                shape = RoundedCornerShape(18.dp),
                colors = CardDefaults.cardColors(containerColor = Color.Transparent),
                elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
                modifier = Modifier.fillMaxWidth()
            ) {
                Box(
                    modifier = Modifier
                        .fillMaxWidth()
                        .background(
                            Brush.linearGradient(listOf(Color(0xFF1C3B2C), Color(0xFF28523D)))
                        )
                        .padding(16.dp)
                ) {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(
                                text = "SUPPLY CHAIN DIRECTORY",
                                color = Color(0xFFF2E3C6).copy(alpha = 0.85f),
                                fontSize = 10.sp,
                                fontWeight = FontWeight.Bold,
                                letterSpacing = 1.sp
                            )
                            Spacer(modifier = Modifier.height(4.dp))
                            Text(
                                text = "${suppliers.size} Active Suppliers",
                                color = Color.White,
                                fontSize = 20.sp,
                                fontWeight = FontWeight.ExtraBold
                            )
                            Text(
                                text = "$movementsCount stock audit entries recorded",
                                color = Color.White.copy(alpha = 0.72f),
                                fontSize = 12.sp
                            )
                        }
                        Surface(
                            onClick = onAddSupplier,
                            color = Color(0xFFF2E3C6),
                            shape = RoundedCornerShape(12.dp)
                        ) {
                            Row(
                                modifier = Modifier.padding(horizontal = 12.dp, vertical = 8.dp),
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Icon(Icons.Default.Add, null, tint = Color(0xFF1C3B2C), modifier = Modifier.size(16.dp))
                                Spacer(modifier = Modifier.width(4.dp))
                                Text("New", color = Color(0xFF1C3B2C), fontWeight = FontWeight.Bold, fontSize = 12.sp)
                            }
                        }
                    }
                }
            }
        }

        if (suppliers.isEmpty()) {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(28.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Icon(Icons.Default.Business, null, tint = MutedText.copy(alpha = 0.45f), modifier = Modifier.size(40.dp))
                        Spacer(modifier = Modifier.height(8.dp))
                        Text("No suppliers added yet.", color = MutedText, fontSize = 14.sp)
                    }
                }
            }
        } else {
            items(suppliers) { sup ->
                SupplierDirectoryCard(
                    supplier = sup,
                    onReceiveClick = { onReceiveFromSupplier(sup) }
                )
            }
        }
    }
}

@Composable
private fun SupplierDirectoryCard(
    supplier: Supplier,
    onReceiveClick: () -> Unit
) {
    val initials = supplier.name
        .trim()
        .split(Regex("\\s+"))
        .filter { it.isNotBlank() }
        .take(2)
        .joinToString("") { it.first().uppercase() }
        .ifBlank { "SP" }

    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(modifier = Modifier.padding(16.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically
            ) {
                Surface(
                    color = MaterialTheme.colorScheme.primaryContainer,
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier.size(46.dp)
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        Text(
                            text = initials,
                            color = WarmBronze,
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 16.sp
                        )
                    }
                }

                Spacer(modifier = Modifier.width(12.dp))

                Column(modifier = Modifier.weight(1f)) {
                    Text(
                        text = supplier.name,
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.Bold,
                        color = WalnutBrown,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                    Spacer(modifier = Modifier.height(2.dp))
                    Surface(
                        color = SuccessContainer,
                        shape = RoundedCornerShape(6.dp)
                    ) {
                        Text(
                            text = "VERIFIED SUPPLIER",
                            color = SuccessGreen,
                            fontSize = 9.sp,
                            fontWeight = FontWeight.Bold,
                            letterSpacing = 0.5.sp,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                        )
                    }
                }

                Spacer(modifier = Modifier.width(8.dp))

                OutlinedButton(
                    onClick = onReceiveClick,
                    shape = RoundedCornerShape(10.dp),
                    border = BorderStroke(1.dp, WarmBronze.copy(alpha = 0.35f)),
                    contentPadding = PaddingValues(horizontal = 10.dp, vertical = 6.dp),
                    modifier = Modifier.height(34.dp)
                ) {
                    Icon(Icons.Default.LocalShipping, null, tint = WarmBronze, modifier = Modifier.size(14.dp))
                    Spacer(modifier = Modifier.width(4.dp))
                    Text("Receive", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = WarmBronze)
                }
            }

            val hasContact = !supplier.contactPerson.isNullOrBlank()
            val hasPhone = !supplier.phone.isNullOrBlank()
            val hasEmail = !supplier.email.isNullOrBlank()

            if (hasContact || hasPhone || hasEmail) {
                Spacer(modifier = Modifier.height(12.dp))
                HorizontalDivider(color = CardBorder.copy(alpha = 0.7f))
                Spacer(modifier = Modifier.height(10.dp))

                Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                    if (hasContact) {
                        SupplierMetaRow(icon = Icons.Default.Person, text = supplier.contactPerson)
                    }
                    if (hasPhone) {
                        SupplierMetaRow(icon = Icons.Default.Phone, text = supplier.phone)
                    }
                    if (hasEmail) {
                        SupplierMetaRow(icon = Icons.Default.Email, text = supplier.email)
                    }
                }
            }
        }
    }
}

@Composable
private fun SupplierMetaRow(icon: ImageVector, text: String) {
    Row(verticalAlignment = Alignment.CenterVertically) {
        Icon(
            imageVector = icon,
            contentDescription = null,
            tint = MutedText,
            modifier = Modifier.size(15.dp)
        )
        Spacer(modifier = Modifier.width(8.dp))
        Text(
            text = text,
            fontSize = 13.sp,
            color = MutedText,
            fontWeight = FontWeight.Medium,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun ReceivePurchaseTabContent(
    uiState: PurchasesUiState,
    viewModel: PurchasesViewModel
) {
    LazyColumn(
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(12.dp),
        modifier = Modifier.fillMaxSize()
    ) {
        // Supplier Selector Card
        item {
            Card(
                modifier = Modifier
                    .fillMaxWidth()
                    .clickable { viewModel.setShowSupplierPicker(true) },
                shape = RoundedCornerShape(16.dp),
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, CardBorder)
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(14.dp),
                    verticalAlignment = Alignment.CenterVertically,
                    horizontalArrangement = Arrangement.SpaceBetween
                ) {
                    Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                        Surface(
                            color = MaterialTheme.colorScheme.primaryContainer,
                            shape = RoundedCornerShape(10.dp),
                            modifier = Modifier.size(40.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Icon(Icons.Default.Business, null, tint = WarmBronze, modifier = Modifier.size(20.dp))
                            }
                        }
                        Spacer(modifier = Modifier.width(12.dp))
                        Column {
                            Text("SUPPLIER", fontSize = 10.sp, fontWeight = FontWeight.Bold, color = MutedText, letterSpacing = 0.6.sp)
                            Text(
                                text = uiState.selectedSupplier?.name ?: "Tap to select supplier",
                                fontWeight = FontWeight.Bold,
                                color = WalnutBrown,
                                fontSize = 15.sp
                            )
                        }
                    }
                    Icon(Icons.Default.KeyboardArrowDown, null, tint = MutedText)
                }
            }
        }

        // Add Item Button
        item {
            OutlinedButton(
                onClick = { viewModel.setShowProductPicker(true) },
                shape = RoundedCornerShape(14.dp),
                border = BorderStroke(1.dp, WarmBronze.copy(alpha = 0.45f)),
                modifier = Modifier
                    .fillMaxWidth()
                    .height(48.dp)
            ) {
                Icon(Icons.Default.AddBox, null, tint = WarmBronze, modifier = Modifier.size(18.dp))
                Spacer(modifier = Modifier.width(8.dp))
                Text("Add Furniture Item to Receive", fontWeight = FontWeight.Bold, color = WarmBronze)
            }
        }

        if (uiState.purchaseItems.isEmpty()) {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(28.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Icon(Icons.Default.LocalShipping, null, tint = MutedText.copy(alpha = 0.45f), modifier = Modifier.size(38.dp))
                        Spacer(modifier = Modifier.height(8.dp))
                        Text("No items in this purchase order yet.", color = MutedText, fontSize = 13.sp)
                    }
                }
            }
        } else {
            items(uiState.purchaseItems) { item ->
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, CardBorder),
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(14.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Column(modifier = Modifier.weight(1f)) {
                            Text(item.product.name, fontWeight = FontWeight.Bold, color = WalnutBrown, maxLines = 1, overflow = TextOverflow.Ellipsis)
                            Text(
                                text = "Cost: ${CurrencyFormatter.format(item.unitCost)} • Subtotal: ${CurrencyFormatter.format(item.subtotal)}",
                                fontSize = 12.sp,
                                color = WarmBronze,
                                fontWeight = FontWeight.SemiBold
                            )
                        }
                        Spacer(modifier = Modifier.width(8.dp))
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            IconButton(
                                onClick = { viewModel.updatePurchaseItemQuantity(item.product.id, -1) },
                                modifier = Modifier.size(30.dp)
                            ) {
                                Icon(Icons.Default.Remove, null, tint = WalnutBrown, modifier = Modifier.size(16.dp))
                            }
                            Text(
                                text = "${item.quantity}",
                                fontWeight = FontWeight.ExtraBold,
                                color = WalnutBrown,
                                modifier = Modifier.padding(horizontal = 8.dp)
                            )
                            IconButton(
                                onClick = { viewModel.updatePurchaseItemQuantity(item.product.id, 1) },
                                modifier = Modifier.size(30.dp)
                            ) {
                                Icon(Icons.Default.Add, null, tint = WarmBronze, modifier = Modifier.size(16.dp))
                            }
                        }
                    }
                }
            }

            item {
                Button(
                    onClick = { viewModel.submitPurchase() },
                    enabled = !uiState.isLoading && uiState.selectedSupplier != null,
                    colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(52.dp)
                ) {
                    if (uiState.isLoading) {
                        CircularProgressIndicator(modifier = Modifier.size(20.dp), color = Color.White, strokeWidth = 2.dp)
                    } else {
                        Icon(Icons.Default.CheckCircle, null, modifier = Modifier.size(18.dp))
                        Spacer(modifier = Modifier.width(8.dp))
                        Text(
                            text = "Receive Stock • ${CurrencyFormatter.format(uiState.totalPurchaseCost)}",
                            fontWeight = FontWeight.Bold,
                            fontSize = 15.sp
                        )
                    }
                }
            }
        }
    }
}

@Composable
private fun AuditLogTabContent(movements: List<StockMovement>) {
    LazyColumn(
        contentPadding = PaddingValues(16.dp),
        verticalArrangement = Arrangement.spacedBy(10.dp),
        modifier = Modifier.fillMaxSize()
    ) {
        if (movements.isEmpty()) {
            item {
                Card(
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Column(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(28.dp),
                        horizontalAlignment = Alignment.CenterHorizontally
                    ) {
                        Icon(Icons.Default.History, null, tint = MutedText.copy(alpha = 0.45f), modifier = Modifier.size(40.dp))
                        Spacer(modifier = Modifier.height(8.dp))
                        Text("No stock movements recorded yet.", color = MutedText, fontSize = 14.sp)
                    }
                }
            }
        } else {
            items(movements) { m ->
                StockMovementAuditCard(movement = m)
            }
        }
    }
}

@Composable
private fun StockMovementAuditCard(movement: StockMovement) {
    val isIncoming = movement.quantityChange >= 0
    val deltaText = if (isIncoming) "+${movement.quantityChange}" else "${movement.quantityChange}"
    val badgeBg = if (isIncoming) SuccessContainer else DangerContainer
    val badgeColor = if (isIncoming) SuccessGreen else DangerRed
    val icon = when {
        movement.type.contains("PURCHASE", ignoreCase = true) -> Icons.Default.LocalShipping
        movement.type.contains("SALE", ignoreCase = true) -> Icons.Default.ShoppingBag
        else -> Icons.Default.Tune
    }

    Card(
        modifier = Modifier.fillMaxWidth(),
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Row(
            modifier = Modifier
                .fillMaxWidth()
                .padding(14.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            Surface(
                color = badgeBg,
                shape = CircleShape,
                modifier = Modifier.size(40.dp)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Icon(icon, contentDescription = null, tint = badgeColor, modifier = Modifier.size(19.dp))
                }
            }

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = movement.productName,
                    fontWeight = FontWeight.Bold,
                    fontSize = 14.sp,
                    color = WalnutBrown,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )
                Spacer(modifier = Modifier.height(3.dp))
                Row(verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    Surface(
                        color = Color(0xFFF1F5F3),
                        shape = RoundedCornerShape(6.dp)
                    ) {
                        Text(
                            text = movement.type,
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Bold,
                            color = WarmBronze,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                        )
                    }
                    val dateStr = formatDisplayDate(movement.createdAt)
                    if (dateStr.isNotEmpty()) {
                        Text(dateStr, fontSize = 11.sp, color = MutedText, maxLines = 1, overflow = TextOverflow.Ellipsis)
                    }
                }
            }

            Spacer(modifier = Modifier.width(10.dp))

            Surface(
                color = badgeBg,
                shape = RoundedCornerShape(10.dp)
            ) {
                Text(
                    text = deltaText,
                    fontWeight = FontWeight.ExtraBold,
                    fontSize = 14.sp,
                    color = badgeColor,
                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 6.dp)
                )
            }
        }
    }
}

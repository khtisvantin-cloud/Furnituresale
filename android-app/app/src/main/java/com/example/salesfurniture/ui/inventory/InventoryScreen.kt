package com.example.salesfurniture.ui.inventory

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.data.model.Product
import com.example.salesfurniture.domain.CurrencyFormatter
import com.example.salesfurniture.ui.components.*
import com.example.salesfurniture.ui.theme.*

@Composable
fun InventoryScreen(viewModel: InventoryViewModel) {
    val uiState by viewModel.uiState.collectAsState()
    var detailProduct by remember { mutableStateOf<Product?>(null) }

    LaunchedEffect(Unit) { viewModel.loadData() }

    val totalCount = uiState.products.size
    val lowStockCount = uiState.products.count { it.isLowStock && it.stockQuantity > 0 }
    val outOfStockCount = uiState.products.count { it.stockQuantity <= 0 }

    Box(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Column(modifier = Modifier.fillMaxSize()) {
            Surface(color = Color.White, shadowElevation = 0.dp) {
                Column {
                    ScreenSectionHeader(
                        title = "Inventory Catalog",
                        subtitle = "${uiState.filteredProducts.size} of $totalCount furniture items",
                        trailingContent = if (uiState.isAdmin) {
                            {
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Surface(
                                        onClick = { viewModel.showAddCategoryDialog(true) },
                                        color = MaterialTheme.colorScheme.primaryContainer,
                                        shape = RoundedCornerShape(10.dp),
                                        modifier = Modifier.size(36.dp)
                                    ) {
                                        Box(contentAlignment = Alignment.Center) {
                                            Icon(Icons.Default.Category, contentDescription = "Add Category", tint = WarmBronze, modifier = Modifier.size(18.dp))
                                        }
                                    }
                                    Surface(
                                        onClick = { viewModel.openProductForm(null) },
                                        color = WarmBronze,
                                        shape = RoundedCornerShape(10.dp),
                                        modifier = Modifier.size(36.dp)
                                    ) {
                                        Box(contentAlignment = Alignment.Center) {
                                            Icon(Icons.Default.Add, contentDescription = "Add Furniture", tint = Color.White, modifier = Modifier.size(20.dp))
                                        }
                                    }
                                }
                            }
                        } else null
                    )

                    Column(modifier = Modifier.padding(horizontal = 16.dp)) {
                        ModernSearchBar(
                            query = uiState.searchQuery,
                            onQueryChange = { viewModel.onSearchQueryChanged(it) },
                            placeholder = "Search furniture, SKU or barcode..."
                        )
                        Spacer(modifier = Modifier.height(10.dp))
                        Row(
                            modifier = Modifier.fillMaxWidth().padding(bottom = 10.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            LazyRow(modifier = Modifier.weight(1f), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                item {
                                    val selected = uiState.selectedCategoryFilter == null
                                    FilterChip(
                                        selected = selected,
                                        onClick = { viewModel.onCategoryFilterSelected(null) },
                                        label = { Text("All", fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                        shape = RoundedCornerShape(50),
                                        colors = FilterChipDefaults.filterChipColors(
                                            selectedContainerColor = WarmBronze,
                                            selectedLabelColor = Color.White,
                                            containerColor = Color.White,
                                            labelColor = WalnutBrown
                                        ),
                                        border = FilterChipDefaults.filterChipBorder(enabled = true, selected = selected, borderColor = CardBorder)
                                    )
                                }
                                items(uiState.categories) { cat ->
                                    val selected = uiState.selectedCategoryFilter?.id == cat.id
                                    FilterChip(
                                        selected = selected,
                                        onClick = { viewModel.onCategoryFilterSelected(cat) },
                                        label = { Text(cat.name, fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                        shape = RoundedCornerShape(50),
                                        colors = FilterChipDefaults.filterChipColors(
                                            selectedContainerColor = WarmBronze,
                                            selectedLabelColor = Color.White,
                                            containerColor = Color.White,
                                            labelColor = WalnutBrown
                                        ),
                                        border = FilterChipDefaults.filterChipBorder(enabled = true, selected = selected, borderColor = CardBorder)
                                    )
                                }
                            }
                            Spacer(modifier = Modifier.width(8.dp))
                            FilterChip(
                                selected = uiState.isOnlyLowStockFilter,
                                onClick = { viewModel.toggleLowStockFilter() },
                                label = { Text("Low ($lowStockCount)", fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                leadingIcon = { Icon(Icons.Default.Warning, contentDescription = null, modifier = Modifier.size(14.dp)) },
                                shape = RoundedCornerShape(50),
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = Color(0xFFEA580C),
                                    selectedLabelColor = Color.White,
                                    selectedLeadingIconColor = Color.White,
                                    containerColor = Color(0xFFFFF8EE),
                                    labelColor = Color(0xFFEA580C),
                                    iconColor = Color(0xFFEA580C)
                                ),
                                border = FilterChipDefaults.filterChipBorder(
                                    enabled = true,
                                    selected = uiState.isOnlyLowStockFilter,
                                    borderColor = Color(0xFFFED7AA)
                                )
                            )
                        }
                    }
                    HorizontalDivider(thickness = 1.dp, color = CardBorder)
                }
            }

            if (uiState.successMessage.isNotEmpty()) {
                Surface(color = SuccessContainer, modifier = Modifier.fillMaxWidth()) {
                    Row(modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.CheckCircle, contentDescription = null, tint = SuccessGreen, modifier = Modifier.size(18.dp))
                        Spacer(modifier = Modifier.width(8.dp))
                        Text(uiState.successMessage, color = SuccessGreen, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                    }
                }
            }

            if (uiState.filteredProducts.isEmpty()) {
                Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                    Column(horizontalAlignment = Alignment.CenterHorizontally) {
                        Icon(Icons.Default.Inventory2, contentDescription = null, tint = MutedText.copy(alpha = 0.45f), modifier = Modifier.size(44.dp))
                        Spacer(modifier = Modifier.height(8.dp))
                        Text("No furniture products found.", color = MutedText, fontSize = 14.sp)
                    }
                }
            } else {
                LazyColumn(
                    contentPadding = PaddingValues(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp),
                    modifier = Modifier.fillMaxSize()
                ) {
                    // Compact Stock Summary Strip
                    item {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            InventorySummaryPill(
                                label = "Total",
                                count = "$totalCount",
                                bg = Color.White,
                                accent = WarmBronze,
                                border = CardBorder,
                                modifier = Modifier.weight(1f)
                            )
                            InventorySummaryPill(
                                label = "Low Stock",
                                count = "$lowStockCount",
                                bg = Color(0xFFFFF8EE),
                                accent = WarningOrange,
                                border = Color(0xFFFED7AA),
                                modifier = Modifier.weight(1f)
                            )
                            InventorySummaryPill(
                                label = "Out",
                                count = "$outOfStockCount",
                                bg = if (outOfStockCount > 0) DangerContainer else Color(0xFFF0FDF4),
                                accent = if (outOfStockCount > 0) DangerRed else SuccessGreen,
                                border = if (outOfStockCount > 0) DangerRed.copy(alpha = 0.25f) else Color(0xFFBBF7D0),
                                modifier = Modifier.weight(1f)
                            )
                        }
                    }

                    items(uiState.filteredProducts) { product ->
                        InventoryProductCard(
                            product = product,
                            isAdmin = uiState.isAdmin,
                            onClick = { detailProduct = product },
                            onEdit = { viewModel.openProductForm(product) }
                        )
                    }
                }
            }
        }
    }

    detailProduct?.let { selectedProd ->
        ProductDetailSheet(
            product = selectedProd,
            onDismiss = { detailProduct = null },
            onEdit = if (uiState.isAdmin) { { viewModel.openProductForm(selectedProd) } } else null
        )
    }

    if (uiState.showProductFormDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.dismissProductForm() },
            title = { Text(if (uiState.editingProduct == null) "Add Furniture Product" else "Edit Product", fontWeight = FontWeight.Bold, color = WalnutBrown) },
            text = {
                Column(modifier = Modifier.verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    if (uiState.errorMessage.isNotEmpty()) ErrorBanner(uiState.errorMessage, uiState.fieldErrors)
                    OutlinedTextField(value = uiState.formName, onValueChange = { viewModel.onFormNameChanged(it) }, label = { Text("Name *") }, singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formPrice, onValueChange = { viewModel.onFormPriceChanged(it) }, label = { Text("Price ($) *") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formStock, onValueChange = { viewModel.onFormStockChanged(it) }, label = { Text("Stock *") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formSku, onValueChange = { viewModel.onFormSkuChanged(it) }, label = { Text("SKU") }, singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formBarcode, onValueChange = { viewModel.onFormBarcodeChanged(it) }, label = { Text("Barcode") }, singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth())
                }
            },
            confirmButton = { Button(onClick = { viewModel.saveProduct() }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze), shape = RoundedCornerShape(10.dp)) { Text("Save", fontWeight = FontWeight.Bold) } },
            dismissButton = { TextButton(onClick = { viewModel.dismissProductForm() }) { Text("Cancel", color = MutedText) } }
        )
    }

    if (uiState.showAddCategoryDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showAddCategoryDialog(false) },
            title = { Text("Add Furniture Category", fontWeight = FontWeight.Bold, color = WalnutBrown) },
            text = { OutlinedTextField(value = uiState.newCategoryName, onValueChange = { viewModel.onNewCategoryNameChanged(it) }, label = { Text("Category Name *") }, singleLine = true, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) },
            confirmButton = { Button(onClick = { viewModel.addCategory() }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze), shape = RoundedCornerShape(10.dp)) { Text("Save", fontWeight = FontWeight.Bold) } },
            dismissButton = { TextButton(onClick = { viewModel.showAddCategoryDialog(false) }) { Text("Cancel", color = MutedText) } }
        )
    }
}

@Composable
private fun InventorySummaryPill(
    label: String,
    count: String,
    bg: Color,
    accent: Color,
    border: Color,
    modifier: Modifier = Modifier
) {
    Surface(
        modifier = modifier,
        color = bg,
        shape = RoundedCornerShape(12.dp),
        border = BorderStroke(1.dp, border)
    ) {
        Row(
            modifier = Modifier.padding(horizontal = 10.dp, vertical = 8.dp),
            horizontalArrangement = Arrangement.SpaceBetween,
            verticalAlignment = Alignment.CenterVertically
        ) {
            Text(label, fontSize = 11.sp, fontWeight = FontWeight.SemiBold, color = MutedText, maxLines = 1)
            Text(count, fontSize = 14.sp, fontWeight = FontWeight.ExtraBold, color = accent)
        }
    }
}

@Composable
private fun InventoryProductCard(
    product: Product,
    isAdmin: Boolean,
    onClick: () -> Unit,
    onEdit: () -> Unit
) {
    val isOut = product.stockQuantity <= 0
    val isLow = product.isLowStock

    val stockBg = when {
        isOut -> DangerContainer
        isLow -> Color(0xFFFFF3E0)
        else -> SuccessContainer
    }
    val stockColor = when {
        isOut -> DangerRed
        isLow -> Color(0xFFEA580C)
        else -> SuccessGreen
    }
    val stockLabel = when {
        isOut -> "Out of Stock"
        isLow -> "Low: ${product.stockQuantity}"
        else -> "${product.stockQuantity} in stock"
    }

    Card(
        modifier = Modifier.fillMaxWidth().clickable { onClick() },
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth().padding(12.dp),
            verticalAlignment = Alignment.CenterVertically
        ) {
            ProductThumbnail(
                imageUrl = product.imageUrl,
                categoryName = product.categoryName,
                contentDescription = product.name,
                cornerRadius = 14.dp,
                iconSize = 32.dp,
                modifier = Modifier.size(84.dp)
            )

            Spacer(modifier = Modifier.width(12.dp))

            Column(modifier = Modifier.weight(1f)) {
                // Top row: Category pill + Edit button
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Surface(
                        color = Color(0xFFF1F5F3),
                        shape = RoundedCornerShape(6.dp)
                    ) {
                        Text(
                            text = (product.categoryName ?: "Furniture").uppercase(),
                            color = WarmBronze,
                            fontSize = 9.sp,
                            fontWeight = FontWeight.Bold,
                            letterSpacing = 0.5.sp,
                            modifier = Modifier.padding(horizontal = 6.dp, vertical = 2.dp)
                        )
                    }

                    if (isAdmin) {
                        Surface(
                            onClick = onEdit,
                            color = MaterialTheme.colorScheme.primaryContainer.copy(alpha = 0.65f),
                            shape = RoundedCornerShape(8.dp),
                            modifier = Modifier.size(28.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Icon(
                                    Icons.Default.Edit,
                                    contentDescription = "Edit Product",
                                    tint = WarmBronze,
                                    modifier = Modifier.size(14.dp)
                                )
                            }
                        }
                    }
                }

                Spacer(modifier = Modifier.height(4.dp))

                Text(
                    text = product.name,
                    style = MaterialTheme.typography.titleSmall,
                    fontWeight = FontWeight.Bold,
                    color = WalnutBrown,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                    lineHeight = 19.sp
                )

                Spacer(modifier = Modifier.height(3.dp))

                val codeLine = if (!product.barcode.isNullOrBlank()) {
                    "${product.sku}  •  ${product.barcode}"
                } else {
                    product.sku
                }
                Text(
                    text = codeLine,
                    style = MaterialTheme.typography.labelSmall,
                    color = MutedText,
                    fontSize = 11.sp,
                    maxLines = 1,
                    overflow = TextOverflow.Ellipsis
                )

                Spacer(modifier = Modifier.height(8.dp))

                // Bottom row: Price + Single Crisp Stock Badge Pill
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.SpaceBetween,
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Text(
                        text = CurrencyFormatter.format(product.price),
                        style = MaterialTheme.typography.titleMedium,
                        fontWeight = FontWeight.ExtraBold,
                        color = WarmBronze
                    )

                    Surface(
                        color = stockBg,
                        shape = RoundedCornerShape(50)
                    ) {
                        Row(
                            modifier = Modifier.padding(horizontal = 8.dp, vertical = 3.dp),
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            if (isLow || isOut) {
                                Icon(
                                    imageVector = Icons.Default.Warning,
                                    contentDescription = null,
                                    tint = stockColor,
                                    modifier = Modifier.size(11.dp)
                                )
                                Spacer(modifier = Modifier.width(3.dp))
                            }
                            Text(
                                text = stockLabel,
                                color = stockColor,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold
                            )
                        }
                    }
                }
            }
        }
    }
}

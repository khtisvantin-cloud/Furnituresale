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

    Box(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Column(modifier = Modifier.fillMaxSize()) {
            Surface(color = Color.White, shadowElevation = 0.dp) {
                Column {
                    ScreenSectionHeader(
                        title = "Inventory Catalog",
                        subtitle = "${uiState.filteredProducts.size} furniture items",
                        trailingContent = if (uiState.isAdmin) {
                            {
                                Row(horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                    Surface(onClick = { viewModel.showAddCategoryDialog(true) }, color = MaterialTheme.colorScheme.primaryContainer, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(36.dp)) {
                                        Box(contentAlignment = Alignment.Center) { Icon(Icons.Default.Category, contentDescription = "Add Category", tint = WarmBronze, modifier = Modifier.size(18.dp)) }
                                    }
                                    Surface(onClick = { viewModel.openProductForm(null) }, color = WarmBronze, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(36.dp)) {
                                        Box(contentAlignment = Alignment.Center) { Icon(Icons.Default.Add, contentDescription = "Add Furniture", tint = Color.White, modifier = Modifier.size(20.dp)) }
                                    }
                                }
                            }
                        } else null
                    )

                    Column(modifier = Modifier.padding(horizontal = 16.dp)) {
                        ModernSearchBar(query = uiState.searchQuery, onQueryChange = { viewModel.onSearchQueryChanged(it) }, placeholder = "Search furniture, SKU or barcode...")
                        Spacer(modifier = Modifier.height(10.dp))
                        Row(modifier = Modifier.fillMaxWidth().padding(bottom = 10.dp), verticalAlignment = Alignment.CenterVertically) {
                            LazyRow(modifier = Modifier.weight(1f), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
                                item {
                                    val selected = uiState.selectedCategoryFilter == null
                                    FilterChip(
                                        selected = selected,
                                        onClick = { viewModel.onCategoryFilterSelected(null) },
                                        label = { Text("All", fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                        shape = RoundedCornerShape(50),
                                        colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White, containerColor = Color.White, labelColor = WalnutBrown),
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
                                        colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White, containerColor = Color.White, labelColor = WalnutBrown),
                                        border = FilterChipDefaults.filterChipBorder(enabled = true, selected = selected, borderColor = CardBorder)
                                    )
                                }
                            }
                            Spacer(modifier = Modifier.width(8.dp))
                            FilterChip(
                                selected = uiState.isOnlyLowStockFilter,
                                onClick = { viewModel.toggleLowStockFilter() },
                                label = { Text("Low Stock", fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                leadingIcon = { Icon(Icons.Default.Warning, contentDescription = null, modifier = Modifier.size(15.dp)) },
                                shape = RoundedCornerShape(50),
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = Color(0xFFEA580C), selectedLabelColor = Color.White, selectedLeadingIconColor = Color.White,
                                    containerColor = Color.White, labelColor = Color(0xFFEA580C), iconColor = Color(0xFFEA580C)
                                ),
                                border = FilterChipDefaults.filterChipBorder(enabled = true, selected = uiState.isOnlyLowStockFilter, borderColor = Color(0xFFFED7AA))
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
                    Text("No furniture products found.", color = MutedText)
                }
            } else {
                LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.fillMaxSize()) {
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
            title = { Text(if (uiState.editingProduct == null) "Add Furniture Product" else "Edit Product", fontWeight = FontWeight.Bold) },
            text = {
                Column(modifier = Modifier.verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    if (uiState.errorMessage.isNotEmpty()) ErrorBanner(uiState.errorMessage, uiState.fieldErrors)
                    OutlinedTextField(value = uiState.formName, onValueChange = { viewModel.onFormNameChanged(it) }, label = { Text("Name *") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formPrice, onValueChange = { viewModel.onFormPriceChanged(it) }, label = { Text("Price ($) *") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formStock, onValueChange = { viewModel.onFormStockChanged(it) }, label = { Text("Stock *") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formSku, onValueChange = { viewModel.onFormSkuChanged(it) }, label = { Text("SKU") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.formBarcode, onValueChange = { viewModel.onFormBarcodeChanged(it) }, label = { Text("Barcode") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                }
            },
            confirmButton = { Button(onClick = { viewModel.saveProduct() }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) { Text("Save") } },
            dismissButton = { TextButton(onClick = { viewModel.dismissProductForm() }) { Text("Cancel") } }
        )
    }

    if (uiState.showAddCategoryDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showAddCategoryDialog(false) },
            title = { Text("Add Furniture Category") },
            text = { OutlinedTextField(value = uiState.newCategoryName, onValueChange = { viewModel.onNewCategoryNameChanged(it) }, label = { Text("Category Name *") }, singleLine = true, modifier = Modifier.fillMaxWidth()) },
            confirmButton = { Button(onClick = { viewModel.addCategory() }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) { Text("Save") } },
            dismissButton = { TextButton(onClick = { viewModel.showAddCategoryDialog(false) }) { Text("Cancel") } }
        )
    }
}

@Composable
private fun InventoryProductCard(product: Product, isAdmin: Boolean, onClick: () -> Unit, onEdit: () -> Unit) {
    Card(
        modifier = Modifier.fillMaxWidth().clickable { onClick() },
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Row(modifier = Modifier.fillMaxWidth().padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            ProductThumbnail(imageUrl = product.imageUrl, categoryName = product.categoryName, contentDescription = product.name, cornerRadius = 12.dp, iconSize = 30.dp, modifier = Modifier.size(74.dp))
            Spacer(modifier = Modifier.width(12.dp))
            Column(modifier = Modifier.weight(1f)) {
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.Top) {
                    Text(product.name, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = WalnutBrown, maxLines = 2, overflow = TextOverflow.Ellipsis, modifier = Modifier.weight(1f))
                    if (product.isLowStock) {
                        Spacer(Modifier.width(6.dp))
                        LowStockBadge(product.stockQuantity, product.reorderLevel)
                    }
                }
                Text("Category: ${product.categoryName ?: "Furniture"}", style = MaterialTheme.typography.bodySmall, color = MutedText)
                val codeLine = if (!product.barcode.isNullOrBlank()) {
                    "SKU: ${product.sku} • Barcode: ${product.barcode}"
                } else {
                    "SKU: ${product.sku}"
                }
                Text(codeLine, style = MaterialTheme.typography.labelSmall, color = MutedText, maxLines = 1, overflow = TextOverflow.Ellipsis)
                Spacer(Modifier.height(6.dp))
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                    Text(CurrencyFormatter.format(product.price), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WarmBronze)
                    Text("In Stock: ${product.stockQuantity} units", style = MaterialTheme.typography.labelMedium, fontWeight = FontWeight.Bold, color = if (product.isLowStock) WarningOrange else SuccessGreen)
                }
            }
            if (isAdmin) {
                IconButton(onClick = onEdit, modifier = Modifier.size(34.dp)) {
                    Icon(Icons.Default.Edit, contentDescription = "Edit", tint = WarmBronze, modifier = Modifier.size(18.dp))
                }
            }
        }
    }
}

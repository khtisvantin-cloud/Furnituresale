package com.example.salesfurniture.ui.pos

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.grid.GridCells
import androidx.compose.foundation.lazy.grid.LazyVerticalGrid
import androidx.compose.foundation.lazy.grid.items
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
import com.example.salesfurniture.ui.components.BarcodeScannerDialog
import com.example.salesfurniture.ui.components.ErrorBanner
import com.example.salesfurniture.ui.components.LowStockBadge
import com.example.salesfurniture.ui.components.ModernSearchBar
import com.example.salesfurniture.ui.components.ProductDetailSheet
import com.example.salesfurniture.ui.components.ProductThumbnail
import com.example.salesfurniture.ui.theme.CardBorder
import com.example.salesfurniture.ui.theme.MutedText
import com.example.salesfurniture.ui.theme.WalnutBrown
import com.example.salesfurniture.ui.theme.WarmBronze
import java.math.BigDecimal

@Composable
fun PosScreen(
    viewModel: PosViewModel,
    onNavigateToShift: () -> Unit
) {
    val uiState by viewModel.uiState.collectAsState()
    var isCartExpanded by remember { mutableStateOf(false) }
    var detailProduct by remember { mutableStateOf<Product?>(null) }

    LaunchedEffect(uiState.cartItems.size) {
        if (uiState.cartItems.isNotEmpty()) isCartExpanded = true
    }

    LaunchedEffect(Unit) {
        viewModel.loadData()
    }

    BoxWithConstraints(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.background)
    ) {
        val isTablet = maxWidth >= 720.dp

        if (isTablet) {
            Row(modifier = Modifier.fillMaxSize()) {
                Column(modifier = Modifier.weight(1.4f).fillMaxHeight().padding(14.dp)) {
                    CatalogSection(viewModel = viewModel, uiState = uiState, onProductClick = { detailProduct = it })
                }
                VerticalDivider(color = CardBorder)
                Column(modifier = Modifier.weight(1f).fillMaxHeight().background(MaterialTheme.colorScheme.surface).padding(14.dp)) {
                    CartSection(viewModel = viewModel, uiState = uiState)
                }
            }
        } else {
            Column(modifier = Modifier.fillMaxSize().padding(horizontal = 12.dp, vertical = 10.dp)) {
                Box(modifier = Modifier.weight(1f)) {
                    CatalogSection(viewModel = viewModel, uiState = uiState, onProductClick = { detailProduct = it })
                }

                Spacer(modifier = Modifier.height(8.dp))

                Card(
                    modifier = Modifier
                        .fillMaxWidth()
                        .then(if (isCartExpanded && uiState.cartItems.isNotEmpty()) Modifier.heightIn(max = 320.dp) else Modifier.wrapContentHeight()),
                    shape = RoundedCornerShape(18.dp),
                    colors = CardDefaults.cardColors(containerColor = MaterialTheme.colorScheme.surface),
                    border = BorderStroke(1.dp, CardBorder),
                    elevation = CardDefaults.cardElevation(defaultElevation = 4.dp)
                ) {
                    Column(modifier = Modifier.padding(14.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth().clickable { isCartExpanded = !isCartExpanded },
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Row(verticalAlignment = Alignment.CenterVertically) {
                                Surface(color = WarmBronze, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(34.dp)) {
                                    Box(contentAlignment = Alignment.Center) {
                                        Icon(Icons.Default.ShoppingCart, contentDescription = null, tint = Color.White, modifier = Modifier.size(18.dp))
                                    }
                                }
                                Spacer(modifier = Modifier.width(10.dp))
                                Column {
                                    Text("Cart (${uiState.cartTotalItemCount} items)", style = MaterialTheme.typography.labelMedium, color = MutedText)
                                    Text(CurrencyFormatter.format(uiState.cartSubtotal), style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
                                }
                            }

                            Surface(color = MaterialTheme.colorScheme.primaryContainer, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(32.dp)) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(
                                        imageVector = if (isCartExpanded) Icons.Default.KeyboardArrowDown else Icons.Default.KeyboardArrowUp,
                                        contentDescription = "Toggle Cart",
                                        tint = WarmBronze
                                    )
                                }
                            }
                        }

                        if (isCartExpanded && uiState.cartItems.isNotEmpty()) {
                            Spacer(modifier = Modifier.height(10.dp))
                            HorizontalDivider(color = CardBorder)
                            Spacer(modifier = Modifier.height(8.dp))
                            CartSection(viewModel = viewModel, uiState = uiState)
                        }
                    }
                }
            }
        }
    }

    detailProduct?.let { selectedProd ->
        ProductDetailSheet(
            product = selectedProd,
            onDismiss = { detailProduct = null },
            onAddToCart = { qty -> viewModel.addToCart(selectedProd, qty) }
        )
    }

    if (uiState.showBarcodeScanner) {
        BarcodeScannerDialog(
            onDismiss = { viewModel.setBarcodeScannerVisible(false) },
            onBarcodeScanned = { viewModel.onBarcodeScanned(it) }
        )
    }

    if (uiState.showCheckoutDialog) {
        CheckoutModal(viewModel = viewModel, uiState = uiState)
    }

    if (uiState.showShiftGateDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.setShiftGateDialogVisible(false) },
            icon = { Icon(Icons.Default.Lock, contentDescription = null, tint = MaterialTheme.colorScheme.error) },
            title = { Text("Shift Gate Required") },
            text = { Text("No active cashier shift is currently open. You must open a shift before creating POS sales.") },
            confirmButton = {
                Button(onClick = { viewModel.setShiftGateDialogVisible(false); onNavigateToShift() }) {
                    Text("Go to Shift Management")
                }
            },
            dismissButton = {
                TextButton(onClick = { viewModel.setShiftGateDialogVisible(false) }) { Text("Cancel") }
            }
        )
    }

    uiState.lastCompletedOrder?.let { order ->
        AlertDialog(
            onDismissRequest = { viewModel.dismissLastCompletedOrder() },
            icon = { Icon(Icons.Default.CheckCircle, contentDescription = null, tint = Color(0xFF15803D), modifier = Modifier.size(44.dp)) },
            title = { Text("Sale Completed!") },
            text = {
                Column {
                    Text("Order #${order.orderNumber}", fontWeight = FontWeight.Bold)
                    Text("Customer: ${order.customerName}")
                    Text("Total: ${CurrencyFormatter.format(order.total)}")
                    Text("Paid: ${CurrencyFormatter.format(order.paidAmount)}")
                }
            },
            confirmButton = {
                Button(onClick = { viewModel.dismissLastCompletedOrder() }) { Text("New Sale") }
            }
        )
    }
}

@Composable
fun CatalogSection(
    viewModel: PosViewModel,
    uiState: PosUiState,
    onProductClick: (Product) -> Unit
) {
    Column(modifier = Modifier.fillMaxSize()) {
        if (uiState.errorMessage.isNotEmpty()) {
            ErrorBanner(message = uiState.errorMessage)
            Spacer(modifier = Modifier.height(8.dp))
        }

        ModernSearchBar(
            query = uiState.searchQuery,
            onQueryChange = { viewModel.onSearchQueryChanged(it) },
            placeholder = "Search furniture, SKU or barcode...",
            onScanBarcode = { viewModel.setBarcodeScannerVisible(true) }
        )

        Spacer(modifier = Modifier.height(8.dp))

        LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp), contentPadding = PaddingValues(vertical = 2.dp)) {
            item {
                val sel = uiState.selectedCategory == null
                FilterChip(
                    selected = sel,
                    onClick = { viewModel.onCategorySelected(null) },
                    label = { Text("All Categories", fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                    shape = RoundedCornerShape(50),
                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White, containerColor = Color.White, labelColor = WalnutBrown),
                    border = FilterChipDefaults.filterChipBorder(enabled = true, selected = sel, borderColor = CardBorder)
                )
            }
            items(uiState.categories) { cat ->
                val sel = uiState.selectedCategory?.id == cat.id
                FilterChip(
                    selected = sel,
                    onClick = { viewModel.onCategorySelected(cat) },
                    label = { Text(cat.name, fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                    shape = RoundedCornerShape(50),
                    colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White, containerColor = Color.White, labelColor = WalnutBrown),
                    border = FilterChipDefaults.filterChipBorder(enabled = true, selected = sel, borderColor = CardBorder)
                )
            }
        }

        Spacer(modifier = Modifier.height(8.dp))

        if (uiState.filteredProducts.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Text("No furniture found matching criteria.", color = MutedText)
            }
        } else {
            LazyVerticalGrid(
                columns = GridCells.Adaptive(minSize = 152.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
                horizontalArrangement = Arrangement.spacedBy(12.dp),
                contentPadding = PaddingValues(bottom = 6.dp),
                modifier = Modifier.fillMaxSize()
            ) {
                items(uiState.filteredProducts) { product ->
                    ProductPosCard(
                        product = product,
                        onProductClick = { onProductClick(product) },
                        onAddToCart = { viewModel.addToCart(product) }
                    )
                }
            }
        }
    }
}

@Composable
fun ProductPosCard(
    product: Product,
    onProductClick: () -> Unit,
    onAddToCart: () -> Unit
) {
    Card(
        modifier = Modifier.fillMaxWidth().clickable { onProductClick() },
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(modifier = Modifier.padding(10.dp)) {
            Box(modifier = Modifier.fillMaxWidth().height(112.dp)) {
                ProductThumbnail(
                    imageUrl = product.imageUrl,
                    categoryName = product.categoryName,
                    contentDescription = product.name,
                    cornerRadius = 12.dp,
                    iconSize = 38.dp,
                    modifier = Modifier.fillMaxSize()
                )
                if (product.isLowStock) {
                    Box(modifier = Modifier.align(Alignment.TopEnd).padding(6.dp)) {
                        LowStockBadge(stockQuantity = product.stockQuantity, reorderLevel = product.reorderLevel)
                    }
                }
            }

            Spacer(modifier = Modifier.height(8.dp))

            Text(
                text = product.name,
                style = MaterialTheme.typography.titleSmall,
                fontWeight = FontWeight.Bold,
                color = WalnutBrown,
                maxLines = 2,
                minLines = 2,
                overflow = TextOverflow.Ellipsis,
                lineHeight = 18.sp
            )

            Spacer(modifier = Modifier.height(2.dp))
            Text(text = product.sku, style = MaterialTheme.typography.labelSmall, color = MutedText, maxLines = 1, overflow = TextOverflow.Ellipsis)
            Spacer(modifier = Modifier.height(4.dp))

            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Text(text = CurrencyFormatter.format(product.price), style = MaterialTheme.typography.bodyLarge, fontWeight = FontWeight.ExtraBold, color = WarmBronze)
                IconButton(
                    onClick = onAddToCart,
                    modifier = Modifier.size(32.dp).background(MaterialTheme.colorScheme.primaryContainer, RoundedCornerShape(50))
                ) {
                    Icon(imageVector = Icons.Default.Add, contentDescription = "Add", tint = WarmBronze, modifier = Modifier.size(20.dp))
                }
            }
        }
    }
}

@Composable
private fun CartSection(viewModel: PosViewModel, uiState: PosUiState) {
    Column(modifier = Modifier.fillMaxWidth()) {
        LazyColumn(modifier = Modifier.weight(1f, fill = false).heightIn(max = 160.dp), verticalArrangement = Arrangement.spacedBy(6.dp)) {
            items(uiState.cartItems) { item ->
                Row(modifier = Modifier.fillMaxWidth(), verticalAlignment = Alignment.CenterVertically, horizontalArrangement = Arrangement.SpaceBetween) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text(item.product.name, style = MaterialTheme.typography.bodySmall, fontWeight = FontWeight.Bold, maxLines = 1, overflow = TextOverflow.Ellipsis)
                        Text(CurrencyFormatter.format(item.subtotal), style = MaterialTheme.typography.labelSmall, color = WarmBronze)
                    }
                    Row(verticalAlignment = Alignment.CenterVertically) {
                        IconButton(onClick = { viewModel.updateCartQuantity(item.product.id, -1) }, modifier = Modifier.size(28.dp)) {
                            Icon(Icons.Default.Remove, contentDescription = "Decrease", modifier = Modifier.size(16.dp))
                        }
                        Text("${item.quantity}", fontWeight = FontWeight.Bold, modifier = Modifier.padding(horizontal = 6.dp))
                        IconButton(onClick = { viewModel.updateCartQuantity(item.product.id, 1) }, modifier = Modifier.size(28.dp)) {
                            Icon(Icons.Default.Add, contentDescription = "Increase", modifier = Modifier.size(16.dp))
                        }
                    }
                }
            }
        }

        Spacer(modifier = Modifier.height(8.dp))
        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(8.dp)) {
            OutlinedButton(onClick = { viewModel.clearCart() }, shape = RoundedCornerShape(12.dp), modifier = Modifier.weight(0.4f)) {
                Text("Clear", fontSize = 13.sp)
            }
            Button(
                onClick = { viewModel.startCheckout() },
                colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                shape = RoundedCornerShape(12.dp),
                modifier = Modifier.weight(0.6f)
            ) {
                Text("Checkout • ${CurrencyFormatter.format(uiState.cartSubtotal)}", fontWeight = FontWeight.Bold, fontSize = 13.sp, maxLines = 1)
            }
        }
    }
}

@Composable
private fun CheckoutModal(viewModel: PosViewModel, uiState: PosUiState) {
    AlertDialog(
        onDismissRequest = { viewModel.setCheckoutDialogVisible(false) },
        title = { Text("Complete POS Sale", fontWeight = FontWeight.Bold) },
        text = {
            Column(modifier = Modifier.verticalScroll(rememberScrollState()), verticalArrangement = Arrangement.spacedBy(10.dp)) {
                Text("Total: ${CurrencyFormatter.format(uiState.cartSubtotal)}", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WarmBronze)
                OutlinedTextField(
                    value = uiState.paymentAmountInput,
                    onValueChange = { viewModel.onPaymentAmountChanged(it) },
                    label = { Text("Amount Paid ($)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true,
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.fillMaxWidth()
                )
                Row(horizontalArrangement = Arrangement.spacedBy(6.dp)) {
                    listOf("CASH", "CARD", "BANK_TRANSFER").forEach { m ->
                        val sel = uiState.selectedPaymentMethod == m
                        FilterChip(
                            selected = sel,
                            onClick = { viewModel.onPaymentMethodChanged(m) },
                            label = { Text(m.replace("_", " "), fontSize = 11.sp) },
                            colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White)
                        )
                    }
                }
            }
        },
        confirmButton = {
            Button(onClick = { viewModel.processCheckout() }, enabled = !uiState.isLoading, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) {
                Text("Confirm Sale", fontWeight = FontWeight.Bold)
            }
        },
        dismissButton = {
            TextButton(onClick = { viewModel.setCheckoutDialogVisible(false) }) { Text("Cancel") }
        }
    )
}

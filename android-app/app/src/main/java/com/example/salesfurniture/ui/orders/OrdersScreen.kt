package com.example.salesfurniture.ui.orders

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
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
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.data.model.Order
import com.example.salesfurniture.domain.CurrencyFormatter
import com.example.salesfurniture.ui.components.ModernSearchBar
import com.example.salesfurniture.ui.components.ScreenSectionHeader
import com.example.salesfurniture.ui.components.formatDisplayDate
import com.example.salesfurniture.ui.theme.*
import java.math.BigDecimal

@Composable
fun OrdersScreen(viewModel: OrdersViewModel) {
    val uiState by viewModel.uiState.collectAsState()
    LaunchedEffect(Unit) { viewModel.loadOrders() }

    val totalFilteredValue = remember(uiState.filteredOrders) {
        uiState.filteredOrders.fold(BigDecimal.ZERO) { acc, o -> acc.add(o.total ?: BigDecimal.ZERO) }
    }
    val totalFilteredPaid = remember(uiState.filteredOrders) {
        uiState.filteredOrders.fold(BigDecimal.ZERO) { acc, o -> acc.add(o.paidAmount ?: BigDecimal.ZERO) }
    }
    val totalFilteredDue = remember(uiState.filteredOrders) {
        uiState.filteredOrders.fold(BigDecimal.ZERO) { acc, o -> acc.add(o.balanceDue ?: BigDecimal.ZERO) }
    }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.background)
    ) {
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column(modifier = Modifier.fillMaxWidth()) {
                ScreenSectionHeader(
                    title = "Orders & Balances",
                    subtitle = "${uiState.filteredOrders.size} orders found",
                    trailingContent = {
                        Surface(
                            onClick = { viewModel.loadOrders() },
                            color = MaterialTheme.colorScheme.primaryContainer,
                            shape = CircleShape,
                            modifier = Modifier.size(36.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                Icon(
                                    imageVector = Icons.Default.Refresh,
                                    contentDescription = "Refresh Orders",
                                    tint = WarmBronze,
                                    modifier = Modifier.size(18.dp)
                                )
                            }
                        }
                    }
                )
                Column(modifier = Modifier.padding(horizontal = 16.dp)) {
                    ModernSearchBar(
                        query = uiState.searchQuery,
                        onQueryChange = { viewModel.onSearchQueryChanged(it) },
                        placeholder = "Search Order # or Customer..."
                    )
                    Spacer(modifier = Modifier.height(10.dp))
                    val filters = listOf(
                        "ALL" to "All Orders",
                        "PAID" to "Paid",
                        "PARTIAL" to "Unpaid / Deposit",
                        "RETURNED" to "Returned"
                    )
                    LazyRow(
                        horizontalArrangement = Arrangement.spacedBy(8.dp),
                        contentPadding = PaddingValues(bottom = 10.dp, end = 16.dp)
                    ) {
                        items(filters) { (key, label) ->
                            val selected = uiState.selectedStatusFilter == key
                            FilterChip(
                                selected = selected,
                                onClick = { viewModel.onStatusFilterChanged(key) },
                                label = { Text(label, fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                shape = RoundedCornerShape(50),
                                colors = FilterChipDefaults.filterChipColors(
                                    selectedContainerColor = WarmBronze,
                                    selectedLabelColor = Color.White,
                                    containerColor = Color.White,
                                    labelColor = WalnutBrown
                                ),
                                border = FilterChipDefaults.filterChipBorder(
                                    enabled = true,
                                    selected = selected,
                                    borderColor = CardBorder
                                )
                            )
                        }
                    }
                }
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        if (uiState.filteredOrders.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Column(horizontalAlignment = Alignment.CenterHorizontally) {
                    Icon(
                        imageVector = Icons.Default.ReceiptLong,
                        contentDescription = null,
                        tint = MutedText.copy(alpha = 0.45f),
                        modifier = Modifier.size(44.dp)
                    )
                    Spacer(modifier = Modifier.height(8.dp))
                    Text("No orders match the filter criteria.", color = MutedText, fontSize = 14.sp)
                }
            }
        } else {
            LazyColumn(
                contentPadding = PaddingValues(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp),
                modifier = Modifier.fillMaxSize()
            ) {
                // Summary Banner for Filtered Orders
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
                                .padding(horizontal = 16.dp, vertical = 14.dp)
                        ) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                OrderSummaryColumn(
                                    label = "Total Value",
                                    value = CurrencyFormatter.format(totalFilteredValue),
                                    valueColor = Color.White,
                                    modifier = Modifier.weight(1f)
                                )
                                OrderSummaryColumn(
                                    label = "Collected",
                                    value = CurrencyFormatter.format(totalFilteredPaid),
                                    valueColor = Color(0xFFA7F3D0),
                                    horizontalAlignment = Alignment.CenterHorizontally,
                                    modifier = Modifier.weight(1f)
                                )
                                OrderSummaryColumn(
                                    label = "Balance Due",
                                    value = CurrencyFormatter.format(totalFilteredDue),
                                    valueColor = if (totalFilteredDue > BigDecimal.ZERO) Color(0xFFFCA5A5) else Color(0xFFF2E3C6),
                                    horizontalAlignment = Alignment.End,
                                    modifier = Modifier.weight(1f)
                                )
                            }
                        }
                    }
                }

                items(uiState.filteredOrders) { order ->
                    ModernOrderCard(
                        order = order,
                        onClick = { viewModel.selectOrder(order) },
                        onRecordPaymentQuick = {
                            viewModel.selectOrder(order)
                            viewModel.showRecordPaymentDialog(true)
                        }
                    )
                }
            }
        }
    }

    // Polished Receipt Detail Dialog
    uiState.selectedOrder?.let { order ->
        if (!uiState.showRecordPaymentDialog) {
            val displayNum = if (order.orderNumber.all { it.isDigit() }) "Order #${order.orderNumber}" else order.orderNumber
            AlertDialog(
                onDismissRequest = { viewModel.selectOrder(null) },
                title = {
                    Row(
                        modifier = Modifier.fillMaxWidth(),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text(displayNum, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
                            Text(formatDisplayDate(order.createdAt), color = MutedText, fontSize = 12.sp)
                        }
                    }
                },
                text = {
                    Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Default.Person, null, tint = WarmBronze, modifier = Modifier.size(16.dp))
                            Spacer(Modifier.width(6.dp))
                            Text(order.customerName ?: "Walk-in Customer", fontWeight = FontWeight.SemiBold, color = WalnutBrown, fontSize = 14.sp)
                        }
                        HorizontalDivider(color = CardBorder)
                        order.items.forEach { item ->
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.Top
                            ) {
                                Text(
                                    text = "${item.quantity}× ${item.productName}",
                                    fontSize = 13.sp,
                                    color = WalnutBrown,
                                    modifier = Modifier.weight(1f)
                                )
                                Spacer(Modifier.width(8.dp))
                                Text(
                                    text = CurrencyFormatter.format(item.subtotal),
                                    fontSize = 13.sp,
                                    fontWeight = FontWeight.Bold,
                                    color = WalnutBrown
                                )
                            }
                        }
                        HorizontalDivider(color = CardBorder)
                        Surface(
                            color = MaterialTheme.colorScheme.background,
                            shape = RoundedCornerShape(12.dp),
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Column(
                                modifier = Modifier.padding(12.dp),
                                verticalArrangement = Arrangement.spacedBy(4.dp)
                            ) {
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                    Text("Total", fontSize = 13.sp, color = MutedText)
                                    Text(CurrencyFormatter.format(order.total), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown)
                                }
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                    Text("Paid", fontSize = 13.sp, color = MutedText)
                                    Text(CurrencyFormatter.format(order.paidAmount), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SuccessGreen)
                                }
                                Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                    Text("Balance Due", fontSize = 13.sp, fontWeight = FontWeight.SemiBold, color = WalnutBrown)
                                    Text(
                                        text = CurrencyFormatter.format(order.balanceDue),
                                        fontWeight = FontWeight.ExtraBold,
                                        fontSize = 14.sp,
                                        color = if (order.balanceDue > BigDecimal.ZERO) DangerRed else SuccessGreen
                                    )
                                }
                            }
                        }
                    }
                },
                confirmButton = {
                    if (order.balanceDue > BigDecimal.ZERO) {
                        Button(
                            onClick = { viewModel.showRecordPaymentDialog(true) },
                            colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                            shape = RoundedCornerShape(10.dp)
                        ) {
                            Text("Record Payment", fontWeight = FontWeight.Bold)
                        }
                    }
                },
                dismissButton = {
                    TextButton(onClick = { viewModel.selectOrder(null) }) { Text("Close", color = MutedText) }
                }
            )
        }
    }

    if (uiState.showRecordPaymentDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showRecordPaymentDialog(false) },
            title = { Text("Record Payment", fontWeight = FontWeight.Bold, color = WalnutBrown) },
            text = {
                OutlinedTextField(
                    value = uiState.paymentAmountInput,
                    onValueChange = { viewModel.onPaymentAmountChanged(it) },
                    label = { Text("Amount ($)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true,
                    shape = RoundedCornerShape(12.dp),
                    modifier = Modifier.fillMaxWidth()
                )
            },
            confirmButton = {
                Button(
                    onClick = { viewModel.submitPayment() },
                    colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                    shape = RoundedCornerShape(10.dp)
                ) {
                    Text("Submit", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(onClick = { viewModel.showRecordPaymentDialog(false) }) { Text("Cancel", color = MutedText) }
            }
        )
    }
}

@Composable
private fun OrderSummaryColumn(
    label: String,
    value: String,
    valueColor: Color,
    horizontalAlignment: Alignment.Horizontal = Alignment.Start,
    modifier: Modifier = Modifier
) {
    Column(modifier = modifier, horizontalAlignment = horizontalAlignment) {
        Text(
            text = label,
            color = Color.White.copy(alpha = 0.72f),
            fontSize = 10.sp,
            fontWeight = FontWeight.SemiBold
        )
        Spacer(modifier = Modifier.height(2.dp))
        Text(
            text = value,
            color = valueColor,
            fontSize = 14.sp,
            fontWeight = FontWeight.ExtraBold,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun ModernOrderCard(
    order: Order,
    onClick: () -> Unit,
    onRecordPaymentQuick: () -> Unit
) {
    val isReturned = order.status.equals("RETURNED", ignoreCase = true)
    val isPaid = order.balanceDue <= BigDecimal.ZERO && !isReturned

    val (statusBg, statusColor, statusLabel) = when {
        isReturned -> Triple(DangerContainer, DangerRed, "RETURNED")
        isPaid -> Triple(SuccessContainer, SuccessGreen, "PAID FULL")
        else -> Triple(WarningContainer, WarningOrange, order.status.uppercase())
    }

    Card(
        modifier = Modifier.fillMaxWidth().clickable { onClick() },
        shape = RoundedCornerShape(18.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                    Surface(
                        color = MaterialTheme.colorScheme.primaryContainer,
                        shape = RoundedCornerShape(10.dp),
                        modifier = Modifier.size(36.dp)
                    ) {
                        Box(contentAlignment = Alignment.Center) {
                            Icon(
                                imageVector = Icons.Default.Receipt,
                                contentDescription = null,
                                tint = WarmBronze,
                                modifier = Modifier.size(18.dp)
                            )
                        }
                    }
                    Spacer(Modifier.width(10.dp))
                    Column {
                        val displayOrderNum = if (order.orderNumber.all { it.isDigit() }) "Order #${order.orderNumber}" else order.orderNumber
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Text(
                                text = displayOrderNum,
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.ExtraBold,
                                color = WalnutBrown
                            )
                            if (order.items.isNotEmpty()) {
                                Spacer(Modifier.width(6.dp))
                                Text(
                                    text = "• ${order.items.sumOf { it.quantity }} items",
                                    fontSize = 11.sp,
                                    color = MutedText,
                                    fontWeight = FontWeight.Medium
                                )
                            }
                        }
                        Text(
                            text = formatDisplayDate(order.createdAt),
                            style = MaterialTheme.typography.labelSmall,
                            color = MutedText,
                            fontSize = 11.sp
                        )
                    }
                }

                Surface(color = statusBg, shape = RoundedCornerShape(50)) {
                    Text(
                        text = statusLabel,
                        color = statusColor,
                        fontWeight = FontWeight.Bold,
                        fontSize = 10.sp,
                        letterSpacing = 0.4.sp,
                        modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
                    )
                }
            }

            Spacer(Modifier.height(10.dp))

            Row(
                modifier = Modifier.fillMaxWidth(),
                verticalAlignment = Alignment.CenterVertically,
                horizontalArrangement = Arrangement.SpaceBetween
            ) {
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                    Icon(Icons.Default.Person, contentDescription = null, tint = MutedText, modifier = Modifier.size(15.dp))
                    Spacer(Modifier.width(6.dp))
                    Text(
                        text = order.customerName ?: "Walk-in Customer",
                        style = MaterialTheme.typography.bodyMedium,
                        fontWeight = FontWeight.SemiBold,
                        color = WalnutBrown,
                        maxLines = 1,
                        overflow = TextOverflow.Ellipsis
                    )
                }
                Icon(Icons.Default.ChevronRight, contentDescription = "View Details", tint = MutedText, modifier = Modifier.size(18.dp))
            }

            Spacer(Modifier.height(10.dp))

            Surface(
                color = Color(0xFFF6F9F7),
                shape = RoundedCornerShape(12.dp),
                border = BorderStroke(1.dp, CardBorder.copy(alpha = 0.6f)),
                modifier = Modifier.fillMaxWidth()
            ) {
                Row(
                    modifier = Modifier
                        .fillMaxWidth()
                        .padding(vertical = 10.dp, horizontal = 12.dp),
                    verticalAlignment = Alignment.CenterVertically
                ) {
                    Column(modifier = Modifier.weight(1f)) {
                        Text("Total", fontSize = 10.sp, color = MutedText, fontWeight = FontWeight.Medium)
                        Spacer(Modifier.height(2.dp))
                        Text(CurrencyFormatter.format(order.total), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown)
                    }
                    Box(modifier = Modifier.width(1.dp).height(26.dp).background(CardBorder))
                    Column(modifier = Modifier.weight(1f), horizontalAlignment = Alignment.CenterHorizontally) {
                        Text("Paid", fontSize = 10.sp, color = MutedText, fontWeight = FontWeight.Medium)
                        Spacer(Modifier.height(2.dp))
                        Text(CurrencyFormatter.format(order.paidAmount), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SuccessGreen)
                    }
                    Box(modifier = Modifier.width(1.dp).height(26.dp).background(CardBorder))
                    Column(modifier = Modifier.weight(1f), horizontalAlignment = Alignment.End) {
                        Text("Balance Due", fontSize = 10.sp, color = MutedText, fontWeight = FontWeight.Medium)
                        Spacer(Modifier.height(2.dp))
                        Text(
                            text = CurrencyFormatter.format(order.balanceDue),
                            fontWeight = FontWeight.ExtraBold,
                            fontSize = 13.sp,
                            color = if (order.balanceDue > BigDecimal.ZERO) DangerRed else WalnutBrown
                        )
                    }
                }
            }

            if (order.balanceDue > BigDecimal.ZERO) {
                Spacer(Modifier.height(10.dp))
                Button(
                    onClick = onRecordPaymentQuick,
                    modifier = Modifier.fillMaxWidth().height(38.dp),
                    shape = RoundedCornerShape(10.dp),
                    colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)
                ) {
                    Icon(Icons.Default.Payments, contentDescription = null, modifier = Modifier.size(16.dp))
                    Spacer(Modifier.width(6.dp))
                    Text("Record Payment (${CurrencyFormatter.format(order.balanceDue)})", fontSize = 12.sp, fontWeight = FontWeight.Bold)
                }
            }
        }
    }
}

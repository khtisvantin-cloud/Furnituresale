package com.example.salesfurniture.ui.orders

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.text.KeyboardOptions
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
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

    Column(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column(modifier = Modifier.fillMaxWidth()) {
                ScreenSectionHeader(title = "Orders & Balances", subtitle = "${uiState.filteredOrders.size} orders found")
                Column(modifier = Modifier.padding(horizontal = 16.dp)) {
                    ModernSearchBar(query = uiState.searchQuery, onQueryChange = { viewModel.onSearchQueryChanged(it) }, placeholder = "Search Order # or Customer...")
                    Spacer(modifier = Modifier.height(10.dp))
                    val filters = listOf("ALL" to "All Orders", "PAID" to "Paid", "PARTIAL" to "Unpaid / Deposit", "RETURNED" to "Returned")
                    LazyRow(horizontalArrangement = Arrangement.spacedBy(8.dp), contentPadding = PaddingValues(bottom = 10.dp, end = 16.dp)) {
                        items(filters) { (key, label) ->
                            val selected = uiState.selectedStatusFilter == key
                            FilterChip(
                                selected = selected,
                                onClick = { viewModel.onStatusFilterChanged(key) },
                                label = { Text(label, fontSize = 12.sp, fontWeight = FontWeight.SemiBold) },
                                shape = RoundedCornerShape(50),
                                colors = FilterChipDefaults.filterChipColors(selectedContainerColor = WarmBronze, selectedLabelColor = Color.White, containerColor = Color.White, labelColor = WalnutBrown),
                                border = FilterChipDefaults.filterChipBorder(enabled = true, selected = selected, borderColor = CardBorder)
                            )
                        }
                    }
                }
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        if (uiState.filteredOrders.isEmpty()) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                Text("No orders match the filter criteria.", color = MutedText)
            }
        } else {
            LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(12.dp), modifier = Modifier.fillMaxSize()) {
                items(uiState.filteredOrders) { order ->
                    ModernOrderCard(
                        order = order,
                        onClick = { viewModel.selectOrder(order) },
                        onRecordPaymentQuick = { viewModel.selectOrder(order); viewModel.showRecordPaymentDialog(true) }
                    )
                }
            }
        }
    }

    uiState.selectedOrder?.let { order ->
        if (!uiState.showRecordPaymentDialog) {
            AlertDialog(
                onDismissRequest = { viewModel.selectOrder(null) },
                title = { Text("Order #${order.orderNumber}", fontWeight = FontWeight.Bold) },
                text = {
                    Column(verticalArrangement = Arrangement.spacedBy(6.dp)) {
                        Text("Customer: ${order.customerName ?: "Walk-in"}")
                        Text("Date: ${formatDisplayDate(order.createdAt)}", color = MutedText, fontSize = 12.sp)
                        HorizontalDivider(color = CardBorder)
                        order.items.forEach { item ->
                            Text("• ${item.productName} x${item.quantity} — ${CurrencyFormatter.format(item.subtotal)}", fontSize = 13.sp)
                        }
                        HorizontalDivider(color = CardBorder)
                        Text("Total: ${CurrencyFormatter.format(order.total)}", fontWeight = FontWeight.Bold)
                        Text("Paid: ${CurrencyFormatter.format(order.paidAmount)}", color = SuccessGreen, fontWeight = FontWeight.Bold)
                        Text("Balance Due: ${CurrencyFormatter.format(order.balanceDue)}", color = if (order.balanceDue > BigDecimal.ZERO) DangerRed else WalnutBrown, fontWeight = FontWeight.Bold)
                    }
                },
                confirmButton = {
                    if (order.balanceDue > BigDecimal.ZERO) {
                        Button(onClick = { viewModel.showRecordPaymentDialog(true) }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) {
                            Text("Record Payment")
                        }
                    }
                },
                dismissButton = { TextButton(onClick = { viewModel.selectOrder(null) }) { Text("Close") } }
            )
        }
    }

    if (uiState.showRecordPaymentDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showRecordPaymentDialog(false) },
            title = { Text("Record Payment") },
            text = {
                OutlinedTextField(
                    value = uiState.paymentAmountInput,
                    onValueChange = { viewModel.onPaymentAmountChanged(it) },
                    label = { Text("Amount ($)") },
                    keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                    singleLine = true,
                    modifier = Modifier.fillMaxWidth()
                )
            },
            confirmButton = { Button(onClick = { viewModel.submitPayment() }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) { Text("Submit") } },
            dismissButton = { TextButton(onClick = { viewModel.showRecordPaymentDialog(false) }) { Text("Cancel") } }
        )
    }
}

@Composable
private fun ModernOrderCard(order: Order, onClick: () -> Unit, onRecordPaymentQuick: () -> Unit) {
    Card(
        modifier = Modifier.fillMaxWidth().clickable { onClick() },
        shape = RoundedCornerShape(16.dp),
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Row(verticalAlignment = Alignment.CenterVertically) {
                    val displayOrderNum = if (order.orderNumber.all { it.isDigit() }) "Order #${order.orderNumber}" else order.orderNumber
                    Text(displayOrderNum, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
                    Spacer(Modifier.width(4.dp))
                    Icon(Icons.Default.ChevronRight, contentDescription = null, tint = MutedText, modifier = Modifier.size(18.dp))
                }
                val isPaid = order.balanceDue <= BigDecimal.ZERO && !order.status.equals("RETURNED", ignoreCase = true)
                Surface(color = if (isPaid) SuccessContainer else WarningContainer, shape = RoundedCornerShape(50)) {
                    Text(if (isPaid) "PAID FULL" else order.status.uppercase(), color = if (isPaid) SuccessGreen else WarningOrange, fontWeight = FontWeight.Bold, fontSize = 10.5.sp, modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp))
                }
            }

            Spacer(Modifier.height(6.dp))
            Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                    Icon(Icons.Default.Person, contentDescription = null, tint = WarmBronze, modifier = Modifier.size(15.dp))
                    Spacer(Modifier.width(5.dp))
                    Text(order.customerName ?: "Walk-in Customer", style = MaterialTheme.typography.bodyMedium, fontWeight = FontWeight.SemiBold, color = WalnutBrown)
                }
                Text(formatDisplayDate(order.createdAt), style = MaterialTheme.typography.bodySmall, color = MutedText, fontSize = 11.sp)
            }

            Spacer(Modifier.height(12.dp))
            Surface(color = MaterialTheme.colorScheme.background, shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                Row(modifier = Modifier.fillMaxWidth().padding(vertical = 8.dp, horizontal = 12.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                    Column { Text("Total", fontSize = 11.sp, color = MutedText); Text(CurrencyFormatter.format(order.total), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown) }
                    Column(horizontalAlignment = Alignment.CenterHorizontally) { Text("Paid", fontSize = 11.sp, color = MutedText); Text(CurrencyFormatter.format(order.paidAmount), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = SuccessGreen) }
                    Column(horizontalAlignment = Alignment.End) { Text("Balance Due", fontSize = 11.sp, color = MutedText); Text(CurrencyFormatter.format(order.balanceDue), fontWeight = FontWeight.ExtraBold, fontSize = 13.sp, color = if (order.balanceDue > BigDecimal.ZERO) DangerRed else WalnutBrown) }
                }
            }

            if (order.balanceDue > BigDecimal.ZERO) {
                Spacer(Modifier.height(10.dp))
                OutlinedButton(onClick = onRecordPaymentQuick, modifier = Modifier.fillMaxWidth().height(36.dp), shape = RoundedCornerShape(8.dp), border = BorderStroke(1.dp, WarmBronze)) {
                    Text("Record Payment (${CurrencyFormatter.format(order.balanceDue)})", fontSize = 12.sp, fontWeight = FontWeight.Bold, color = WarmBronze)
                }
            }
        }
    }
}

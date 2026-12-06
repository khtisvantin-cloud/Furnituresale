package com.example.salesfurniture.ui.purchases

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyColumn
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.ui.components.ScreenSectionHeader
import com.example.salesfurniture.ui.components.formatDisplayDate
import com.example.salesfurniture.ui.theme.*

@Composable
fun PurchasesScreen(viewModel: PurchasesViewModel) {
    val uiState by viewModel.uiState.collectAsState()
    LaunchedEffect(Unit) { viewModel.loadData() }

    Box(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Column(modifier = Modifier.fillMaxSize()) {
            Surface(color = Color.White, shadowElevation = 0.dp) {
                Column {
                    ScreenSectionHeader(
                        title = "Purchases & Stock",
                        subtitle = "Suppliers & stock audit log",
                        trailingContent = {
                            Surface(onClick = { viewModel.showAddSupplierDialog(true) }, color = WarmBronze, shape = RoundedCornerShape(10.dp), modifier = Modifier.size(36.dp)) {
                                Box(contentAlignment = Alignment.Center) { Icon(Icons.Default.Add, contentDescription = "Add Supplier", tint = Color.White, modifier = Modifier.size(20.dp)) }
                            }
                        }
                    )
                    TabRow(selectedTabIndex = uiState.selectedTab, containerColor = Color.White, contentColor = WarmBronze) {
                        Tab(selected = uiState.selectedTab == 0, onClick = { viewModel.setSelectedTab(0) }, text = { Text("Suppliers", fontSize = 13.sp, fontWeight = FontWeight.SemiBold) }, icon = { Icon(Icons.Default.Business, null, modifier = Modifier.size(18.dp)) })
                        Tab(selected = uiState.selectedTab == 1, onClick = { viewModel.setSelectedTab(1) }, text = { Text("Audit Log", fontSize = 13.sp, fontWeight = FontWeight.SemiBold) }, icon = { Icon(Icons.Default.History, null, modifier = Modifier.size(18.dp)) })
                    }
                    HorizontalDivider(thickness = 1.dp, color = CardBorder)
                }
            }

            if (uiState.selectedTab == 0) {
                LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxSize()) {
                    items(uiState.suppliers) { sup ->
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = Color.White), border = BorderStroke(1.dp, CardBorder)) {
                            Column(modifier = Modifier.padding(14.dp)) {
                                Text(sup.name, fontWeight = FontWeight.Bold, color = WalnutBrown)
                                Text("${sup.contactPerson ?: ""} • ${sup.phone ?: ""}", fontSize = 12.sp, color = MutedText)
                            }
                        }
                    }
                }
            } else {
                LazyColumn(contentPadding = PaddingValues(16.dp), verticalArrangement = Arrangement.spacedBy(10.dp), modifier = Modifier.fillMaxSize()) {
                    items(uiState.stockMovements) { m ->
                        Card(modifier = Modifier.fillMaxWidth(), shape = RoundedCornerShape(14.dp), colors = CardDefaults.cardColors(containerColor = Color.White), border = BorderStroke(1.dp, CardBorder)) {
                            Row(modifier = Modifier.fillMaxWidth().padding(14.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                                Column(modifier = Modifier.weight(1f)) {
                                    Text(m.productName, fontWeight = FontWeight.Bold, color = WalnutBrown)
                                    Text("${m.type} • ${formatDisplayDate(m.createdAt)}", fontSize = 11.sp, color = MutedText)
                                }
                                Text(
                                    text = if (m.quantityChange >= 0) "+${m.quantityChange}" else "${m.quantityChange}",
                                    fontWeight = FontWeight.ExtraBold,
                                    color = if (m.quantityChange >= 0) SuccessGreen else DangerRed
                                )
                            }
                        }
                    }
                }
            }
        }
    }

    if (uiState.showAddSupplierDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showAddSupplierDialog(false) },
            title = { Text("Add Supplier") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(8.dp)) {
                    OutlinedTextField(value = uiState.newSupplierName, onValueChange = { viewModel.onSupplierNameChanged(it) }, label = { Text("Name *") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.newSupplierContact, onValueChange = { viewModel.onSupplierContactChanged(it) }, label = { Text("Contact Person") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.newSupplierPhone, onValueChange = { viewModel.onSupplierPhoneChanged(it) }, label = { Text("Phone") }, singleLine = true, modifier = Modifier.fillMaxWidth())
                }
            },
            confirmButton = { Button(onClick = { viewModel.addSupplier() }, colors = ButtonDefaults.buttonColors(containerColor = WarmBronze)) { Text("Save") } },
            dismissButton = { TextButton(onClick = { viewModel.showAddSupplierDialog(false) }) { Text("Cancel") } }
        )
    }
}

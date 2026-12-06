package com.example.salesfurniture.ui.shift

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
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
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.domain.CurrencyFormatter
import com.example.salesfurniture.ui.components.ErrorBanner
import com.example.salesfurniture.ui.components.ScreenSectionHeader
import com.example.salesfurniture.ui.components.formatDisplayDate
import com.example.salesfurniture.ui.theme.*
import java.math.BigDecimal

@Composable
fun ShiftScreen(viewModel: ShiftViewModel) {
    val uiState by viewModel.uiState.collectAsState()
    val shift = uiState.activeShift

    LaunchedEffect(Unit) { viewModel.refreshShift() }

    Column(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column {
                ScreenSectionHeader(
                    title = "Shift Management",
                    subtitle = if (shift != null && shift.isOpen) "Active cash drawer session" else "Open a shift to accept POS sales"
                )
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        Column(
            modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(16.dp)
        ) {
            if (uiState.successMessage.isNotEmpty()) {
                Card(colors = CardDefaults.cardColors(containerColor = SuccessContainer), border = BorderStroke(1.dp, SuccessGreen.copy(alpha = 0.25f)), shape = RoundedCornerShape(14.dp), modifier = Modifier.fillMaxWidth()) {
                    Row(modifier = Modifier.padding(14.dp), verticalAlignment = Alignment.CenterVertically) {
                        Icon(Icons.Default.CheckCircle, contentDescription = null, tint = SuccessGreen)
                        Spacer(modifier = Modifier.width(10.dp))
                        Text(uiState.successMessage, color = SuccessGreen, fontWeight = FontWeight.SemiBold)
                    }
                }
            }

            val isOpen = shift != null && shift.isOpen
            Card(
                modifier = Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, CardBorder),
                elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
                shape = RoundedCornerShape(20.dp)
            ) {
                Column(modifier = Modifier.padding(20.dp)) {
                    Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                            Surface(color = if (isOpen) SuccessContainer else DangerContainer, shape = CircleShape, modifier = Modifier.size(46.dp)) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(if (isOpen) Icons.Default.LockOpen else Icons.Default.LockClock, contentDescription = null, tint = if (isOpen) SuccessGreen else DangerRed, modifier = Modifier.size(24.dp))
                                }
                            }
                            Spacer(modifier = Modifier.width(12.dp))
                            Column {
                                Text(if (isOpen) "Active Shift Open" else "No Active Shift", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
                                Spacer(modifier = Modifier.height(2.dp))
                                Text(if (isOpen) "Opened ${formatDisplayDate(shift?.openedAt)}" else "Open a shift to start POS sales", style = MaterialTheme.typography.bodySmall, color = MutedText)
                            }
                        }

                        Surface(color = if (isOpen) SuccessContainer else DangerContainer, shape = RoundedCornerShape(50)) {
                            Text(if (isOpen) "OPEN" else "CLOSED", color = if (isOpen) SuccessGreen else DangerRed, fontWeight = FontWeight.ExtraBold, modifier = Modifier.padding(horizontal = 12.dp, vertical = 6.dp), fontSize = 11.sp)
                        }
                    }

                    if (shift != null && shift.isOpen) {
                        Spacer(modifier = Modifier.height(18.dp))
                        HorizontalDivider(color = CardBorder)
                        Spacer(modifier = Modifier.height(18.dp))

                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            ShiftMetricCard("Opening Cash", CurrencyFormatter.format(shift.openingCash), Icons.Default.Money, Modifier.weight(1f))
                            ShiftMetricCard("Sales Count", "${shift.totalSalesCount} Orders", Icons.Default.Receipt, Modifier.weight(1f))
                        }
                        Spacer(modifier = Modifier.height(10.dp))
                        Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                            ShiftMetricCard("Cash Sales", CurrencyFormatter.format(shift.totalSalesAmount), Icons.Default.PointOfSale, Modifier.weight(1f))
                            ShiftMetricCard("Expected Cash", CurrencyFormatter.format(shift.expectedCash), Icons.Default.Money, Modifier.weight(1f))
                        }

                        Spacer(modifier = Modifier.height(22.dp))
                        Button(
                            onClick = { viewModel.showCloseShiftDialog(true) },
                            colors = ButtonDefaults.buttonColors(containerColor = DangerRed),
                            shape = RoundedCornerShape(14.dp),
                            modifier = Modifier.fillMaxWidth().height(50.dp)
                        ) {
                            Icon(Icons.Default.LockClock, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(modifier = Modifier.width(8.dp))
                            Text("Close Active Shift", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        }
                    } else {
                        Spacer(modifier = Modifier.height(20.dp))
                        Button(
                            onClick = { viewModel.showOpenShiftDialog(true) },
                            colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                            shape = RoundedCornerShape(14.dp),
                            modifier = Modifier.fillMaxWidth().height(50.dp)
                        ) {
                            Icon(Icons.Default.LockOpen, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(modifier = Modifier.width(8.dp))
                            Text("Open New Shift", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        }
                    }
                }
            }
        }
    }

    if (uiState.showOpenShiftDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showOpenShiftDialog(false) },
            title = { Text("Open Cashier Shift") },
            text = {
                Column {
                    if (uiState.errorMessage.isNotEmpty()) { ErrorBanner(uiState.errorMessage, uiState.fieldErrors); Spacer(Modifier.height(8.dp)) }
                    OutlinedTextField(
                        value = uiState.openingCashInput,
                        onValueChange = { viewModel.onOpeningCashChanged(it) },
                        label = { Text("Opening Cash ($)") },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            },
            confirmButton = { Button(onClick = { viewModel.openShift() }, enabled = !uiState.isLoading) { Text("Start Shift") } },
            dismissButton = { TextButton(onClick = { viewModel.showOpenShiftDialog(false) }) { Text("Cancel") } }
        )
    }

    if (uiState.showCloseShiftDialog) {
        val expected = shift?.expectedCash ?: BigDecimal.ZERO
        AlertDialog(
            onDismissRequest = { viewModel.showCloseShiftDialog(false) },
            title = { Text("Close Cashier Shift") },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Expected Cash: ${CurrencyFormatter.format(expected)}", fontWeight = FontWeight.Bold)
                    if (uiState.errorMessage.isNotEmpty()) ErrorBanner(uiState.errorMessage, uiState.fieldErrors)
                    OutlinedTextField(value = uiState.closingCashInput, onValueChange = { viewModel.onClosingCashChanged(it) }, label = { Text("Counted Cash ($)") }, keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number), singleLine = true, modifier = Modifier.fillMaxWidth())
                    OutlinedTextField(value = uiState.discrepancyNoteInput, onValueChange = { viewModel.onDiscrepancyNoteChanged(it) }, label = { Text("Discrepancy Note") }, modifier = Modifier.fillMaxWidth())
                }
            },
            confirmButton = { Button(onClick = { viewModel.closeShift() }, enabled = !uiState.isLoading, colors = ButtonDefaults.buttonColors(containerColor = DangerRed)) { Text("Close Shift") } },
            dismissButton = { TextButton(onClick = { viewModel.showCloseShiftDialog(false) }) { Text("Cancel") } }
        )
    }
}

@Composable
private fun ShiftMetricCard(title: String, value: String, icon: ImageVector, modifier: Modifier = Modifier) {
    Surface(modifier = modifier, color = MaterialTheme.colorScheme.background, shape = RoundedCornerShape(14.dp), border = BorderStroke(1.dp, CardBorder)) {
        Row(modifier = Modifier.padding(12.dp), verticalAlignment = Alignment.CenterVertically) {
            Icon(icon, contentDescription = null, tint = WarmBronze, modifier = Modifier.size(22.dp))
            Spacer(modifier = Modifier.width(10.dp))
            Column {
                Text(title, style = MaterialTheme.typography.labelSmall, color = MutedText)
                Text(value, style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.ExtraBold, color = WalnutBrown)
            }
        }
    }
}

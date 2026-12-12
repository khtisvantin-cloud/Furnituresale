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
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.input.KeyboardType
import androidx.compose.ui.text.style.TextOverflow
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
    val isOpen = shift != null && shift.isOpen

    LaunchedEffect(Unit) { viewModel.refreshShift() }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.background)
    ) {
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column {
                ScreenSectionHeader(
                    title = "Shift Management",
                    subtitle = if (isOpen) "Active cash drawer session" else "Open a shift to accept POS sales",
                    trailingContent = {
                        Surface(
                            onClick = { viewModel.refreshShift() },
                            color = MaterialTheme.colorScheme.primaryContainer,
                            shape = CircleShape,
                            modifier = Modifier.size(36.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                if (uiState.isLoading) {
                                    CircularProgressIndicator(
                                        modifier = Modifier.size(16.dp),
                                        color = WarmBronze,
                                        strokeWidth = 2.dp
                                    )
                                } else {
                                    Icon(
                                        imageVector = Icons.Default.Refresh,
                                        contentDescription = "Refresh Shift",
                                        tint = WarmBronze,
                                        modifier = Modifier.size(18.dp)
                                    )
                                }
                            }
                        }
                    }
                )
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        Column(
            modifier = Modifier
                .fillMaxSize()
                .verticalScroll(rememberScrollState())
                .padding(16.dp),
            verticalArrangement = Arrangement.spacedBy(14.dp)
        ) {
            if (uiState.successMessage.isNotEmpty()) {
                Card(
                    colors = CardDefaults.cardColors(containerColor = SuccessContainer),
                    border = BorderStroke(1.dp, SuccessGreen.copy(alpha = 0.25f)),
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 14.dp, vertical = 12.dp),
                        verticalAlignment = Alignment.CenterVertically,
                        horizontalArrangement = Arrangement.SpaceBetween
                    ) {
                        Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                            Icon(Icons.Default.CheckCircle, contentDescription = null, tint = SuccessGreen, modifier = Modifier.size(18.dp))
                            Spacer(modifier = Modifier.width(10.dp))
                            Text(uiState.successMessage, color = SuccessGreen, fontWeight = FontWeight.SemiBold, fontSize = 13.sp)
                        }
                        IconButton(onClick = { viewModel.dismissSuccessMessage() }, modifier = Modifier.size(24.dp)) {
                            Icon(Icons.Default.Close, contentDescription = "Dismiss", tint = SuccessGreen, modifier = Modifier.size(16.dp))
                        }
                    }
                }
            }

            if (isOpen && shift != null) {
                // Hero Active Shift Card (Deep Forest Green Gradient)
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    shape = RoundedCornerShape(22.dp),
                    elevation = CardDefaults.cardElevation(defaultElevation = 4.dp),
                    colors = CardDefaults.cardColors(containerColor = Color.Transparent)
                ) {
                    Box(
                        modifier = Modifier
                            .fillMaxWidth()
                            .background(
                                Brush.linearGradient(
                                    colors = listOf(Color(0xFF1C3B2C), Color(0xFF28523D), Color(0xFF1A3527))
                                )
                            )
                            .padding(20.dp)
                    ) {
                        Column(modifier = Modifier.fillMaxWidth()) {
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                Text(
                                    text = "EXPECTED DRAWER CASH",
                                    color = Color(0xFFF2E3C6).copy(alpha = 0.85f),
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    letterSpacing = 1.sp
                                )
                                Surface(
                                    color = Color(0xFF22C55E).copy(alpha = 0.22f),
                                    shape = RoundedCornerShape(50)
                                ) {
                                    Row(
                                        modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
                                        verticalAlignment = Alignment.CenterVertically
                                    ) {
                                        Box(
                                            modifier = Modifier
                                                .size(7.dp)
                                                .background(Color(0xFF4ADE80), CircleShape)
                                        )
                                        Spacer(Modifier.width(6.dp))
                                        Text(
                                            text = "SHIFT OPEN",
                                            color = Color(0xFFA7F3D0),
                                            fontSize = 10.sp,
                                            fontWeight = FontWeight.ExtraBold,
                                            letterSpacing = 0.5.sp
                                        )
                                    }
                                }
                            }

                            Spacer(modifier = Modifier.height(8.dp))

                            Text(
                                text = CurrencyFormatter.format(shift.expectedCash),
                                color = Color.White,
                                fontSize = 32.sp,
                                fontWeight = FontWeight.ExtraBold
                            )

                            Spacer(modifier = Modifier.height(4.dp))

                            Text(
                                text = "Opened ${formatDisplayDate(shift.openedAt)} • ${shift.userName ?: "Cashier"}",
                                color = Color.White.copy(alpha = 0.72f),
                                fontSize = 12.sp
                            )

                            Spacer(modifier = Modifier.height(16.dp))
                            HorizontalDivider(color = Color.White.copy(alpha = 0.14f))
                            Spacer(modifier = Modifier.height(14.dp))

                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                ShiftHeroStat("Opening Cash", CurrencyFormatter.format(shift.openingCash), Modifier.weight(1f))
                                ShiftHeroStat("Cash Sales", CurrencyFormatter.format(shift.totalSalesAmount), Modifier.weight(1f))
                                ShiftHeroStat("Orders", "${shift.totalSalesCount}", Modifier.weight(1f))
                            }
                        }
                    }
                }

                // Detailed Breakdown Cards
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    ShiftMetricCard(
                        title = "Opening Float",
                        value = CurrencyFormatter.format(shift.openingCash),
                        icon = Icons.Default.AccountBalanceWallet,
                        accent = WarmBronze,
                        badgeBg = MaterialTheme.colorScheme.primaryContainer,
                        modifier = Modifier.weight(1f)
                    )
                    ShiftMetricCard(
                        title = "Cash Collected",
                        value = CurrencyFormatter.format(shift.totalSalesAmount),
                        icon = Icons.Default.PointOfSale,
                        accent = SuccessGreen,
                        badgeBg = SuccessContainer,
                        modifier = Modifier.weight(1f)
                    )
                }

                Button(
                    onClick = { viewModel.showCloseShiftDialog(true) },
                    colors = ButtonDefaults.buttonColors(containerColor = DangerRed),
                    shape = RoundedCornerShape(14.dp),
                    modifier = Modifier
                        .fillMaxWidth()
                        .height(52.dp)
                ) {
                    Icon(Icons.Default.LockClock, contentDescription = null, modifier = Modifier.size(18.dp))
                    Spacer(modifier = Modifier.width(8.dp))
                    Text("Close Active Shift & Reconcile", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                }
            } else {
                // Closed Shift Hero Card
                Card(
                    modifier = Modifier.fillMaxWidth(),
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, CardBorder),
                    elevation = CardDefaults.cardElevation(defaultElevation = 2.dp),
                    shape = RoundedCornerShape(22.dp)
                ) {
                    Column(modifier = Modifier.padding(20.dp)) {
                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.SpaceBetween,
                            verticalAlignment = Alignment.CenterVertically
                        ) {
                            Row(verticalAlignment = Alignment.CenterVertically, modifier = Modifier.weight(1f)) {
                                Surface(
                                    color = DangerContainer,
                                    shape = CircleShape,
                                    modifier = Modifier.size(48.dp)
                                ) {
                                    Box(contentAlignment = Alignment.Center) {
                                        Icon(
                                            Icons.Default.LockClock,
                                            contentDescription = null,
                                            tint = DangerRed,
                                            modifier = Modifier.size(24.dp)
                                        )
                                    }
                                }
                                Spacer(modifier = Modifier.width(12.dp))
                                Column {
                                    Text(
                                        text = "No Active Shift",
                                        style = MaterialTheme.typography.titleMedium,
                                        fontWeight = FontWeight.ExtraBold,
                                        color = WalnutBrown
                                    )
                                    Spacer(modifier = Modifier.height(2.dp))
                                    Text(
                                        text = "Start a register session to unlock POS",
                                        style = MaterialTheme.typography.bodySmall,
                                        color = MutedText
                                    )
                                }
                            }

                            Surface(color = DangerContainer, shape = RoundedCornerShape(50)) {
                                Text(
                                    text = "CLOSED",
                                    color = DangerRed,
                                    fontWeight = FontWeight.ExtraBold,
                                    fontSize = 10.sp,
                                    letterSpacing = 0.5.sp,
                                    modifier = Modifier.padding(horizontal = 10.dp, vertical = 5.dp)
                                )
                            }
                        }

                        Spacer(modifier = Modifier.height(18.dp))
                        HorizontalDivider(color = CardBorder.copy(alpha = 0.7f))
                        Spacer(modifier = Modifier.height(14.dp))

                        Text(
                            text = "QUICK OPENING FLOAT",
                            fontSize = 10.sp,
                            fontWeight = FontWeight.Bold,
                            color = MutedText,
                            letterSpacing = 0.8.sp
                        )
                        Spacer(modifier = Modifier.height(8.dp))

                        Row(
                            modifier = Modifier.fillMaxWidth(),
                            horizontalArrangement = Arrangement.spacedBy(8.dp)
                        ) {
                            listOf("100.00" to "$100", "200.00" to "$200", "500.00" to "$500").forEach { (amt, label) ->
                                OutlinedButton(
                                    onClick = {
                                        viewModel.onOpeningCashChanged(amt)
                                        viewModel.showOpenShiftDialog(true)
                                    },
                                    shape = RoundedCornerShape(10.dp),
                                    border = BorderStroke(1.dp, CardBorder),
                                    modifier = Modifier
                                        .weight(1f)
                                        .height(38.dp)
                                ) {
                                    Text(label, fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown)
                                }
                            }
                        }

                        Spacer(modifier = Modifier.height(14.dp))

                        Button(
                            onClick = { viewModel.showOpenShiftDialog(true) },
                            colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                            shape = RoundedCornerShape(14.dp),
                            modifier = Modifier
                                .fillMaxWidth()
                                .height(52.dp)
                        ) {
                            Icon(Icons.Default.LockOpen, contentDescription = null, modifier = Modifier.size(18.dp))
                            Spacer(modifier = Modifier.width(8.dp))
                            Text("Open New Shift", fontWeight = FontWeight.Bold, fontSize = 15.sp)
                        }
                    }
                }
            }

            // Shift Procedure & Cash Drawer Checklist Card
            Card(
                modifier = Modifier.fillMaxWidth(),
                colors = CardDefaults.cardColors(containerColor = Color.White),
                border = BorderStroke(1.dp, CardBorder),
                shape = RoundedCornerShape(18.dp)
            ) {
                Column(
                    modifier = Modifier.padding(16.dp),
                    verticalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    Text(
                        text = "Cashier Shift Checklist",
                        style = MaterialTheme.typography.titleSmall,
                        fontWeight = FontWeight.ExtraBold,
                        color = WalnutBrown
                    )
                    ShiftGuideRow(
                        step = "1",
                        title = "Verify Opening Cash Float",
                        description = "Count physical bills in the drawer before opening your shift."
                    )
                    ShiftGuideRow(
                        step = "2",
                        title = "Accept POS Sales & Deposits",
                        description = "Every sale and payment is automatically linked to this shift."
                    )
                    ShiftGuideRow(
                        step = "3",
                        title = "Reconcile & Close Shift",
                        description = "Count final drawer cash and add a note if there is any variance."
                    )
                }
            }
        }
    }

    if (uiState.showOpenShiftDialog) {
        AlertDialog(
            onDismissRequest = { viewModel.showOpenShiftDialog(false) },
            title = { Text("Open Cashier Shift", fontWeight = FontWeight.Bold, color = WalnutBrown) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Text("Enter the starting cash amount in your register drawer.", fontSize = 13.sp, color = MutedText)
                    if (uiState.errorMessage.isNotEmpty()) {
                        ErrorBanner(uiState.errorMessage, uiState.fieldErrors)
                    }
                    OutlinedTextField(
                        value = uiState.openingCashInput,
                        onValueChange = { viewModel.onOpeningCashChanged(it) },
                        label = { Text("Opening Cash ($)") },
                        leadingIcon = { Icon(Icons.Default.AttachMoney, null, tint = WarmBronze, modifier = Modifier.size(18.dp)) },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            },
            confirmButton = {
                Button(
                    onClick = { viewModel.openShift() },
                    enabled = !uiState.isLoading,
                    colors = ButtonDefaults.buttonColors(containerColor = WarmBronze),
                    shape = RoundedCornerShape(10.dp)
                ) {
                    Text("Start Shift", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(onClick = { viewModel.showOpenShiftDialog(false) }) { Text("Cancel", color = MutedText) }
            }
        )
    }

    if (uiState.showCloseShiftDialog) {
        val expected = shift?.expectedCash ?: BigDecimal.ZERO
        val counted = CurrencyFormatter.parseOrZero(uiState.closingCashInput)
        val variance = counted.subtract(expected)

        AlertDialog(
            onDismissRequest = { viewModel.showCloseShiftDialog(false) },
            title = { Text("Close & Reconcile Shift", fontWeight = FontWeight.Bold, color = WalnutBrown) },
            text = {
                Column(verticalArrangement = Arrangement.spacedBy(10.dp)) {
                    Surface(
                        color = MaterialTheme.colorScheme.background,
                        shape = RoundedCornerShape(12.dp),
                        border = BorderStroke(1.dp, CardBorder),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.padding(12.dp), verticalArrangement = Arrangement.spacedBy(4.dp)) {
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("Expected Cash", fontSize = 12.sp, color = MutedText)
                                Text(CurrencyFormatter.format(expected), fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown)
                            }
                            Row(Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("Variance", fontSize = 12.sp, color = MutedText)
                                val varColor = when {
                                    variance.compareTo(BigDecimal.ZERO) == 0 -> SuccessGreen
                                    variance.compareTo(BigDecimal.ZERO) > 0 -> WarmBronze
                                    else -> DangerRed
                                }
                                Text(
                                    text = if (variance.compareTo(BigDecimal.ZERO) == 0) "Balanced ($0.00)" else CurrencyFormatter.format(variance),
                                    fontWeight = FontWeight.ExtraBold,
                                    fontSize = 13.sp,
                                    color = varColor
                                )
                            }
                        }
                    }

                    if (uiState.errorMessage.isNotEmpty()) ErrorBanner(uiState.errorMessage, uiState.fieldErrors)

                    OutlinedTextField(
                        value = uiState.closingCashInput,
                        onValueChange = { viewModel.onClosingCashChanged(it) },
                        label = { Text("Counted Cash ($)") },
                        leadingIcon = { Icon(Icons.Default.AttachMoney, null, tint = WarmBronze, modifier = Modifier.size(18.dp)) },
                        keyboardOptions = KeyboardOptions(keyboardType = KeyboardType.Number),
                        singleLine = true,
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                    OutlinedTextField(
                        value = uiState.discrepancyNoteInput,
                        onValueChange = { viewModel.onDiscrepancyNoteChanged(it) },
                        label = { Text("Discrepancy Note (required if variance != 0)") },
                        shape = RoundedCornerShape(12.dp),
                        modifier = Modifier.fillMaxWidth()
                    )
                }
            },
            confirmButton = {
                Button(
                    onClick = { viewModel.closeShift() },
                    enabled = !uiState.isLoading,
                    colors = ButtonDefaults.buttonColors(containerColor = DangerRed),
                    shape = RoundedCornerShape(10.dp)
                ) {
                    Text("Close Shift", fontWeight = FontWeight.Bold)
                }
            },
            dismissButton = {
                TextButton(onClick = { viewModel.showCloseShiftDialog(false) }) { Text("Cancel", color = MutedText) }
            }
        )
    }
}

@Composable
private fun ShiftHeroStat(label: String, value: String, modifier: Modifier = Modifier) {
    Column(modifier = modifier) {
        Text(label, color = Color.White.copy(alpha = 0.68f), fontSize = 11.sp, fontWeight = FontWeight.Medium)
        Spacer(Modifier.height(2.dp))
        Text(value, color = Color.White, fontSize = 15.sp, fontWeight = FontWeight.Bold, maxLines = 1, overflow = TextOverflow.Ellipsis)
    }
}

@Composable
private fun ShiftMetricCard(
    title: String,
    value: String,
    icon: ImageVector,
    accent: Color,
    badgeBg: Color,
    modifier: Modifier = Modifier
) {
    Card(
        modifier = modifier,
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        shape = RoundedCornerShape(16.dp),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp)
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(title, style = MaterialTheme.typography.labelMedium, color = MutedText, fontWeight = FontWeight.SemiBold)
                Surface(color = badgeBg, shape = RoundedCornerShape(9.dp), modifier = Modifier.size(30.dp)) {
                    Box(contentAlignment = Alignment.Center) {
                        Icon(icon, contentDescription = null, tint = accent, modifier = Modifier.size(16.dp))
                    }
                }
            }
            Spacer(modifier = Modifier.height(8.dp))
            Text(
                text = value,
                style = MaterialTheme.typography.titleMedium,
                fontWeight = FontWeight.ExtraBold,
                color = WalnutBrown,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun ShiftGuideRow(step: String, title: String, description: String) {
    Row(verticalAlignment = Alignment.Top) {
        Surface(
            color = MaterialTheme.colorScheme.primaryContainer,
            shape = CircleShape,
            modifier = Modifier.size(26.dp)
        ) {
            Box(contentAlignment = Alignment.Center) {
                Text(step, color = WarmBronze, fontWeight = FontWeight.ExtraBold, fontSize = 12.sp)
            }
        }
        Spacer(Modifier.width(12.dp))
        Column(modifier = Modifier.weight(1f)) {
            Text(title, fontWeight = FontWeight.Bold, fontSize = 13.sp, color = WalnutBrown)
            Text(description, fontSize = 12.sp, color = MutedText, lineHeight = 17.sp)
        }
    }
}

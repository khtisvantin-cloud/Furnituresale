package com.example.salesfurniture.ui.reports

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.unit.dp
import com.example.salesfurniture.domain.CurrencyFormatter
import com.example.salesfurniture.ui.components.ScreenSectionHeader
import com.example.salesfurniture.ui.components.StatCard
import com.example.salesfurniture.ui.theme.*

@Composable
fun SalesReportScreen(
    viewModel: SalesReportViewModel,
    onNavigateToInventory: () -> Unit
) {
    val uiState by viewModel.uiState.collectAsState()
    val report = uiState.report

    LaunchedEffect(Unit) { viewModel.loadReport() }

    Column(modifier = Modifier.fillMaxSize().background(MaterialTheme.colorScheme.background)) {
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column {
                ScreenSectionHeader(title = "Sales & Financial Reports", subtitle = "Performance overview & analytics")
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        if (report != null) {
            Column(
                modifier = Modifier.fillMaxSize().verticalScroll(rememberScrollState()).padding(16.dp),
                verticalArrangement = Arrangement.spacedBy(12.dp)
            ) {
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    StatCard("Total Sales", CurrencyFormatter.format(report.totalSales), icon = Icons.Default.AttachMoney, accentColor = WarmBronze, modifier = Modifier.weight(1f))
                    StatCard("Collected", CurrencyFormatter.format(report.collectedPayments), icon = Icons.Default.CheckCircle, accentColor = SuccessGreen, modifier = Modifier.weight(1f))
                }
                Row(modifier = Modifier.fillMaxWidth(), horizontalArrangement = Arrangement.spacedBy(10.dp)) {
                    StatCard("Outstanding", CurrencyFormatter.format(report.outstandingBalances), icon = Icons.Default.Schedule, accentColor = DangerRed, modifier = Modifier.weight(1f))
                    StatCard("Orders", "${report.orderCount}", icon = Icons.Default.Receipt, accentColor = WalnutBrown, modifier = Modifier.weight(1f))
                }

                Card(
                    onClick = onNavigateToInventory,
                    colors = CardDefaults.cardColors(containerColor = Color.White),
                    border = BorderStroke(1.dp, CardBorder),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(modifier = Modifier.fillMaxWidth().padding(16.dp), horizontalArrangement = Arrangement.SpaceBetween, verticalAlignment = Alignment.CenterVertically) {
                        Row(verticalAlignment = Alignment.CenterVertically) {
                            Icon(Icons.Default.Warning, contentDescription = null, tint = WarningOrange)
                            Spacer(Modifier.width(10.dp))
                            Text("Low Stock Products: ${report.lowStockCount}", fontWeight = FontWeight.Bold, color = WalnutBrown)
                        }
                        Icon(Icons.Default.ChevronRight, contentDescription = null, tint = MutedText)
                    }
                }

                if (report.topProducts.isNotEmpty()) {
                    Text("Top Selling Furniture", style = MaterialTheme.typography.titleMedium, fontWeight = FontWeight.Bold, color = WalnutBrown)
                    report.topProducts.forEach { item ->
                        Card(colors = CardDefaults.cardColors(containerColor = Color.White), border = BorderStroke(1.dp, CardBorder), shape = RoundedCornerShape(12.dp), modifier = Modifier.fillMaxWidth()) {
                            Row(modifier = Modifier.fillMaxWidth().padding(14.dp), horizontalArrangement = Arrangement.SpaceBetween) {
                                Text("${item.productName} (x${item.quantitySold})", fontWeight = FontWeight.SemiBold, color = WalnutBrown, modifier = Modifier.weight(1f))
                                Text(CurrencyFormatter.format(item.totalRevenue), fontWeight = FontWeight.Bold, color = WarmBronze)
                            }
                        }
                    }
                }
            }
        }
    }
}

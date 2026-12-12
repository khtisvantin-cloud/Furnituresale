package com.example.salesfurniture.ui.reports

import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.lazy.LazyRow
import androidx.compose.foundation.lazy.items
import androidx.compose.foundation.rememberScrollState
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.foundation.verticalScroll
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.*
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Brush
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.vector.ImageVector
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.data.model.ProductSalesSummary
import com.example.salesfurniture.domain.CurrencyFormatter
import com.example.salesfurniture.ui.components.ErrorBanner
import com.example.salesfurniture.ui.components.ScreenSectionHeader
import com.example.salesfurniture.ui.theme.*
import java.math.BigDecimal
import java.math.RoundingMode

private val ReportRanges = listOf(
    "TODAY" to "Today",
    "THIS_WEEK" to "This Week",
    "THIS_MONTH" to "This Month",
    "ALL_TIME" to "All Time"
)

@Composable
fun SalesReportScreen(
    viewModel: SalesReportViewModel,
    onNavigateToInventory: () -> Unit
) {
    val uiState by viewModel.uiState.collectAsState()
    val report = uiState.report

    LaunchedEffect(Unit) { viewModel.loadReport() }

    Column(
        modifier = Modifier
            .fillMaxSize()
            .background(MaterialTheme.colorScheme.background)
    ) {
        // Header + Period Filter Bar
        Surface(color = Color.White, shadowElevation = 0.dp) {
            Column {
                ScreenSectionHeader(
                    title = "Sales & Financial Reports",
                    subtitle = "Performance overview & analytics",
                    trailingContent = {
                        Surface(
                            onClick = { viewModel.loadReport() },
                            color = MaterialTheme.colorScheme.primaryContainer,
                            shape = CircleShape,
                            modifier = Modifier.size(38.dp)
                        ) {
                            Box(contentAlignment = Alignment.Center) {
                                if (uiState.isLoading) {
                                    CircularProgressIndicator(
                                        modifier = Modifier.size(18.dp),
                                        color = WarmBronze,
                                        strokeWidth = 2.dp
                                    )
                                } else {
                                    Icon(
                                        imageVector = Icons.Default.Refresh,
                                        contentDescription = "Refresh Report",
                                        tint = WarmBronze,
                                        modifier = Modifier.size(19.dp)
                                    )
                                }
                            }
                        }
                    }
                )

                LazyRow(
                    contentPadding = PaddingValues(horizontal = 16.dp, vertical = 8.dp),
                    horizontalArrangement = Arrangement.spacedBy(8.dp)
                ) {
                    items(ReportRanges) { (key, label) ->
                        val selected = uiState.selectedRange == key
                        FilterChip(
                            selected = selected,
                            onClick = { viewModel.selectRange(key) },
                            label = {
                                Text(
                                    text = label,
                                    fontSize = 12.sp,
                                    fontWeight = FontWeight.SemiBold
                                )
                            },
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
                HorizontalDivider(thickness = 1.dp, color = CardBorder)
            }
        }

        if (uiState.errorMessage.isNotEmpty()) {
            Box(modifier = Modifier.padding(horizontal = 16.dp, vertical = 10.dp)) {
                ErrorBanner(message = uiState.errorMessage)
            }
        }

        if (report != null) {
            val totalSales = report.totalSales ?: BigDecimal.ZERO
            val collected = report.collectedPayments ?: BigDecimal.ZERO
            val outstanding = report.outstandingBalances ?: BigDecimal.ZERO
            val orderCount = report.orderCount

            val collectionRate = if (totalSales.compareTo(BigDecimal.ZERO) > 0) {
                collected.divide(totalSales, 4, RoundingMode.HALF_UP)
                    .toFloat()
                    .coerceIn(0f, 1f)
            } else {
                1f
            }
            val collectionPercent = (collectionRate * 100f).toInt()

            val avgOrderValue = if (orderCount > 0) {
                totalSales.divide(BigDecimal.valueOf(orderCount.toLong()), 2, RoundingMode.HALF_UP)
            } else {
                BigDecimal.ZERO
            }

            Column(
                modifier = Modifier
                    .fillMaxSize()
                    .verticalScroll(rememberScrollState())
                    .padding(horizontal = 16.dp, vertical = 14.dp),
                verticalArrangement = Arrangement.spacedBy(14.dp)
            ) {
                // 1. Hero Executive Revenue Card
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
                                    text = "TOTAL SALES REVENUE",
                                    color = Color(0xFFF2E3C6).copy(alpha = 0.85f),
                                    fontSize = 11.sp,
                                    fontWeight = FontWeight.Bold,
                                    letterSpacing = 1.1.sp
                                )
                                Surface(
                                    color = Color.White.copy(alpha = 0.14f),
                                    shape = RoundedCornerShape(50)
                                ) {
                                    Row(
                                        modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp),
                                        verticalAlignment = Alignment.CenterVertically
                                    ) {
                                        Icon(
                                            imageVector = Icons.Default.TrendingUp,
                                            contentDescription = null,
                                            tint = Color(0xFFA7F3D0),
                                            modifier = Modifier.size(14.dp)
                                        )
                                        Spacer(modifier = Modifier.width(4.dp))
                                        Text(
                                            text = "$collectionPercent% Collected",
                                            color = Color.White,
                                            fontSize = 11.sp,
                                            fontWeight = FontWeight.SemiBold
                                        )
                                    }
                                }
                            }

                            Spacer(modifier = Modifier.height(8.dp))

                            Text(
                                text = CurrencyFormatter.format(totalSales),
                                color = Color.White,
                                fontSize = 32.sp,
                                fontWeight = FontWeight.ExtraBold,
                                letterSpacing = (-0.5).sp
                            )

                            Spacer(modifier = Modifier.height(14.dp))

                            // Collection Progress Track
                            Box(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .height(7.dp)
                                    .clip(RoundedCornerShape(50))
                                    .background(Color.White.copy(alpha = 0.18f))
                            ) {
                                Box(
                                    modifier = Modifier
                                        .fillMaxWidth(collectionRate.coerceAtLeast(0.03f))
                                        .fillMaxHeight()
                                        .clip(RoundedCornerShape(50))
                                        .background(
                                            Brush.horizontalGradient(
                                                colors = listOf(Color(0xFFF2E3C6), Color(0xFF86EFAC))
                                            )
                                        )
                                )
                            }

                            Spacer(modifier = Modifier.height(16.dp))
                            HorizontalDivider(color = Color.White.copy(alpha = 0.14f))
                            Spacer(modifier = Modifier.height(14.dp))

                            // Mini KPI Strip inside Hero Card
                            Row(
                                modifier = Modifier.fillMaxWidth(),
                                horizontalArrangement = Arrangement.SpaceBetween
                            ) {
                                HeroMiniMetric(
                                    label = "Total Orders",
                                    value = "$orderCount",
                                    modifier = Modifier.weight(1f)
                                )
                                HeroMiniMetric(
                                    label = "Avg. Order",
                                    value = CurrencyFormatter.format(avgOrderValue),
                                    modifier = Modifier.weight(1f)
                                )
                                HeroMiniMetric(
                                    label = "Low Stock",
                                    value = "${report.lowStockCount} items",
                                    modifier = Modifier.weight(1f)
                                )
                            }
                        }
                    }
                }

                // 2. Collected vs Outstanding Financial Cards
                Row(
                    modifier = Modifier.fillMaxWidth(),
                    horizontalArrangement = Arrangement.spacedBy(12.dp)
                ) {
                    FinancialMetricCard(
                        title = "Collected",
                        value = CurrencyFormatter.format(collected),
                        subtitle = "$collectionPercent% of sales",
                        icon = Icons.Default.CheckCircle,
                        accentColor = SuccessGreen,
                        badgeBg = SuccessContainer,
                        modifier = Modifier.weight(1f)
                    )
                    FinancialMetricCard(
                        title = "Outstanding",
                        value = CurrencyFormatter.format(outstanding),
                        subtitle = if (outstanding.compareTo(BigDecimal.ZERO) == 0) "All settled" else "${100 - collectionPercent}% balance due",
                        icon = Icons.Default.Schedule,
                        accentColor = if (outstanding.compareTo(BigDecimal.ZERO) == 0) SuccessGreen else DangerRed,
                        badgeBg = if (outstanding.compareTo(BigDecimal.ZERO) == 0) SuccessContainer else DangerContainer,
                        modifier = Modifier.weight(1f)
                    )
                }

                // 3. Actionable Low Stock Alert Banner
                val hasLowStock = report.lowStockCount > 0
                Card(
                    onClick = onNavigateToInventory,
                    colors = CardDefaults.cardColors(
                        containerColor = if (hasLowStock) Color(0xFFFFF8EE) else Color(0xFFF0FDF4)
                    ),
                    border = BorderStroke(
                        1.dp,
                        if (hasLowStock) Color(0xFFFED7AA) else Color(0xFFBBF7D0)
                    ),
                    shape = RoundedCornerShape(16.dp),
                    modifier = Modifier.fillMaxWidth()
                ) {
                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(horizontal = 16.dp, vertical = 14.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Row(
                            verticalAlignment = Alignment.CenterVertically,
                            modifier = Modifier.weight(1f)
                        ) {
                            Surface(
                                color = if (hasLowStock) Color(0xFFFFEDD5) else Color(0xFFDCFCE7),
                                shape = CircleShape,
                                modifier = Modifier.size(40.dp)
                            ) {
                                Box(contentAlignment = Alignment.Center) {
                                    Icon(
                                        imageVector = if (hasLowStock) Icons.Default.Warning else Icons.Default.Inventory2,
                                        contentDescription = null,
                                        tint = if (hasLowStock) WarningOrange else SuccessGreen,
                                        modifier = Modifier.size(20.dp)
                                    )
                                }
                            }
                            Spacer(modifier = Modifier.width(12.dp))
                            Column {
                                Text(
                                    text = if (hasLowStock) {
                                        "${report.lowStockCount} Low Stock Products"
                                    } else {
                                        "Inventory Stock Healthy"
                                    },
                                    fontWeight = FontWeight.Bold,
                                    fontSize = 14.sp,
                                    color = WalnutBrown
                                )
                                Text(
                                    text = if (hasLowStock) {
                                        "Tap to inspect & restock in Inventory"
                                    } else {
                                        "All furniture items above reorder level"
                                    },
                                    fontSize = 12.sp,
                                    color = MutedText
                                )
                            }
                        }
                        Icon(
                            imageVector = Icons.Default.ChevronRight,
                            contentDescription = "Open Inventory",
                            tint = if (hasLowStock) WarningOrange else SuccessGreen
                        )
                    }
                }

                // 4. Top Selling Furniture Leaderboard with Revenue Bars
                if (report.topProducts.isNotEmpty()) {
                    val maxRevenue = report.topProducts
                        .maxOfOrNull { it.totalRevenue?.toDouble() ?: 0.0 }
                        ?.coerceAtLeast(1.0) ?: 1.0

                    Row(
                        modifier = Modifier
                            .fillMaxWidth()
                            .padding(top = 4.dp),
                        horizontalArrangement = Arrangement.SpaceBetween,
                        verticalAlignment = Alignment.CenterVertically
                    ) {
                        Column {
                            Text(
                                text = "Top Selling Furniture",
                                style = MaterialTheme.typography.titleMedium,
                                fontWeight = FontWeight.ExtraBold,
                                color = WalnutBrown
                            )
                            Text(
                                text = "Ranked by revenue contribution",
                                style = MaterialTheme.typography.labelSmall,
                                color = MutedText
                            )
                        }
                        Surface(
                            color = MaterialTheme.colorScheme.primaryContainer,
                            shape = RoundedCornerShape(50)
                        ) {
                            Text(
                                text = "Top ${report.topProducts.size}",
                                color = WarmBronze,
                                fontSize = 11.sp,
                                fontWeight = FontWeight.Bold,
                                modifier = Modifier.padding(horizontal = 10.dp, vertical = 4.dp)
                            )
                        }
                    }

                    Card(
                        colors = CardDefaults.cardColors(containerColor = Color.White),
                        border = BorderStroke(1.dp, CardBorder),
                        shape = RoundedCornerShape(18.dp),
                        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
                        modifier = Modifier.fillMaxWidth()
                    ) {
                        Column(modifier = Modifier.fillMaxWidth()) {
                            report.topProducts.forEachIndexed { index, item ->
                                TopProductAnalyticsRow(
                                    rank = index + 1,
                                    item = item,
                                    maxRevenue = maxRevenue
                                )
                                if (index < report.topProducts.lastIndex) {
                                    HorizontalDivider(
                                        color = CardBorder.copy(alpha = 0.7f),
                                        modifier = Modifier.padding(horizontal = 16.dp)
                                    )
                                }
                            }
                        }
                    }
                } else {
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
                            Icon(
                                imageVector = Icons.Default.BarChart,
                                contentDescription = null,
                                tint = MutedText.copy(alpha = 0.5f),
                                modifier = Modifier.size(36.dp)
                            )
                            Spacer(modifier = Modifier.height(8.dp))
                            Text(
                                text = "No sales recorded for this period yet.",
                                color = MutedText,
                                fontSize = 13.sp
                            )
                        }
                    }
                }

                Spacer(modifier = Modifier.height(12.dp))
            }
        } else if (uiState.isLoading) {
            Box(modifier = Modifier.fillMaxSize(), contentAlignment = Alignment.Center) {
                CircularProgressIndicator(color = WarmBronze)
            }
        }
    }
}

@Composable
private fun HeroMiniMetric(
    label: String,
    value: String,
    modifier: Modifier = Modifier
) {
    Column(modifier = modifier) {
        Text(
            text = label,
            color = Color.White.copy(alpha = 0.68f),
            fontSize = 11.sp,
            fontWeight = FontWeight.Medium
        )
        Spacer(modifier = Modifier.height(2.dp))
        Text(
            text = value,
            color = Color.White,
            fontSize = 15.sp,
            fontWeight = FontWeight.Bold,
            maxLines = 1,
            overflow = TextOverflow.Ellipsis
        )
    }
}

@Composable
private fun FinancialMetricCard(
    title: String,
    value: String,
    subtitle: String,
    icon: ImageVector,
    accentColor: Color,
    badgeBg: Color,
    modifier: Modifier = Modifier
) {
    Card(
        modifier = modifier,
        colors = CardDefaults.cardColors(containerColor = Color.White),
        border = BorderStroke(1.dp, CardBorder),
        elevation = CardDefaults.cardElevation(defaultElevation = 1.dp),
        shape = RoundedCornerShape(18.dp)
    ) {
        Column(modifier = Modifier.padding(14.dp)) {
            Row(
                modifier = Modifier.fillMaxWidth(),
                horizontalArrangement = Arrangement.SpaceBetween,
                verticalAlignment = Alignment.CenterVertically
            ) {
                Text(
                    text = title,
                    style = MaterialTheme.typography.labelMedium,
                    color = MutedText,
                    fontWeight = FontWeight.SemiBold
                )
                Surface(
                    color = badgeBg,
                    shape = RoundedCornerShape(10.dp),
                    modifier = Modifier.size(32.dp)
                ) {
                    Box(contentAlignment = Alignment.Center) {
                        Icon(
                            imageVector = icon,
                            contentDescription = null,
                            tint = accentColor,
                            modifier = Modifier.size(18.dp)
                        )
                    }
                }
            }
            Spacer(modifier = Modifier.height(10.dp))
            Text(
                text = value,
                style = MaterialTheme.typography.titleLarge,
                fontWeight = FontWeight.ExtraBold,
                color = WalnutBrown,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
            Spacer(modifier = Modifier.height(2.dp))
            Text(
                text = subtitle,
                style = MaterialTheme.typography.labelSmall,
                color = accentColor,
                fontWeight = FontWeight.Medium,
                maxLines = 1,
                overflow = TextOverflow.Ellipsis
            )
        }
    }
}

@Composable
private fun TopProductAnalyticsRow(
    rank: Int,
    item: ProductSalesSummary,
    maxRevenue: Double
) {
    val revenue = item.totalRevenue?.toDouble() ?: 0.0
    val ratio = (revenue / maxRevenue).toFloat().coerceIn(0.06f, 1f)

    val (rankBg, rankText) = when (rank) {
        1 -> Color(0xFFFEF3C7) to Color(0xFFB45309)
        2 -> Color(0xFFF1F5F9) to Color(0xFF475569)
        3 -> Color(0xFFFFEDD5) to Color(0xFFC2410C)
        else -> MaterialTheme.colorScheme.primaryContainer to WarmBronze
    }

    Column(
        modifier = Modifier
            .fillMaxWidth()
            .padding(horizontal = 16.dp, vertical = 14.dp)
    ) {
        Row(
            modifier = Modifier.fillMaxWidth(),
            verticalAlignment = Alignment.Top
        ) {
            // Rank Pill
            Surface(
                color = rankBg,
                shape = RoundedCornerShape(10.dp),
                modifier = Modifier.size(32.dp)
            ) {
                Box(contentAlignment = Alignment.Center) {
                    Text(
                        text = "#$rank",
                        color = rankText,
                        fontSize = 12.sp,
                        fontWeight = FontWeight.ExtraBold
                    )
                }
            }

            Spacer(modifier = Modifier.width(12.dp))

            // Product Name & Qty Sold
            Column(modifier = Modifier.weight(1f)) {
                Text(
                    text = item.productName ?: "Furniture Item",
                    fontWeight = FontWeight.Bold,
                    fontSize = 14.sp,
                    color = WalnutBrown,
                    maxLines = 2,
                    overflow = TextOverflow.Ellipsis,
                    lineHeight = 19.sp
                )
                Spacer(modifier = Modifier.height(3.dp))
                Text(
                    text = "${item.quantitySold} units sold",
                    fontSize = 12.sp,
                    color = MutedText,
                    fontWeight = FontWeight.Medium
                )
            }

            Spacer(modifier = Modifier.width(12.dp))

            // Right-Aligned Revenue
            Text(
                text = CurrencyFormatter.format(item.totalRevenue),
                fontWeight = FontWeight.ExtraBold,
                fontSize = 15.sp,
                color = WarmBronze
            )
        }

        Spacer(modifier = Modifier.height(10.dp))

        // Proportional Revenue Share Bar
        Box(
            modifier = Modifier
                .fillMaxWidth()
                .height(6.dp)
                .clip(RoundedCornerShape(50))
                .background(Color(0xFFEEF2EF))
        ) {
            Box(
                modifier = Modifier
                    .fillMaxWidth(ratio)
                    .fillMaxHeight()
                    .clip(RoundedCornerShape(50))
                    .background(
                        Brush.horizontalGradient(
                            colors = listOf(WarmBronze, Color(0xFF3E7A5D))
                        )
                    )
            )
        }
    }
}

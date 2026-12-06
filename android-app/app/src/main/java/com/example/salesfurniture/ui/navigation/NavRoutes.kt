package com.example.salesfurniture.ui.navigation

import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.filled.Assessment
import androidx.compose.material.icons.filled.Inventory
import androidx.compose.material.icons.filled.LocalShipping
import androidx.compose.material.icons.filled.Person
import androidx.compose.material.icons.filled.PointOfSale
import androidx.compose.material.icons.filled.Receipt
import androidx.compose.material.icons.filled.Schedule
import androidx.compose.ui.graphics.vector.ImageVector

sealed class Screen(val route: String, val title: String, val icon: ImageVector, val requiresAdmin: Boolean = false) {
    object Login : Screen("login", "Login", Icons.Default.PointOfSale)
    object Pos : Screen("pos", "Sale", Icons.Default.PointOfSale)
    object Shift : Screen("shift", "Shift", Icons.Default.Schedule)
    object Orders : Screen("orders", "Orders", Icons.Default.Receipt)
    object Inventory : Screen("inventory", "Inventory", Icons.Default.Inventory)
    object Purchases : Screen("purchases", "Purchases", Icons.Default.LocalShipping, requiresAdmin = true)
    object Reports : Screen("reports", "Reports", Icons.Default.Assessment, requiresAdmin = true)
    object Account : Screen("account", "Account", Icons.Default.Person)

    companion object {
        fun navItems(isAdmin: Boolean): List<Screen> {
            val items = mutableListOf(Pos, Shift, Orders, Inventory)
            if (isAdmin) {
                items.add(Purchases)
                items.add(Reports)
            }
            return items
        }
    }
}

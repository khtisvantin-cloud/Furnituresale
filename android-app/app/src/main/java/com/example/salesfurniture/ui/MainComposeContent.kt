package com.example.salesfurniture.ui

import androidx.activity.ComponentActivity
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import com.example.salesfurniture.ui.navigation.MainAppNavigation
import com.example.salesfurniture.ui.theme.SalesFurnitureTheme

fun setAppContent(activity: ComponentActivity) {
    activity.enableEdgeToEdge()
    activity.setContent {
        SalesFurnitureTheme {
            MainAppNavigation()
        }
    }
}

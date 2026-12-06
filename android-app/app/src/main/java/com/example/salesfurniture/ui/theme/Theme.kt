package com.example.salesfurniture.ui.theme

import android.app.Activity
import androidx.compose.foundation.isSystemInDarkTheme
import androidx.compose.material3.MaterialTheme
import androidx.compose.material3.darkColorScheme
import androidx.compose.material3.lightColorScheme
import androidx.compose.runtime.Composable
import androidx.compose.runtime.SideEffect
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.platform.LocalView
import androidx.core.view.WindowCompat

// Modern Luxury Furniture Showroom Palette (Deep Forest Green #1C3B2C)
val WalnutBrown = Color(0xFF14241C)
val WarmBronze = Color(0xFF1C3B2C)
val DeepWalnut = Color(0xFF12281E)
val LightTimber = Color(0xFF5A9A7A)
val SoftCream = Color(0xFFF6F8F7)
val WarmSand = Color(0xFFE7EFEA)
val CardSurface = Color(0xFFFFFFFF)
val CardBorder = Color(0xFFE0E8E3)
val MutedText = Color(0xFF5F6E66)
val SuccessGreen = Color(0xFF15803D)
val SuccessContainer = Color(0xFFDCFCE7)
val WarningOrange = Color(0xFFD97706)
val WarningContainer = Color(0xFFFEF3C7)
val DangerRed = Color(0xFFC62828)
val DangerContainer = Color(0xFFFEE2E2)

private val LightColorScheme = lightColorScheme(
    primary = WarmBronze,
    onPrimary = Color.White,
    primaryContainer = Color(0xFFE2EFE8),
    onPrimaryContainer = WalnutBrown,
    secondary = LightTimber,
    onSecondary = Color.White,
    secondaryContainer = Color(0xFFEDF5F0),
    onSecondaryContainer = WalnutBrown,
    tertiary = SuccessGreen,
    onTertiary = Color.White,
    background = SoftCream,
    onBackground = WalnutBrown,
    surface = CardSurface,
    onSurface = WalnutBrown,
    surfaceVariant = WarmSand,
    onSurfaceVariant = MutedText,
    outline = Color(0xFF7B8C83),
    outlineVariant = CardBorder,
    error = DangerRed,
    onError = Color.White,
    errorContainer = DangerContainer,
    onErrorContainer = Color(0xFF7F1D1D)
)

private val DarkColorScheme = darkColorScheme(
    primary = LightTimber,
    onPrimary = WalnutBrown,
    primaryContainer = WarmBronze,
    onPrimaryContainer = Color.White,
    secondary = WarmBronze,
    onSecondary = Color.White,
    background = Color(0xFF16120F),
    onBackground = SoftCream,
    surface = Color(0xFF211B17),
    onSurface = SoftCream,
    surfaceVariant = Color(0xFF2E2620),
    onSurfaceVariant = Color(0xFFD4C7BC),
    outlineVariant = Color(0xFF3E342C)
)

@Composable
fun SalesFurnitureTheme(
    darkTheme: Boolean = isSystemInDarkTheme(),
    content: @Composable () -> Unit
) {
    val colorScheme = if (darkTheme) DarkColorScheme else LightColorScheme
    val view = LocalView.current

    if (!view.isInEditMode) {
        SideEffect {
            val window = (view.context as? Activity)?.window
            if (window != null) {
                WindowCompat.getInsetsController(window, view).isAppearanceLightStatusBars = !darkTheme
            }
        }
    }

    MaterialTheme(
        colorScheme = colorScheme,
        content = content
    )
}

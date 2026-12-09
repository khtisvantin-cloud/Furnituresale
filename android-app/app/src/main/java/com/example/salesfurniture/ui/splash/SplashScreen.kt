package com.example.salesfurniture.ui.splash

import android.view.animation.OvershootInterpolator
import androidx.compose.animation.core.Animatable
import androidx.compose.animation.core.Easing
import androidx.compose.animation.core.FastOutSlowInEasing
import androidx.compose.animation.core.tween
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.rounded.Weekend
import androidx.compose.material3.CircularProgressIndicator
import androidx.compose.material3.Icon
import androidx.compose.material3.Surface
import androidx.compose.material3.Text
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.runtime.remember
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.graphics.graphicsLayer
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextAlign
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import com.example.salesfurniture.BuildConfig
import com.example.salesfurniture.data.model.User
import com.example.salesfurniture.data.repository.AppRepository
import kotlinx.coroutines.async
import kotlinx.coroutines.coroutineScope
import kotlinx.coroutines.delay
import kotlinx.coroutines.suspendCancellableCoroutine
import kotlinx.coroutines.withTimeoutOrNull
import kotlin.coroutines.resume

private val SplashBackground = Color(0xFFFAFAFA)
private val SplashForestGreen = Color(0xFF234230)
private val SplashWarmCream = Color(0xFFF2E3C6)
private val SplashSlateMuted = Color(0xFF64748B)
private val SplashSubtleGray = Color(0xFF94A3B8)

private val EaseOutBackEasing = Easing { fraction ->
    OvershootInterpolator(1.6f).getInterpolation(fraction)
}

/**
 * Minimalist, responsive SplashScreen for the Furniture Sale Management System
 * Cashier POS mobile app.
 *
 * - Runs a 900ms Fade + Scale (easeOutBack) entrance animation.
 * - Holds for at least 2 seconds while verifying any saved Laravel Sanctum Bearer token.
 * - Routes cleanly to MainNavigation (Sale, Shift, Orders, Inventory) or LoginScreen.
 */
@Composable
fun SplashScreen(
    onFinished: (isAuthenticated: Boolean) -> Unit
) {
    val context = LocalContext.current
    val repository = remember(context) { AppRepository.getInstance(context) }

    val scaleAnim = remember { Animatable(0.78f) }
    val alphaAnim = remember { Animatable(0f) }

    // Smooth 900ms combined Fade + Scale (easeOutBack) entrance animation
    LaunchedEffect(Unit) {
        coroutineScope {
            async {
                scaleAnim.animateTo(
                    targetValue = 1f,
                    animationSpec = tween(durationMillis = 900, easing = EaseOutBackEasing)
                )
            }
            async {
                alphaAnim.animateTo(
                    targetValue = 1f,
                    animationSpec = tween(durationMillis = 680, easing = FastOutSlowInEasing)
                )
            }
        }
    }

    // Minimum 2-second splash delay + parallel Laravel Sanctum token verification
    LaunchedEffect(Unit) {
        val isAuthenticated = coroutineScope {
            val minDelayJob = async { delay(2000L) }
            val authCheckJob = async { verifySanctumSession(repository) }
            minDelayJob.await()
            authCheckJob.await()
        }
        onFinished(isAuthenticated)
    }

    Surface(
        modifier = Modifier.fillMaxSize(),
        color = SplashBackground
    ) {
        Column(
            modifier = Modifier
                .fillMaxSize()
                .statusBarsPadding()
                .navigationBarsPadding()
                .padding(horizontal = 24.dp),
            horizontalAlignment = Alignment.CenterHorizontally
        ) {
            Spacer(modifier = Modifier.weight(1f))

            // Center Brand Lockup with Fade + Scale entrance animation
            Column(
                horizontalAlignment = Alignment.CenterHorizontally,
                modifier = Modifier.graphicsLayer {
                    scaleX = scaleAnim.value
                    scaleY = scaleAnim.value
                    alpha = alphaAnim.value.coerceIn(0f, 1f)
                }
            ) {
                // 120x120 Deep Forest Green Circular Badge with Warm Cream Sofa Icon
                Box(
                    modifier = Modifier
                        .size(120.dp)
                        .background(color = SplashForestGreen, shape = CircleShape),
                    contentAlignment = Alignment.Center
                ) {
                    Icon(
                        imageVector = Icons.Rounded.Weekend,
                        contentDescription = "Furniture POS Logo",
                        tint = SplashWarmCream,
                        modifier = Modifier.size(54.dp)
                    )
                }

                Spacer(modifier = Modifier.height(20.dp))

                Text(
                    text = "FURNITURE POS",
                    color = SplashForestGreen,
                    fontSize = 24.sp,
                    fontWeight = FontWeight.ExtraBold,
                    letterSpacing = 1.2.sp,
                    textAlign = TextAlign.Center
                )

                Spacer(modifier = Modifier.height(6.dp))

                Text(
                    text = "Cashier Management System",
                    color = SplashSlateMuted,
                    fontSize = 14.sp,
                    fontWeight = FontWeight.Medium,
                    letterSpacing = 0.3.sp,
                    textAlign = TextAlign.Center
                )
            }

            Spacer(modifier = Modifier.weight(1f))

            // Bottom Section: Compact CircularProgressIndicator + Terminal Version
            CircularProgressIndicator(
                modifier = Modifier.size(24.dp),
                color = SplashForestGreen,
                strokeWidth = 2.5.dp
            )

            Spacer(modifier = Modifier.height(24.dp))

            Text(
                text = "v${BuildConfig.VERSION_NAME} • Cashier Terminal",
                color = SplashSubtleGray,
                fontSize = 12.sp,
                fontWeight = FontWeight.Medium,
                letterSpacing = 0.4.sp,
                textAlign = TextAlign.Center
            )

            Spacer(modifier = Modifier.height(20.dp))
        }
    }
}

/**
 * Checks SessionManager for a saved Laravel Sanctum Bearer token and verifies it
 * against `GET /api/me` when online. Clears expired tokens on 401 Unauthorized.
 */
private suspend fun verifySanctumSession(repository: AppRepository): Boolean {
    val session = repository.sessionManager
    val token = session.token?.trim()
    val user = session.user

    if (!session.isLoggedIn || token.isNullOrEmpty() || user == null) {
        return false
    }

    if (repository.isUseMock) {
        return true
    }

    val verified = withTimeoutOrNull(4500L) {
        suspendCancellableCoroutine<Boolean> { continuation ->
            repository.refreshProfile(object : AppRepository.RepositoryCallback<User> {
                override fun onSuccess(result: User) {
                    if (continuation.isActive) continuation.resume(true)
                }

                override fun onError(message: String, fieldErrors: Map<String, String>) {
                    val lower = message.lowercase()
                    val isUnauthorized = lower.contains("401") || lower.contains("unauthenticated")
                    if (isUnauthorized) {
                        repository.logout()
                        if (continuation.isActive) continuation.resume(false)
                    } else {
                        // Keep cached session if server is temporarily unreachable
                        if (continuation.isActive) continuation.resume(true)
                    }
                }
            })
        }
    }

    return verified ?: true
}

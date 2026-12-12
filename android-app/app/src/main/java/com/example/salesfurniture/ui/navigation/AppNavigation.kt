package com.example.salesfurniture.ui.navigation

import androidx.compose.animation.Crossfade
import androidx.compose.animation.core.tween
import androidx.compose.foundation.BorderStroke
import androidx.compose.foundation.Image
import androidx.compose.foundation.background
import androidx.compose.foundation.clickable
import androidx.compose.foundation.interaction.MutableInteractionSource
import androidx.compose.foundation.layout.*
import androidx.compose.foundation.shape.CircleShape
import androidx.compose.foundation.shape.RoundedCornerShape
import androidx.compose.material.icons.Icons
import androidx.compose.material.icons.automirrored.filled.ExitToApp
import androidx.compose.material.icons.filled.Person
import androidx.compose.material3.*
import androidx.compose.runtime.*
import androidx.compose.ui.Alignment
import androidx.compose.ui.Modifier
import androidx.compose.ui.draw.clip
import androidx.compose.ui.graphics.Color
import androidx.compose.ui.layout.ContentScale
import androidx.compose.ui.platform.LocalContext
import androidx.compose.ui.res.painterResource
import androidx.compose.ui.text.font.FontWeight
import androidx.compose.ui.text.style.TextOverflow
import androidx.compose.ui.unit.dp
import androidx.compose.ui.unit.sp
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.currentBackStackEntryAsState
import androidx.navigation.compose.rememberNavController
import coil.compose.AsyncImage
import com.example.salesfurniture.R
import com.example.salesfurniture.ui.account.AccountScreen
import com.example.salesfurniture.ui.account.AccountViewModel
import com.example.salesfurniture.ui.inventory.InventoryScreen
import com.example.salesfurniture.ui.inventory.InventoryViewModel
import com.example.salesfurniture.ui.login.LoginScreen
import com.example.salesfurniture.ui.login.LoginViewModel
import com.example.salesfurniture.ui.orders.OrdersScreen
import com.example.salesfurniture.ui.orders.OrdersViewModel
import com.example.salesfurniture.ui.pos.PosScreen
import com.example.salesfurniture.ui.pos.PosViewModel
import com.example.salesfurniture.ui.purchases.PurchasesScreen
import com.example.salesfurniture.ui.purchases.PurchasesViewModel
import com.example.salesfurniture.ui.reports.SalesReportScreen
import com.example.salesfurniture.ui.reports.SalesReportViewModel
import com.example.salesfurniture.ui.shift.ShiftScreen
import com.example.salesfurniture.ui.shift.ShiftViewModel
import com.example.salesfurniture.ui.splash.SplashScreen
import com.example.salesfurniture.ui.theme.CardBorder
import com.example.salesfurniture.ui.theme.MutedText
import com.example.salesfurniture.ui.theme.WarmBronze

@Composable
fun MainAppNavigation() {
    val context = LocalContext.current
    val loginViewModel: LoginViewModel = viewModel(factory = LoginViewModel.Factory(context))
    val loginUiState by loginViewModel.uiState.collectAsState()
    var showSplash by remember { mutableStateOf(true) }

    val screenStage = when {
        showSplash -> "splash"
        !loginUiState.isLoggedIn -> "login"
        else -> "main"
    }

    Crossfade(
        targetState = screenStage,
        animationSpec = tween(durationMillis = 350),
        label = "AppRootTransition"
    ) { stage ->
        when (stage) {
            "splash" -> {
                SplashScreen(
                    onFinished = { isAuthenticated ->
                        if (isAuthenticated) {
                            loginViewModel.checkSession()
                        } else {
                            loginViewModel.logout()
                        }
                        showSplash = false
                    }
                )
            }

            "login" -> {
                LoginScreen(
                    viewModel = loginViewModel,
                    onLoginSuccess = { loginViewModel.checkSession() }
                )
            }

            else -> {
                MainAuthenticatedContent(
                    loginViewModel = loginViewModel,
                    loginUiState = loginUiState
                )
            }
        }
    }
}

@Composable
private fun MainAuthenticatedContent(
    loginViewModel: LoginViewModel,
    loginUiState: com.example.salesfurniture.ui.login.LoginUiState
) {
    val context = LocalContext.current
    val user = loginUiState.currentUser
        val isAdmin = user != null && user.isAdmin
        val navItems = Screen.navItems(isAdmin)

        val navController = rememberNavController()
        val navBackStackEntry by navController.currentBackStackEntryAsState()
        val currentRoute = navBackStackEntry?.destination?.route ?: Screen.Pos.route

        val posViewModel: PosViewModel = viewModel(factory = PosViewModel.Factory(context))
        val shiftViewModel: ShiftViewModel = viewModel(factory = ShiftViewModel.Factory(context))
        val ordersViewModel: OrdersViewModel = viewModel(factory = OrdersViewModel.Factory(context))
        val inventoryViewModel: InventoryViewModel = viewModel(factory = InventoryViewModel.Factory(context))
        val purchasesViewModel: PurchasesViewModel = viewModel(factory = PurchasesViewModel.Factory(context))
        val reportsViewModel: SalesReportViewModel = viewModel(factory = SalesReportViewModel.Factory(context))
        val accountViewModel: AccountViewModel = viewModel(factory = AccountViewModel.Factory(context))

        BoxWithConstraints(modifier = Modifier.fillMaxSize()) {
            val isTablet = maxWidth >= 720.dp

            if (isTablet) {
                Row(modifier = Modifier.fillMaxSize()) {
                    NavigationRail(
                        header = {
                            Column(
                                modifier = Modifier
                                    .statusBarsPadding()
                                    .padding(vertical = 12.dp, horizontal = 6.dp),
                                horizontalAlignment = Alignment.CenterHorizontally
                            ) {
                                Image(
                                    painter = painterResource(id = R.drawable.brand_logo),
                                    contentDescription = "Furniture Store Logo",
                                    contentScale = ContentScale.Fit,
                                    modifier = Modifier
                                        .width(64.dp)
                                        .height(30.dp)
                                )
                                Spacer(modifier = Modifier.height(6.dp))
                                Text(
                                    text = user?.name ?: "User",
                                    style = MaterialTheme.typography.labelMedium,
                                    fontWeight = FontWeight.Bold,
                                    fontSize = 11.sp,
                                    maxLines = 1,
                                    overflow = TextOverflow.Ellipsis
                                )
                                Text(
                                    text = user?.role?.uppercase() ?: "CASHIER",
                                    style = MaterialTheme.typography.labelSmall,
                                    color = MaterialTheme.colorScheme.primary,
                                    fontSize = 9.sp
                                )
                            }
                        }
                    ) {
                        Spacer(modifier = Modifier.weight(1f))

                        navItems.forEach { screen ->
                            NavigationRailItem(
                                selected = currentRoute == screen.route,
                                onClick = {
                                    if (currentRoute != screen.route) {
                                        navigateToTab(navController, screen.route)
                                    }
                                },
                                icon = { Icon(screen.icon, contentDescription = screen.title) },
                                label = { Text(screen.title, maxLines = 1, fontSize = 10.sp) }
                            )
                        }

                        Spacer(modifier = Modifier.weight(1f))

                        NavigationRailItem(
                            selected = false,
                            onClick = { loginViewModel.logout() },
                            icon = { Icon(Icons.AutoMirrored.Filled.ExitToApp, contentDescription = "Logout") },
                            label = { Text("Logout", fontSize = 10.sp) }
                        )
                    }

                    Box(modifier = Modifier.weight(1f).fillMaxHeight()) {
                        NavHostContent(
                            navController = navController,
                            posViewModel = posViewModel,
                            shiftViewModel = shiftViewModel,
                            ordersViewModel = ordersViewModel,
                            inventoryViewModel = inventoryViewModel,
                            purchasesViewModel = purchasesViewModel,
                            reportsViewModel = reportsViewModel,
                            accountViewModel = accountViewModel,
                            onProfileUpdated = { loginViewModel.checkSession() },
                            onLogout = { loginViewModel.logout() }
                        )
                    }
                }
            } else {
                Scaffold(
                    containerColor = MaterialTheme.colorScheme.background,
                    topBar = {
                        Surface(
                            color = MaterialTheme.colorScheme.surface,
                            shadowElevation = 0.dp
                        ) {
                            Column {
                                Row(
                                    modifier = Modifier
                                        .fillMaxWidth()
                                        .statusBarsPadding()
                                        .padding(horizontal = 16.dp, vertical = 10.dp),
                                    horizontalArrangement = Arrangement.SpaceBetween,
                                    verticalAlignment = Alignment.CenterVertically
                                ) {
                                    // Brand Logo on the Left
                                    Image(
                                        painter = painterResource(id = R.drawable.brand_logo),
                                        contentDescription = "Furniture Store Logo",
                                        contentScale = ContentScale.Fit,
                                        modifier = Modifier
                                            .height(46.dp)
                                            .widthIn(max = 148.dp)
                                    )

                                    // Account + Logout on the Right
                                    Row(
                                        verticalAlignment = Alignment.CenterVertically,
                                        horizontalArrangement = Arrangement.spacedBy(8.dp)
                                    ) {
                                        Row(
                                            verticalAlignment = Alignment.CenterVertically,
                                            modifier = Modifier
                                                .clip(RoundedCornerShape(12.dp))
                                                .clickable {
                                                    if (currentRoute != Screen.Account.route) {
                                                        navController.navigate(Screen.Account.route) {
                                                            launchSingleTop = true
                                                        }
                                                    }
                                                }
                                                .padding(horizontal = 6.dp, vertical = 2.dp)
                                        ) {
                                            val initials = (user?.name ?: "U")
                                                .trim()
                                                .split(" ")
                                                .filter { it.isNotEmpty() }
                                                .take(2)
                                                .joinToString("") { it.take(1).uppercase() }
                                                .ifEmpty { "U" }

                                            Box(
                                                modifier = Modifier
                                                    .size(36.dp)
                                                    .clip(CircleShape)
                                                    .background(WarmBronze),
                                                contentAlignment = Alignment.Center
                                            ) {
                                                Text(
                                                    text = initials,
                                                    color = Color.White,
                                                    fontWeight = FontWeight.Bold,
                                                    fontSize = 13.sp
                                                )
                                                if (!user?.avatarUrl.isNullOrBlank()) {
                                                    AsyncImage(
                                                        model = user?.avatarUrl,
                                                        contentDescription = "Profile",
                                                        contentScale = ContentScale.Crop,
                                                        modifier = Modifier.fillMaxSize()
                                                    )
                                                }
                                            }
                                            Spacer(modifier = Modifier.width(8.dp))
                                            Column(horizontalAlignment = Alignment.Start) {
                                                Text(
                                                    text = user?.name ?: "User",
                                                    fontWeight = FontWeight.Bold,
                                                    style = MaterialTheme.typography.titleSmall,
                                                    color = MaterialTheme.colorScheme.onSurface,
                                                    maxLines = 1,
                                                    overflow = TextOverflow.Ellipsis
                                                )
                                                Spacer(modifier = Modifier.height(2.dp))
                                                Surface(
                                                    color = MaterialTheme.colorScheme.primaryContainer,
                                                    shape = RoundedCornerShape(6.dp)
                                                ) {
                                                    Text(
                                                        text = (user?.role ?: "CASHIER").uppercase(),
                                                        style = MaterialTheme.typography.labelSmall,
                                                        color = WarmBronze,
                                                        fontWeight = FontWeight.Bold,
                                                        fontSize = 9.sp,
                                                        modifier = Modifier.padding(horizontal = 6.dp, vertical = 1.dp)
                                                    )
                                                }
                                            }
                                        }

                                        Surface(
                                            onClick = { loginViewModel.logout() },
                                            color = MaterialTheme.colorScheme.surfaceVariant.copy(alpha = 0.6f),
                                            shape = CircleShape,
                                            modifier = Modifier.size(36.dp)
                                        ) {
                                            Box(contentAlignment = Alignment.Center) {
                                                Icon(
                                                    imageVector = Icons.AutoMirrored.Filled.ExitToApp,
                                                    contentDescription = "Logout",
                                                    tint = MutedText,
                                                    modifier = Modifier.size(18.dp)
                                                )
                                            }
                                        }
                                    }
                                }
                                HorizontalDivider(thickness = 1.dp, color = CardBorder)
                            }
                        }
                    },
                    bottomBar = {
                        Surface(
                            color = Color.White,
                            shape = RoundedCornerShape(topStart = 28.dp, topEnd = 28.dp),
                            border = BorderStroke(1.dp, Color(0xFFEDF1EE)),
                            shadowElevation = 12.dp,
                            modifier = Modifier.fillMaxWidth()
                        ) {
                            Row(
                                modifier = Modifier
                                    .fillMaxWidth()
                                    .navigationBarsPadding()
                                    .padding(horizontal = 12.dp, vertical = 10.dp),
                                horizontalArrangement = Arrangement.SpaceAround,
                                verticalAlignment = Alignment.CenterVertically
                            ) {
                                navItems.forEach { screen ->
                                    val selected = currentRoute == screen.route
                                    val activeIconColor = Color(0xFF0F3D29)
                                    val activePillColor = Color(0xFFD6F3E3)
                                    val inactiveColor = Color(0xFF5F6B7A)

                                    Column(
                                        modifier = Modifier
                                            .weight(1f)
                                            .clickable(
                                                interactionSource = remember { MutableInteractionSource() },
                                                indication = null
                                            ) {
                                                if (!selected) {
                                                    navigateToTab(navController, screen.route)
                                                }
                                            },
                                        horizontalAlignment = Alignment.CenterHorizontally,
                                        verticalArrangement = Arrangement.Center
                                    ) {
                                        Box(
                                            modifier = Modifier
                                                .width(60.dp)
                                                .height(34.dp)
                                                .background(
                                                    color = if (selected) activePillColor else Color.Transparent,
                                                    shape = CircleShape
                                                ),
                                            contentAlignment = Alignment.Center
                                        ) {
                                            Icon(
                                                imageVector = screen.icon,
                                                contentDescription = screen.title,
                                                tint = if (selected) activeIconColor else inactiveColor,
                                                modifier = Modifier.size(23.dp)
                                            )
                                        }
                                        Spacer(modifier = Modifier.height(4.dp))
                                        Text(
                                            text = screen.title,
                                            maxLines = 1,
                                            overflow = TextOverflow.Ellipsis,
                                            fontSize = 12.sp,
                                            fontWeight = if (selected) FontWeight.Bold else FontWeight.Medium,
                                            color = if (selected) activeIconColor else inactiveColor
                                        )
                                    }
                                }
                            }
                        }
                    }
                ) { padding ->
                    Box(modifier = Modifier.fillMaxSize().padding(padding)) {
                        NavHostContent(
                            navController = navController,
                            posViewModel = posViewModel,
                            shiftViewModel = shiftViewModel,
                            ordersViewModel = ordersViewModel,
                            inventoryViewModel = inventoryViewModel,
                            purchasesViewModel = purchasesViewModel,
                            reportsViewModel = reportsViewModel,
                            accountViewModel = accountViewModel,
                            onProfileUpdated = { loginViewModel.checkSession() },
                            onLogout = { loginViewModel.logout() }
                        )
                    }
                }
            }
        }
    }

@Composable
fun NavHostContent(
    navController: androidx.navigation.NavHostController,
    posViewModel: PosViewModel,
    shiftViewModel: ShiftViewModel,
    ordersViewModel: OrdersViewModel,
    inventoryViewModel: InventoryViewModel,
    purchasesViewModel: PurchasesViewModel,
    reportsViewModel: SalesReportViewModel,
    accountViewModel: AccountViewModel,
    onProfileUpdated: () -> Unit,
    onLogout: () -> Unit
) {
    NavHost(
        navController = navController,
        startDestination = Screen.Pos.route
    ) {
        composable(Screen.Pos.route) {
            PosScreen(
                viewModel = posViewModel,
                onNavigateToShift = {
                    navigateToTab(navController, Screen.Shift.route)
                }
            )
        }
        composable(Screen.Shift.route) {
            ShiftScreen(viewModel = shiftViewModel)
        }
        composable(Screen.Orders.route) {
            OrdersScreen(viewModel = ordersViewModel)
        }
        composable(Screen.Inventory.route) {
            InventoryScreen(viewModel = inventoryViewModel)
        }
        composable(Screen.Purchases.route) {
            PurchasesScreen(viewModel = purchasesViewModel)
        }
        composable(Screen.Reports.route) {
            SalesReportScreen(
                viewModel = reportsViewModel,
                onNavigateToInventory = {
                    navigateToTab(navController, Screen.Inventory.route)
                }
            )
        }
        composable(Screen.Account.route) {
            AccountScreen(
                viewModel = accountViewModel,
                onBack = { navController.popBackStack() },
                onProfileUpdated = onProfileUpdated,
                onLogout = onLogout
            )
        }
    }
}

private fun navigateToTab(
    navController: androidx.navigation.NavHostController,
    route: String
) {
    if (route == Screen.Pos.route) {
        navController.navigate(Screen.Pos.route) {
            popUpTo(Screen.Pos.route) { inclusive = false }
            launchSingleTop = true
        }
    } else {
        navController.navigate(route) {
            popUpTo(Screen.Pos.route) { saveState = true }
            launchSingleTop = true
            restoreState = true
        }
    }
}

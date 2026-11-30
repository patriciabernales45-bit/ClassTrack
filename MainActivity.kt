package com.example.classtrack

import android.Manifest
import android.os.Build
import android.os.Bundle
import androidx.activity.ComponentActivity
import androidx.activity.SystemBarStyle
import androidx.activity.compose.rememberLauncherForActivityResult
import androidx.activity.compose.setContent
import androidx.activity.enableEdgeToEdge
import androidx.activity.result.contract.ActivityResultContracts
import androidx.compose.foundation.background
import androidx.compose.foundation.layout.Box
import androidx.compose.foundation.layout.fillMaxSize
import androidx.compose.runtime.Composable
import androidx.compose.runtime.LaunchedEffect
import androidx.compose.ui.Modifier
import androidx.lifecycle.viewmodel.compose.viewModel
import androidx.navigation.NavType
import androidx.navigation.compose.NavHost
import androidx.navigation.compose.composable
import androidx.navigation.compose.rememberNavController
import androidx.navigation.navArgument

/** The only Activity of the app. Every screen is a Composable that is swapped inside it. */
class MainActivity : ComponentActivity() {
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        // draw behind the status bar, but keep the dark icons (the design is light)
        enableEdgeToEdge(statusBarStyle = SystemBarStyle.light(android.graphics.Color.TRANSPARENT, android.graphics.Color.TRANSPARENT))
        setContent { AppTheme { App() } }
    }
}

/** The "map" of the app: which screen opens after which. */
@Composable
fun App() {
    val vm: AppViewModel = viewModel()
    val nav = rememberNavController()

    // Android 13+: ask for permission to show reminder notifications
    val askNotifications = rememberLauncherForActivityResult(ActivityResultContracts.RequestPermission()) { }
    LaunchedEffect(Unit) {
        if (Build.VERSION.SDK_INT >= 33) askNotifications.launch(Manifest.permission.POST_NOTIFICATIONS)
    }

    val int = { name: String -> navArgument(name) { type = NavType.IntType } }

    Box(Modifier.fillMaxSize().background(Cream)) {
        NavHost(nav, startDestination = "splash") {
            // 1) Landing page. "Get Started" -> Home if already logged in, otherwise Login
            composable("splash") {
                SplashScreen { nav.navigate(if (vm.loggedIn) "main" else "auth") { popUpTo("splash") { inclusive = true } } }
            }
            // 2) Login / Register -> Home
            composable("auth") {
                AuthScreen(vm,
                    onDone = { nav.navigate("main") { popUpTo("auth") { inclusive = true } } },
                    onClose = { nav.navigate("splash") { popUpTo("auth") { inclusive = true } } })
            }
            // 3) The 4 tabs: Home, Schedule, Reminders, Profile
            composable("main") { MainScreen(vm, nav) }
            // 4) Other screens
            composable("add/{id}", listOf(int("id"))) { AddClassScreen(vm, nav, it.arguments!!.getInt("id")) }
            composable("detail/{id}", listOf(int("id"))) { SubjectDetailScreen(vm, nav, it.arguments!!.getInt("id")) }
            composable("note/{classId}/{noteId}", listOf(int("classId"), int("noteId"))) {
                NoteScreen(vm, nav, it.arguments!!.getInt("classId"), it.arguments!!.getInt("noteId"))
            }
            composable("settings") { SettingsScreen(vm, nav) }
            composable("history") { HistoryScreen(vm, nav) }
            composable("editprofile") { EditProfileScreen(vm, nav) }
        }
    }
}

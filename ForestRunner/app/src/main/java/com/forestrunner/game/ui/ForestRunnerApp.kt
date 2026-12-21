package com.forestrunner.game.ui

import androidx.activity.compose.BackHandler
import androidx.compose.runtime.Composable
import androidx.compose.runtime.getValue
import androidx.compose.runtime.remember
import androidx.lifecycle.compose.collectAsStateWithLifecycle
import androidx.lifecycle.viewmodel.compose.viewModel
import com.forestrunner.game.render.GameRenderer
import com.forestrunner.game.render.SpriteCache

/** Top-level screen switch: Main Menu or Game (the Game Over panel overlays the game). */
@Composable
fun ForestRunnerApp(vm: GameViewModel = viewModel()) {
    val renderer = remember { GameRenderer(SpriteCache()) }
    val best by vm.highScore.collectAsStateWithLifecycle()

    when (vm.screen) {
        Screen.MENU -> MainMenuScreen(
            engine = vm.menuEngine,
            renderer = renderer,
            bestScore = best,
            onPlay = vm::play,
        )
        Screen.GAME -> {
            BackHandler { vm.goToMenu() }
            GameScreen(vm = vm, renderer = renderer, bestScore = best)
        }
    }
}

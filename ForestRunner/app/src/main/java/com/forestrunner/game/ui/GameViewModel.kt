package com.forestrunner.game.ui

import android.app.Application
import androidx.compose.runtime.getValue
import androidx.compose.runtime.mutableStateOf
import androidx.compose.runtime.setValue
import androidx.lifecycle.AndroidViewModel
import androidx.lifecycle.viewModelScope
import com.forestrunner.game.data.HighScoreRepository
import com.forestrunner.game.game.GameEngine
import com.forestrunner.game.game.GameStatus
import kotlinx.coroutines.flow.SharingStarted
import kotlinx.coroutines.flow.StateFlow
import kotlinx.coroutines.flow.stateIn
import kotlinx.coroutines.launch

enum class Screen { MENU, GAME }

data class GameOverInfo(val score: Int, val isNewBest: Boolean)

/** Holds the running game and the screen state so they survive rotation. */
class GameViewModel(app: Application) : AndroidViewModel(app) {

    private val repository = HighScoreRepository(app)

    val highScore: StateFlow<Int> = repository.highScore
        .stateIn(viewModelScope, SharingStarted.Eagerly, 0)

    /** The real game. */
    val engine = GameEngine()

    /** A second engine with no obstacles, used for the moving main-menu background. */
    val menuEngine = GameEngine(spawnObstacles = false)

    var screen by mutableStateOf(Screen.MENU)
        private set

    var gameOver by mutableStateOf<GameOverInfo?>(null)
        private set

    var isPaused by mutableStateOf(false)
        private set

    init {
        engine.onGameOver = { score ->
            // Show the result at once; the "new best" flag is computed from the known best
            // so the overlay doesn't wait for the disk write.
            val newBest = score > highScore.value
            gameOver = GameOverInfo(score, newBest)
            viewModelScope.launch { repository.submit(score) }
        }
    }

    fun play() {
        engine.reset()
        gameOver = null
        isPaused = false
        screen = Screen.GAME
    }

    fun restart() = play()

    fun goToMenu() {
        if (engine.status == GameStatus.RUNNING) engine.pause()
        gameOver = null
        isPaused = false
        screen = Screen.MENU
    }

    fun pause() {
        engine.pause()
        isPaused = engine.status == GameStatus.PAUSED
    }

    fun resume() {
        engine.resume()
        isPaused = false
    }

    fun jump() {
        if (isPaused) resume() else engine.jump()
    }

    fun startDuck() = engine.startDuck()
    fun endDuck() = engine.endDuck()
}
